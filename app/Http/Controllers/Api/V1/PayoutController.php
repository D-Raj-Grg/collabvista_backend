<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\BaseApiController;
use App\Models\PayoutRequest;
use App\Models\Wallet;
use App\Services\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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
        $query = PayoutRequest::where('user_id', $request->user()->id);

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
        $validator = Validator::make($request->all(), [
            'amount'                => 'required|numeric|min:1000',
            'method'                => 'required|string|in:esewa,khalti',
            'account_details'       => 'required|array',
            'account_details.phone' => 'required|string',
            'account_details.name'  => 'required|string',
        ]);

        if ($validator->fails()) {
            return $this->errorResponse('Validation failed', 422, $validator->errors()->toArray());
        }

        return DB::transaction(function () use ($request) {
            $user = $request->user();

            // Get or create wallet
            $wallet = Wallet::getOrCreate($user->id);

            // Check wallet balance
            if (!$wallet->hasSufficientBalance($request->amount)) {
                return $this->errorResponse('Insufficient wallet balance. Your current balance is NPR ' . $wallet->balance, 400);
            }

            // Check for pending payout requests
            $pendingPayout = PayoutRequest::where('user_id', $user->id)
                ->whereIn('status', ['PENDING', 'APPROVED', 'PROCESSING'])
                ->first();

            if ($pendingPayout) {
                return $this->errorResponse('You already have a pending payout request. Please wait for it to be processed.', 400);
            }

            // Deduct amount from wallet (will be refunded if rejected)
            $wallet->debit(
                $request->amount,
                'Payout request - Pending admin approval',
                PayoutRequest::class,
                null,
                [
                    'method' => $request->method,
                    'status' => 'PENDING',
                ]
            );

            // Create payout request
            $payout = PayoutRequest::create([
                'user_id'         => $user->id,
                'amount'          => $request->amount,
                'method'          => $request->method,
                'account_details' => $request->account_details,
                'status'          => 'PENDING',
            ]);

            // TODO: Send notification to admins

            return $this->successResponse(
                $payout,
                'Payout request submitted successfully. It will be reviewed by our team.',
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
        $payout = PayoutRequest::where('uuid', $uuid)
            ->where('user_id', request()->user()->id)
            ->firstOrFail();

        if ($payout->status !== 'PENDING') {
            return $this->errorResponse('Only pending requests can be cancelled', 400);
        }

        return DB::transaction(function () use ($payout) {
            // Refund amount to wallet
            $wallet = Wallet::getOrCreate($payout->user_id);
            $wallet->credit(
                $payout->amount,
                'Payout request cancelled - Amount refunded',
                PayoutRequest::class,
                $payout->id,
                ['payout_uuid' => $payout->uuid]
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
