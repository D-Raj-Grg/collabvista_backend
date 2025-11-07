<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\UserType;
use App\Http\Controllers\Api\BaseApiController;
use App\Mail\NewPayoutRequestNotification;
use App\Models\OrganizationWallet;
use App\Models\PayoutRequest;
use App\Models\User;
use App\Models\Wallet;
use App\Services\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;

/**
 * @group Payouts
 *
 * APIs for managing creator payout requests.
 */
class PayoutController extends BaseApiController
{
    protected PaymentService $paymentService;

    public function __construct(PaymentService $paymentService)
    {
        $this->paymentService = $paymentService;
    }

    /**
     * Get payout requests.
     *
     * List all payout requests for the authenticated creator.
     *
     * @queryParam status string Filter by status (PENDING, APPROVED, PROCESSING, COMPLETED, REJECTED). Example: PENDING
     * @queryParam per_page int Number of requests per page (default: 20). Example: 10
     *
     * @response 200 {
     *   "success": true,
     *   "data": {
     *     "current_page": 1,
     *     "data": [
     *       {
     *         "uuid": "550e8400-e29b-41d4-a716-446655440000",
     *         "amount": "5000.00",
     *         "method": "esewa",
     *         "status": "PENDING",
     *         "admin_note": null,
     *         "processed_at": null,
     *         "created_at": "2025-10-20T10:00:00.000000Z"
     *       }
     *     ],
     *     "per_page": 20,
     *     "total": 5
     *   }
     * }
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $userType = $user->user_type->value;
        $organizationId = $user->current_organization_id;

        // Query based on user type
        if ($userType === 'BRAND' && $organizationId) {
            $query = PayoutRequest::where('organization_id', $organizationId)
                ->where('user_type', 'BRAND');
        } else {
            // Creator payouts (both old user_id-based and new organization-based)
            $query = PayoutRequest::where('user_id', $user->id);
        }

        // Filter by status if provided
        if ($request->has('status')) {
            $query->where('status', strtoupper($request->status));
        }

        $perPage = $request->input('per_page', 20);
        $payouts = $query->orderBy('created_at', 'desc')->paginate($perPage);

        return $this->successResponse($payouts);
    }

    /**
     * Get single payout request.
     *
     * Get details of a specific payout request.
     *
     * @urlParam uuid string required Payout request UUID. Example: 550e8400-e29b-41d4-a716-446655440000
     *
     * @response 200 {
     *   "success": true,
     *   "data": {
     *     "uuid": "550e8400-e29b-41d4-a716-446655440000",
     *     "amount": "5000.00",
     *     "method": "esewa",
     *     "status": "APPROVED",
     *     "admin_note": "Approved for processing",
     *     "processed_at": "2025-10-20T15:00:00.000000Z",
     *     "created_at": "2025-10-20T10:00:00.000000Z"
     *   }
     * }
     */
    public function show(string $uuid): JsonResponse
    {
        $payout = PayoutRequest::where('uuid', $uuid)
            ->where('user_id', request()->user()->id)
            ->firstOrFail();

        return $this->successResponse($payout);
    }

    /**
     * Request payout.
     *
     * Create a new payout request to withdraw funds from wallet.
     *
     * @bodyParam amount number required Amount to withdraw (min: 1000 NPR). Example: 5000
     * @bodyParam method string required Payment method (esewa, khalti). Example: esewa
     * @bodyParam account_details object required Payment account information. Example: {"phone": "9841234567", "name": "John Doe"}
     *
     * @response 201 {
     *   "success": true,
     *   "message": "Payout request submitted successfully. It will be reviewed by our team.",
     *   "data": {
     *     "uuid": "550e8400-e29b-41d4-a716-446655440000",
     *     "amount": "5000.00",
     *     "method": "esewa",
     *     "status": "PENDING",
     *     "created_at": "2025-10-20T10:00:00.000000Z"
     *   }
     * }
     * @response 400 {
     *   "success": false,
     *   "message": "Insufficient wallet balance"
     * }
     * @response 422 {
     *   "success": false,
     *   "message": "Validation failed",
     *   "errors": {
     *     "amount": ["The amount must be at least 1000."]
     *   }
     * }
     */
    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        $userType = $user->user_type->value;
        $organizationId = $user->current_organization_id;

        // Get user-type specific validation rules
        $minAmount = PayoutRequest::getMinimumAmount($userType);
        $allowedMethods = PayoutRequest::getAllowedMethods($userType);

        // Build validation rules dynamically
        $rules = [
            'amount'          => "required|numeric|min:$minAmount",
            'method'          => 'required|string|in:' . implode(',', $allowedMethods),
            'account_details' => 'required|array',
        ];

        // Add method-specific validation
        if ($request->method === 'bank_transfer') {
            $rules['account_details.account_name'] = 'required|string';
            $rules['account_details.account_number'] = 'required|string';
            $rules['account_details.bank_name'] = 'required|string';
        } else {
            $rules['account_details.phone'] = 'required|string';
            $rules['account_details.name'] = 'required|string';
        }

        $validator = Validator::make($request->all(), $rules);

        if ($validator->fails()) {
            return $this->errorResponse('Validation failed', 422, $validator->errors()->toArray());
        }

        return DB::transaction(function () use ($request, $user, $userType, $organizationId, $minAmount) {
            // Check frequency limit (brands only)
            if (!PayoutRequest::canRequestPayout($user->id, $organizationId, $userType)) {
                $daysRemaining = PayoutRequest::getDaysUntilNextPayout($organizationId);

                return $this->errorResponse(
                    "Brand organizations can request payouts once per month. Next payout available in $daysRemaining days.",
                    400
                );
            }

            // Get wallet based on user type
            if ($userType === 'BRAND' && $organizationId) {
                $wallet = OrganizationWallet::getOrCreate($organizationId);
            } else {
                $wallet = Wallet::getOrCreate($user->id);
            }

            // Check wallet balance
            if (!$wallet->hasSufficientBalance($request->amount)) {
                return $this->errorResponse('Insufficient wallet balance. Your current balance is NPR ' . $wallet->balance, 400);
            }

            // Check for pending payout requests
            if (PayoutRequest::hasPendingPayout($user->id, $organizationId, $userType)) {
                return $this->errorResponse('You already have a pending payout request. Please wait for it to be processed.', 400);
            }

            // Deduct amount from wallet (will be refunded if rejected)
            $wallet->debit(
                $request->amount,
                'Payout request - Pending admin approval',
                PayoutRequest::class,
                null,
                [
                    'method'    => $request->method,
                    'status'    => 'PENDING',
                    'user_type' => $userType,
                ]
            );

            // Create payout request
            $payout = PayoutRequest::create([
                'user_id'                => $user->id,
                'organization_id'        => $userType === 'BRAND' ? $organizationId : null,
                'user_type'              => $userType,
                'amount'                 => $request->amount,
                'method'                 => $request->method,
                'account_details'        => $request->account_details,
                'verification_documents' => $request->input('verification_documents', null),
                'status'                 => 'PENDING',
            ]);

            // Send notification to admins
            $adminUsers = User::where('user_type', UserType::ADMIN)->get();
            foreach ($adminUsers as $admin) {
                Mail::to($admin->email)->queue(new NewPayoutRequestNotification($payout, $user));
            }

            $processingTime = $userType === 'BRAND' ? '5-7 business days' : '3-5 business days';

            return $this->successResponse(
                $payout,
                "Payout request submitted successfully. It will be reviewed by our team within $processingTime.",
                201
            );
        });
    }

    /**
     * Cancel payout request.
     *
     * Cancel a pending payout request and refund amount to wallet.
     *
     * @urlParam uuid string required Payout request UUID. Example: 550e8400-e29b-41d4-a716-446655440000
     *
     * @response 200 {
     *   "success": true,
     *   "message": "Payout request cancelled successfully. Amount refunded to your wallet."
     * }
     * @response 400 {
     *   "success": false,
     *   "message": "Only pending requests can be cancelled"
     * }
     */
    public function cancel(string $uuid): JsonResponse
    {
        $user = request()->user();

        // Find payout (check both user_id and organization_id)
        $payout = PayoutRequest::where('uuid', $uuid)
            ->where(function ($query) use ($user): void {
                $query->where('user_id', $user->id)
                    ->orWhere('organization_id', $user->current_organization_id);
            })
            ->firstOrFail();

        if ($payout->status !== 'PENDING') {
            return $this->errorResponse('Only pending requests can be cancelled', 400);
        }

        return DB::transaction(function () use ($payout) {
            // Refund amount to wallet based on user type
            if ($payout->user_type === 'BRAND' && $payout->organization_id) {
                $wallet = OrganizationWallet::getOrCreate($payout->organization_id);
            } else {
                $wallet = Wallet::getOrCreate($payout->user_id);
            }

            $wallet->credit(
                $payout->amount,
                'Payout request cancelled - Amount refunded',
                PayoutRequest::class,
                $payout->id,
                ['payout_uuid' => $payout->uuid, 'user_type' => $payout->user_type]
            );

            // Mark as rejected
            $payout->update([
                'status'       => 'REJECTED',
                'admin_note'   => 'Cancelled by user',
                'processed_at' => now(),
            ]);

            return $this->successResponse(
                null,
                'Payout request cancelled successfully. Amount refunded to your wallet.'
            );
        });
    }
}
