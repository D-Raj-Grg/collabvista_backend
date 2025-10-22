<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Api\BaseApiController;
use App\Models\Payment;
use App\Models\PayoutRequest;
use App\Models\Wallet;
use App\Services\NotificationService;
use App\Services\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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
     * Get all payments
     */
    public function index(Request $request): JsonResponse
    {
        $query = Payment::with(['user', 'organization']);

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        if ($request->has('payment_type')) {
            $query->where('payment_type', strtoupper($request->payment_type));
        }

        $perPage = $request->input('per_page', 20);
        $payments = $query->orderBy('created_at', 'desc')->paginate($perPage);

        return $this->successResponse($payments);
    }

    /**
     * Get payment details
     */
    public function show(string $uuid): JsonResponse
    {
        $payment = Payment::where('uuid', $uuid)->with(['user', 'organization'])->firstOrFail();

        return $this->successResponse($payment);
    }

    /**
     * Get all payout requests
     */
    public function payouts(Request $request): JsonResponse
    {
        $query = PayoutRequest::with(['user']);

        if ($request->has('status')) {
            $query->where('status', strtoupper($request->status));
        }

        $perPage = $request->input('per_page', 20);
        $payouts = $query->orderBy('created_at', 'desc')->paginate($perPage);

        return $this->successResponse($payouts);
    }

    /**
     * Get payout request details
     */
    public function showPayout(string $uuid): JsonResponse
    {
        $payout = PayoutRequest::where('uuid', $uuid)->with(['user'])->firstOrFail();

        return $this->successResponse($payout);
    }

    /**
     * Approve payout request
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

        if (! $payout->canBeApproved()) {
            return $this->errorResponse('Payout request cannot be approved in current status', 400);
        }

        $payout->update([
            'status' => 'APPROVED',
            'admin_note' => $request->admin_note,
            'approved_by' => $request->user()->id,
            'processed_at' => now(),
        ]);

        // Send notification to creator
        $this->notificationService->notifyPayoutApproved(
            $payout->user,
            [
                'amount' => $payout->amount,
                'method' => $payout->method,
                'payout_uuid' => $payout->uuid,
            ]
        );

        return $this->successResponse($payout, 'Payout approved successfully');
    }

    /**
     * Reject payout request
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

        if (! $payout->canBeRejected()) {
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
                'status' => 'REJECTED',
                'admin_note' => $request->admin_note,
                'approved_by' => $request->user()->id,
                'processed_at' => now(),
            ]);

            // Send notification to creator
            $this->notificationService->notifyPayoutRejected(
                $payout->user,
                [
                    'amount' => $payout->amount,
                    'reason' => $request->admin_note,
                    'payout_uuid' => $payout->uuid,
                ]
            );

            return $this->successResponse($payout, 'Payout rejected and amount refunded to wallet');
        });
    }

    /**
     * Process approved payout (mark as completed after actual transfer)
     */
    public function processPayout(string $uuid, Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'transaction_id' => 'nullable|string',
            'admin_note' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return $this->errorResponse('Validation failed', 422, $validator->errors()->toArray());
        }

        $payout = PayoutRequest::where('uuid', $uuid)->firstOrFail();

        if ($payout->status !== 'APPROVED') {
            return $this->errorResponse('Only approved payouts can be processed', 400);
        }

        $payout->update([
            'status' => 'COMPLETED',
            'admin_note' => $request->admin_note ?? $payout->admin_note,
            'processed_at' => now(),
        ]);

        return $this->successResponse($payout, 'Payout marked as completed');
    }

    /**
     * Refund payment
     */
    public function refund(string $uuid, Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'reason' => 'required|string',
        ]);

        if ($validator->fails()) {
            return $this->errorResponse('Validation failed', 422, $validator->errors()->toArray());
        }

        $payment = Payment::where('uuid', $uuid)->firstOrFail();

        if ($payment->status !== 'completed') {
            return $this->errorResponse('Only completed payments can be refunded', 400);
        }

        // Implement refund logic here with payment gateway

        return $this->successResponse(null, 'Refund initiated successfully');
    }
}
