<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Api\BaseApiController;
use App\Http\Resources\Admin\PaymentResource;
use App\Http\Resources\Admin\PayoutResource;
use App\Mail\PaymentRefundedNotification;
use App\Mail\PayoutApprovedNotification;
use App\Mail\PayoutProcessedNotification;
use App\Mail\PayoutRejectedNotification;
use App\Models\Payment;
use App\Models\PayoutRequest;
use App\Models\Wallet;
use App\Services\NotificationService;
use App\Services\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;

/**
 * @group Admin - Payment Management
 *
 * Admin APIs for managing payments and payouts.
 */
class AdminPaymentController extends BaseApiController
{
    protected PaymentService $paymentService;

    protected NotificationService $notificationService;

    public function __construct(PaymentService $paymentService, NotificationService $notificationService)
    {
        $this->paymentService = $paymentService;
        $this->notificationService = $notificationService;
    }

    /**
     * Get all payments.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Payment::with(['user', 'organization', 'collaboration']);

        // Filter by transaction_type (frontend sends this parameter)
        if ($request->has('transaction_type')) {
            $query->where('payment_type', strtoupper($request->transaction_type));
        }
        // Backwards compatibility for 'type' parameter
        if ($request->has('type')) {
            $query->where('payment_type', strtoupper($request->type));
        }

        // Filter by status
        if ($request->has('status')) {
            $query->where('status', strtolower($request->status));
        }

        // Filter by payment_gateway (frontend sends this parameter)
        if ($request->has('payment_gateway')) {
            $query->where('gateway', strtolower($request->payment_gateway));
        }
        // Backwards compatibility for 'gateway' parameter
        if ($request->has('gateway')) {
            $query->where('gateway', strtolower($request->gateway));
        }

        // Search by transaction ID or user
        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('uuid', 'like', "%{$search}%")
                    ->orWhere('gateway_transaction_id', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($userQuery) use ($search) {
                        $userQuery->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%")
                            ->orWhere('username', 'like', "%{$search}%");
                    });
            });
        }

        // Filter by date range
        if ($request->has('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }
        if ($request->has('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        // Filter by amount range
        if ($request->has('amount_min')) {
            $query->where('amount', '>=', $request->amount_min);
        }
        if ($request->has('amount_max')) {
            $query->where('amount', '<=', $request->amount_max);
        }

        $perPage = $request->input('per_page', 20);
        $payments = $query->orderBy('created_at', 'desc')->paginate($perPage);

        // Transform payments using PaymentResource
        $transformedPayments = PaymentResource::collection($payments);

        // Build paginated response
        $response = [
            'data'         => $transformedPayments,
            'current_page' => $payments->currentPage(),
            'last_page'    => $payments->lastPage(),
            'per_page'     => $payments->perPage(),
            'total'        => $payments->total(),
            'from'         => $payments->firstItem(),
            'to'           => $payments->lastItem(),
        ];

        // Add statistics to meta
        $response['statistics'] = [
            'total_count'     => Payment::count(),
            'total_amount'    => Payment::sum('amount'),
            'completed_count' => Payment::where('status', 'completed')->count(),
            'escrowed_count'  => Payment::where('status', 'completed')->where('payment_type', 'ESCROW')->count(),
            'refunded_count'  => Payment::where('status', 'refunded')->count(),
            'pending_count'   => Payment::where('status', 'pending')->count(),
        ];

        return $this->successResponse($response);
    }

    /**
     * Get payment details.
     */
    public function show(string $uuid): JsonResponse
    {
        $payment = Payment::where('uuid', $uuid)
            ->with(['user', 'organization', 'collaboration'])
            ->firstOrFail();

        // Transform payment using PaymentResource
        $transformedPayment = new PaymentResource($payment);

        // Frontend expects the payment data directly, not wrapped in 'payment' key
        return $this->successResponse($transformedPayment);
    }

    /**
     * Get all payout requests.
     */
    public function payouts(Request $request): JsonResponse
    {
        $query = PayoutRequest::with(['user', 'approver']);

        if ($request->has('status')) {
            $query->where('status', strtoupper($request->status));
        }

        $perPage = $request->input('per_page', 20);
        $payouts = $query->orderBy('created_at', 'desc')->paginate($perPage);

        // Transform payouts using PayoutResource
        $transformedPayouts = PayoutResource::collection($payouts);

        // Build paginated response
        $response = [
            'data'         => $transformedPayouts,
            'current_page' => $payouts->currentPage(),
            'last_page'    => $payouts->lastPage(),
            'per_page'     => $payouts->perPage(),
            'total'        => $payouts->total(),
            'from'         => $payouts->firstItem(),
            'to'           => $payouts->lastItem(),
        ];

        return $this->successResponse($response);
    }

    /**
     * Get payout request details.
     */
    public function showPayout(string $uuid): JsonResponse
    {
        $payout = PayoutRequest::where('uuid', $uuid)
            ->with(['user', 'approver', 'payment'])
            ->firstOrFail();

        // Transform payout using PayoutResource
        $transformedPayout = new PayoutResource($payout);

        return $this->successResponse($transformedPayout);
    }

    /**
     * Approve payout request.
     */
    public function approvePayout(string $uuid, Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'admin_note' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return $this->errorResponse('Validation failed', 422, $validator->errors()->toArray());
        }

        $payout = PayoutRequest::where('uuid', $uuid)->firstOrFail();

        if (!$payout->canBeApproved()) {
            return $this->errorResponse('Payout request cannot be approved in current status', 400);
        }

        $payout->update([
            'status'       => 'APPROVED',
            'admin_note'   => $request->admin_note,
            'approved_by'  => $request->user()->id,
            'processed_at' => now(),
        ]);

        // Send notification to creator
        $this->notificationService->notifyPayoutApproved(
            $payout->user,
            [
                'amount'      => $payout->amount,
                'method'      => $payout->method,
                'payout_uuid' => $payout->uuid,
            ]
        );

        // Send email notification to creator
        Mail::to($payout->user->email)->queue(new PayoutApprovedNotification($payout));

        // Reload relationships and transform
        $payout->load(['user', 'approver']);

        return $this->successResponse(new PayoutResource($payout), 'Payout approved successfully');
    }

    /**
     * Reject payout request.
     */
    public function rejectPayout(string $uuid, Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'admin_note' => 'required|string',
        ]);

        if ($validator->fails()) {
            return $this->errorResponse('Validation failed', 422, $validator->errors()->toArray());
        }

        $payout = PayoutRequest::where('uuid', $uuid)->firstOrFail();

        if (!$payout->canBeRejected()) {
            return $this->errorResponse('Payout request cannot be rejected in current status', 400);
        }

        return DB::transaction(function () use ($payout, $request) {
            // Refund amount to wallet
            $wallet = Wallet::getOrCreate($payout->user_id);
            $wallet->credit(
                $payout->amount,
                'Payout request rejected - Amount refunded',
                PayoutRequest::class,
                $payout->id,
                ['payout_uuid' => $payout->uuid, 'reason' => $request->admin_note]
            );

            $payout->update([
                'status'       => 'REJECTED',
                'admin_note'   => $request->admin_note,
                'approved_by'  => $request->user()->id,
                'processed_at' => now(),
            ]);

            // Send notification to creator
            $this->notificationService->notifyPayoutRejected(
                $payout->user,
                [
                    'amount'      => $payout->amount,
                    'reason'      => $request->admin_note,
                    'payout_uuid' => $payout->uuid,
                ]
            );

            // Send email notification to creator
            Mail::to($payout->user->email)->queue(new PayoutRejectedNotification($payout, $request->admin_note));

            // Reload relationships and transform
            $payout->load(['user', 'approver']);

            return $this->successResponse(new PayoutResource($payout), 'Payout rejected and amount refunded to wallet');
        });
    }

    /**
     * Process approved payout (mark as completed after actual transfer).
     */
    public function processPayout(string $uuid, Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'transaction_id' => 'nullable|string',
            'admin_note'     => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return $this->errorResponse('Validation failed', 422, $validator->errors()->toArray());
        }

        $payout = PayoutRequest::where('uuid', $uuid)->firstOrFail();

        if ($payout->status !== 'APPROVED') {
            return $this->errorResponse('Only approved payouts can be processed', 400);
        }

        $payout->update([
            'status'       => 'COMPLETED',
            'admin_note'   => $request->admin_note ?? $payout->admin_note,
            'processed_at' => now(),
        ]);

        // Send email notification to creator
        Mail::to($payout->user->email)->queue(new PayoutProcessedNotification($payout));

        // Reload relationships and transform
        $payout->load(['user', 'approver']);

        return $this->successResponse(new PayoutResource($payout), 'Payout marked as completed');
    }

    /**
     * Refund payment.
     */
    public function refund(string $uuid, Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'reason' => 'required|string|min:10',
        ]);

        if ($validator->fails()) {
            return $this->errorResponse('Validation failed', 422, $validator->errors()->toArray());
        }

        $payment = Payment::where('uuid', $uuid)->with(['user', 'collaboration'])->firstOrFail();

        // Only refund RELEASED or ESCROWED payments
        if (!in_array(strtoupper($payment->status), ['RELEASED', 'ESCROWED'])) {
            return $this->errorResponse('Only completed or escrowed payments can be refunded', 400);
        }

        return DB::transaction(function () use ($payment, $request) {
            // Create refund record
            $refund = Payment::create([
                'organization_id' => $payment->organization_id,
                'user_id'         => $payment->user_id,
                'gateway'         => $payment->gateway,
                'amount'          => $payment->amount,
                'currency'        => $payment->currency,
                'status'          => 'REFUNDED',
                'payment_type'    => 'REFUND',
                'metadata'        => [
                    'original_payment_uuid' => $payment->uuid,
                    'refund_reason'         => $request->reason,
                    'refunded_by'           => $request->user()->id,
                    'refunded_at'           => now()->toDateTimeString(),
                ],
                'notes' => "Refund for payment {$payment->uuid}: {$request->reason}",
            ]);

            // Update original payment status
            $payment->update([
                'status'   => 'REFUNDED',
                'metadata' => array_merge($payment->metadata ?? [], [
                    'refund_uuid'   => $refund->uuid,
                    'refund_date'   => now()->toDateTimeString(),
                    'refund_reason' => $request->reason,
                ]),
            ]);

            // Credit user wallet
            $wallet = Wallet::getOrCreate($payment->user_id);
            $wallet->credit(
                $payment->amount,
                "Refund for payment {$payment->uuid}",
                Payment::class,
                $payment->id,
                ['refund_reason' => $request->reason]
            );

            // Send email notification
            $this->notificationService->notifyPaymentRefunded(
                $payment->user,
                [
                    'amount'       => $payment->amount,
                    'currency'     => $payment->currency,
                    'reason'       => $request->reason,
                    'payment_uuid' => $payment->uuid,
                ]
            );

            // Send refund notification to brand
            Mail::to($payment->user->email)->queue(new PaymentRefundedNotification($payment, $payment->collaboration, $request->reason));

            return $this->successResponse([
                'original_payment' => $payment,
                'refund'           => $refund,
            ], 'Payment refunded successfully');
        });
    }

    /**
     * Get payment analytics.
     */
    public function analytics(Request $request): JsonResponse
    {
        // Total transactions
        $totalCount = Payment::count();
        $totalAmount = Payment::sum('amount');

        // Failed payments
        $failedCount = Payment::where('status', 'PENDING')
            ->where('created_at', '<', now()->subHours(24))
            ->count();

        // Refunded payments
        $refundedCount = Payment::where('status', 'REFUNDED')->count();

        // Success rate (RELEASED / Total)
        $successCount = Payment::where('status', 'RELEASED')->count();
        $successRate = $totalCount > 0 ? round(($successCount / $totalCount) * 100, 2) : 0;

        // Monthly trend (last 12 months)
        $monthlyTrend = Payment::selectRaw('
                DATE_FORMAT(created_at, "%Y-%m") as month,
                COUNT(*) as count,
                SUM(amount) as total_amount,
                SUM(CASE WHEN status = "RELEASED" THEN 1 ELSE 0 END) as successful
            ')
            ->where('created_at', '>=', now()->subMonths(12))
            ->groupBy('month')
            ->orderBy('month', 'desc')
            ->get()
            ->map(function ($item) {
                return [
                    'month'        => $item->month,
                    'count'        => $item->count,
                    'total_amount' => (float) $item->total_amount,
                    'successful'   => $item->successful,
                    'success_rate' => $item->count > 0 ? round(($item->successful / $item->count) * 100, 2) : 0,
                ];
            });

        return $this->successResponse([
            'total_transactions' => $totalCount,
            'total_amount'       => (float) $totalAmount,
            'failed_count'       => $failedCount,
            'refunded_count'     => $refundedCount,
            'success_rate'       => $successRate,
            'monthly_trend'      => $monthlyTrend,
        ]);
    }
}
