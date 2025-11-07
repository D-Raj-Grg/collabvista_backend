<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\OrganizationRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Payment\InitiatePaymentRequest;
use App\Http\Requests\Payment\VerifyPaymentRequest;
use App\Mail\PaymentSecuredNotification;
use App\Models\Organization;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\User;
use App\Services\BillingService;
use App\Services\WorkspaceService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * @group Payments
 *
 * APIs for managing payments and subscriptions. Supports eSewa, Khalti, and Stripe payment gateways.
 * Includes guest checkout functionality with smart user account reuse.
 */
class PaymentController extends Controller
{
    public function __construct(
        protected BillingService $billingService,
        protected WorkspaceService $workspaceService
    ) {
    }

    /**
     * Initiate a payment.
     *
     * Initiates a payment for a plan. Supports both authenticated users and guest checkout.
     * For guest checkout, provide guest_first_name, guest_last_name, guest_email, and guest_password.
     * Smart user reuse: If email exists with no completed payments, account is reused with updated details.
     *
     * @unauthenticated
     *
     * @bodyParam plan_slug string required The slug of the plan to purchase. Example: pro-monthly
     * @bodyParam gateway string required Payment gateway to use (esewa, khalti, stripe, mock). Example: esewa
     * @bodyParam guest_first_name string Guest's first name (required for guest checkout). Example: John
     * @bodyParam guest_last_name string Guest's last name (required for guest checkout). Example: Doe
     * @bodyParam guest_email string Guest's email (required for guest checkout). Example: john@example.com
     * @bodyParam guest_password string Guest's password (required for guest checkout, min 8 chars). Example: password123
     *
     * @response 200 {
     *   "success": true,
     *   "data": {
     *     "payment_uuid": "uuid-here",
     *     "gateway_data": {
     *       "redirect_url": "https://esewa.com.np/..."
     *     }
     *   },
     *   "message": "Payment initiated successfully"
     * }
     */
    public function initiate(InitiatePaymentRequest $request): JsonResponse|Response
    {
        try {
            $user = Auth::guard('sanctum')->user();

            // Handle guest checkout
            if (!$user instanceof User) {
                // Validate guest information is provided
                if (!$request->has('guest_first_name') || !$request->has('guest_last_name') ||
                    !$request->has('guest_email') || !$request->has('guest_password')) {
                    return response()->json([
                        'success' => false,
                        'message' => 'First name, last name, email, and password are required for guest checkout',
                    ], 400);
                }

                // Fetch plan to auto-detect user_type
                $planSlug = $request->input('plan_slug');
                $plan = Plan::where('slug', $planSlug)->first();

                if (!$plan) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Invalid plan selected',
                    ], 400);
                }

                // Auto-detect user_type from plan (GLOBAL defaults to CREATOR)
                $userType = $plan->user_type === 'GLOBAL' ? 'CREATOR' : $plan->user_type;

                // Check if user already exists with this email
                $existingUser = User::where('email', $request->input('guest_email'))->first();

                if ($existingUser) {
                    // Smart user reuse: Check if user has any completed payments
                    $hasCompletedPayments = Payment::where('user_id', $existingUser->id)
                        ->where('status', 'completed')
                        ->exists();

                    if ($hasCompletedPayments) {
                        // User has active account with completed payments - must login
                        return response()->json([
                            'success' => false,
                            'message' => 'An account with this email already exists. Please login to continue.',
                        ], 400);
                    }

                    // User exists but has no completed payments (abandoned checkout)
                    // Reuse the account and update their details
                    $user = $existingUser;
                    $firstName = $request->input('guest_first_name');
                    $lastName = $request->input('guest_last_name');
                    $name = trim($firstName . ' ' . $lastName);

                    $user->update([
                        'first_name' => $firstName,
                        'last_name'  => $lastName,
                        'name'       => $name,
                        'password'   => Hash::make($request->input('guest_password')),
                        'user_type'  => $userType, // Auto-detected from plan
                    ]);

                    Log::info('Reusing existing guest user for retry checkout', [
                        'user_id'   => $user->id,
                        'email'     => $user->email,
                        'user_type' => $user->user_type,
                        'plan_slug' => $planSlug,
                    ]);
                } else {
                    // Create new guest user account with provided details
                    $user = $this->createGuestUser(
                        $request->input('guest_first_name'),
                        $request->input('guest_last_name'),
                        $request->input('guest_email'),
                        $request->input('guest_password'),
                        $userType
                    );
                }

                // Get or create organization for guest user
                $organization = $user->currentOrganization;
                if (!$organization) {
                    // Create default organization and workspace if user doesn't have one
                    $organization = $this->createDefaultOrganization($user);
                } else {
                    // Organization exists (retry checkout), ensure workspace exists
                    if (!$user->current_workspace_id) {
                        $workspace = $organization->workspaces()->first();
                        if (!$workspace) {
                            // Create workspace if missing
                            $workspace = $this->workspaceService->create($organization, $user, [
                                'name' => $user->name . "'s Workspace",
                            ]);

                            Log::info('Created missing workspace for retry checkout', [
                                'user_id'         => $user->id,
                                'organization_id' => $organization->id,
                                'workspace_id'    => $workspace->id,
                            ]);
                        }
                        $user->update(['current_workspace_id' => $workspace->id]);
                    }
                }

                // Mark this payment as guest checkout for special handling in verification
                $isGuestCheckout = true;

                Log::info('Guest user created for checkout', [
                    'user_id'         => $user->id,
                    'email'           => $user->email,
                    'user_type'       => $user->user_type,
                    'organization_id' => $organization->id,
                    'plan_slug'       => $planSlug,
                ]);
            } else {
                $isGuestCheckout = false;
                // Authenticated user flow
                $organization = $user->currentOrganization;

                if (!$organization) {
                    return response()->json([
                        'success' => false,
                        'message' => 'No active organization found. Please create or select an organization.',
                    ], 400);
                }
            }

            $planSlug = $request->input('plan_slug');
            $gateway = $request->input('gateway');

            // Initiate payment
            $result = $this->billingService->initiatePayment(
                $user,
                $organization,
                $planSlug,
                $gateway
            );

            if (!$result['success']) {
                return response()->json([
                    'success' => false,
                    'message' => $result['error'] ?? 'Failed to initiate payment',
                ], 400);
            }

            // Build response data
            $responseData = [
                'payment_uuid' => $result['payment']->uuid,
                'payment_url'  => $result['payment_url'],
                'gateway'      => $gateway,
            ];

            // For eSewa, include form parameters for frontend to build the form
            if ($gateway === 'esewa' && isset($result['form_params'])) {
                $responseData['form_params'] = $result['form_params'];
            }

            return response()->json([
                'success' => true,
                'data'    => $responseData,
            ]);
        } catch (Exception $e) {
            Log::error('Payment initiation failed', [
                'error'       => $e->getMessage(),
                'trace'       => $e->getTraceAsString(),
                'guest_email' => $request->input('guest_email'),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to initiate payment. Please try again.',
            ], 500);
        }
    }

    /**
     * Verify payment and attach plan (supports guest verification and collaboration payments).
     */
    public function verify(Payment $payment, VerifyPaymentRequest $request): JsonResponse
    {
        try {
            // Verify user has access to this payment (optional for guests)
            $user = Auth::guard('sanctum')->user();

            // If user is authenticated, verify they own the payment
            if ($user instanceof User && $payment->user_id !== $user->id) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized access to payment',
                ], 403);
            }

            // Get verification data from request
            $verificationData = $request->only([
                // eSewa v1 (legacy)
                'oid', 'refId', 'amt', 'pid',
                // eSewa v2
                'data', 'transaction_uuid', 'total_amount',
                // Khalti
                'pidx', 'transaction_id', 'status',
                // Generic
                'q', 'payment_uuid',
            ]);

            // Check if this is a collaboration payment (ESCROW type)
            if ($payment->payment_type === 'ESCROW') {
                // Handle collaboration payment verification
                $collaboration = \App\Models\Collaboration::where('payment_id', $payment->id)->first();

                if (!$collaboration) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Collaboration not found for this payment',
                    ], 404);
                }

                // Check if payment is already completed (prevents duplicate verification)
                if ($payment->status === 'completed') {
                    return response()->json([
                        'success' => true,
                        'message' => 'Collaboration payment already verified',
                        'data'    => [
                            'payment_status'       => 'completed',
                            'collaboration_uuid'   => $collaboration->uuid,
                            'collaboration_status' => $collaboration->status,
                            'payment_status'       => $collaboration->payment_status,
                            'payment_type'         => 'ESCROW',
                            'already_verified'     => true,
                        ],
                    ]);
                }

                // Verify with gateway
                $gatewayService = $this->billingService->getGateway($payment->gateway);
                $verificationResult = $gatewayService->verifyPayment($payment, $verificationData);

                if (!$verificationResult['success']) {
                    $payment->update(['status' => 'failed']);

                    return response()->json([
                        'success' => false,
                        'message' => 'Payment verification failed',
                    ], 400);
                }

                // Update payment and collaboration
                $payment->update([
                    'status'  => 'completed',
                    'paid_at' => now(),
                ]);

                $collaboration->update([
                    'status'         => 'IN_PROGRESS',
                    'payment_status' => 'ESCROWED',
                ]);

                // Send email notification to creator (payment secured)
                if ($payment->collaboration) {
                    Mail::to($payment->collaboration->creator->email)->queue(new PaymentSecuredNotification($payment->collaboration, $payment));
                }

                return response()->json([
                    'success' => true,
                    'message' => 'Collaboration payment verified successfully',
                    'data'    => [
                        'payment_status'       => 'completed',
                        'collaboration_uuid'   => $collaboration->uuid,
                        'collaboration_status' => 'IN_PROGRESS',
                        'payment_type'         => 'ESCROW',
                    ],
                ]);
            }

            // Regular plan payment verification
            $result = $this->billingService->verifyAndAttachPlan($payment, $verificationData);

            if (!$result['success']) {
                return response()->json([
                    'success' => false,
                    'message' => $result['error'] ?? 'Payment verification failed',
                ], 400);
            }

            // Check if this was a guest checkout (user created within last 5 minutes)
            $paymentUser = $payment->user;
            $isGuestCheckout = $paymentUser && $paymentUser->created_at->diffInMinutes(now()) < 5;

            if ($isGuestCheckout) {
                // Send welcome email
                \App\Jobs\SendWelcomeEmailJob::dispatch($paymentUser);

                // Generate auth token for auto-login
                $token = $paymentUser->createToken('auth_token')->plainTextToken;

                Log::info('Guest checkout completed - auto-login enabled', [
                    'user_id' => $paymentUser->id,
                    'email'   => $paymentUser->email,
                ]);

                return response()->json([
                    'success' => true,
                    'message' => 'Payment verified successfully',
                    'data'    => [
                        'payment_status'    => 'completed',
                        'plan_attached'     => true,
                        'access_token'      => $token,
                        'token_type'        => 'Bearer',
                        'is_guest_checkout' => true,
                    ],
                ]);
            }

            // Regular authenticated user checkout
            return response()->json([
                'success' => true,
                'message' => 'Payment verified successfully',
                'data'    => [
                    'payment_status' => 'completed',
                    'plan_attached'  => true,
                ],
            ]);
        } catch (Exception $e) {
            Log::error('Payment verification failed', [
                'error'      => $e->getMessage(),
                'trace'      => $e->getTraceAsString(),
                'payment_id' => $payment->id,
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Payment verification failed. Please contact support.',
            ], 500);
        }
    }

    /**
     * Get payment status.
     */
    public function status(Payment $payment, Request $request): JsonResponse
    {
        try {
            $user = Auth::guard('sanctum')->user();

            if (!$user instanceof User || $payment->user_id !== $user->id) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized access to payment',
                ], 403);
            }

            return response()->json([
                'success' => true,
                'data'    => [
                    'payment_uuid' => $payment->uuid,
                    'status'       => $payment->status,
                    'gateway'      => $payment->gateway,
                    'amount'       => $payment->amount,
                    'currency'     => $payment->currency,
                    'created_at'   => $payment->created_at->toIso8601String(),
                ],
            ]);
        } catch (Exception $e) {
            Log::error('Failed to get payment status', [
                'error'      => $e->getMessage(),
                'payment_id' => $payment->id,
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve payment status',
            ], 500);
        }
    }

    /**
     * Get payment history for current organization.
     */
    public function history(Request $request): JsonResponse
    {
        try {
            $user = Auth::guard('sanctum')->user();

            if (!$user instanceof User) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthenticated',
                ], 401);
            }

            $organization = $user->currentOrganization;

            if (!$organization) {
                return response()->json([
                    'success' => false,
                    'message' => 'No active organization found',
                ], 400);
            }

            $payments = Payment::where('organization_id', $organization->id)
                ->orderBy('created_at', 'desc')
                ->limit(50)
                ->get();

            return response()->json([
                'success' => true,
                'data'    => $payments->map(function ($payment) {
                    return [
                        'uuid'       => $payment->uuid,
                        'gateway'    => $payment->gateway,
                        'amount'     => $payment->amount,
                        'currency'   => $payment->currency,
                        'status'     => $payment->status,
                        'plan_name'  => $payment->metadata['plan_name'] ?? 'N/A',
                        'created_at' => $payment->created_at->toIso8601String(),
                    ];
                }),
            ]);
        } catch (Exception $e) {
            Log::error('Failed to get payment history', [
                'error'   => $e->getMessage(),
                'user_id' => $request->user()?->id,
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve payment history',
            ], 500);
        }
    }

    /**
     * Refund a payment (admin only).
     */
    public function refund(Payment $payment, Request $request): JsonResponse
    {
        try {
            // TODO: Add admin authorization check

            if ($payment->status !== 'completed') {
                return response()->json([
                    'success' => false,
                    'message' => 'Only completed payments can be refunded',
                ], 400);
            }

            // Get gateway and attempt refund
            $gateway = $this->billingService->getGateway($payment->gateway);
            $refunded = $gateway->refundPayment(
                $payment->gateway_transaction_id ?? $payment->uuid,
                $payment->amount
            );

            if ($refunded) {
                $payment->update(['status' => 'refunded']);

                return response()->json([
                    'success' => true,
                    'message' => 'Payment refunded successfully',
                ]);
            }

            return response()->json([
                'success' => false,
                'message' => 'Refund not supported for this gateway. Please process manually.',
            ], 400);
        } catch (Exception $e) {
            Log::error('Payment refund failed', [
                'error'      => $e->getMessage(),
                'payment_id' => $payment->id,
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to process refund',
            ], 500);
        }
    }

    /**
     * Create a guest user account with provided password.
     */
    private function createGuestUser(string $firstName, string $lastName, string $email, string $password, string $userType = 'CREATOR'): User
    {
        $name = trim($firstName . ' ' . $lastName);

        return User::create([
            'first_name'        => $firstName,
            'last_name'         => $lastName,
            'name'              => $name,
            'email'             => $email,
            'password'          => Hash::make($password), // Use password provided by user
            'email_verified_at' => now(), // Auto-verify for guest users who complete payment
            'user_type'         => $userType, // Auto-detected from the plan they're purchasing
        ]);
    }

    /**
     * Create default organization and workspace for a guest user.
     */
    private function createDefaultOrganization(User $user): Organization
    {
        $organization = Organization::create([
            'name'     => $user->name . "'s Organization",
            'user_id'  => $user->id,
            'owner_id' => $user->id,
        ]);

        // Attach user as owner
        $organization->users()->attach($user->id, ['role' => OrganizationRole::OWNER->value]);

        // Set as current organization (using ID, not UUID)
        $user->update(['current_organization_id' => $organization->id]);

        // Create default workspace (matching signup flow)
        $workspace = $this->workspaceService->create($organization, $user, [
            'name' => $user->name . "'s Workspace",
        ]);

        // Set as current workspace
        $user->update(['current_workspace_id' => $workspace->id]);

        Log::info('Created default organization and workspace for guest user', [
            'user_id'         => $user->id,
            'organization_id' => $organization->id,
            'workspace_id'    => $workspace->id,
        ]);

        return $organization;
    }
}
