<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Wallet;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * @group Wallet
 *
 * APIs for managing creator wallet and transactions.
 */
class WalletController extends Controller
{
    /**
     * Get wallet balance.
     *
     * Get the authenticated creator's wallet balance and details.
     *
     * @response 200 {
     *   "success": true,
     *   "data": {
     *     "id": 1,
     *     "user_id": 123,
     *     "balance": "5250.00",
     *     "currency": "NPR",
     *     "created_at": "2025-10-20T10:30:00.000000Z",
     *     "updated_at": "2025-10-20T15:45:00.000000Z"
     *   }
     * }
     */
    public function getBalance(Request $request): JsonResponse
    {
        $wallet = Wallet::getOrCreate($request->user()->id);

        return response()->json([
            'success' => true,
            'data'    => $wallet,
        ]);
    }

    /**
     * Get wallet transactions.
     *
     * Get paginated transaction history for the authenticated creator's wallet.
     *
     * @queryParam type string Filter by transaction type (CREDIT or DEBIT). Example: CREDIT
     * @queryParam per_page int Number of transactions per page (default: 20). Example: 10
     *
     * @response 200 {
     *   "success": true,
     *   "data": {
     *     "current_page": 1,
     *     "data": [
     *       {
     *         "id": 1,
     *         "wallet_id": 1,
     *         "type": "CREDIT",
     *         "amount": "850.00",
     *         "balance_after": "5250.00",
     *         "description": "Payment for collaboration #42",
     *         "related_type": "App\\Models\\Collaboration",
     *         "related_id": 42,
     *         "metadata": {
     *           "total_amount": "1000.00",
     *           "commission": "150.00",
     *           "commission_rate": 0.15,
     *           "payment_id": 15
     *         },
     *         "created_at": "2025-10-20T15:45:00.000000Z"
     *       }
     *     ],
     *     "per_page": 20,
     *     "total": 15
     *   }
     * }
     */
    public function getTransactions(Request $request): JsonResponse
    {
        $wallet = Wallet::getOrCreate($request->user()->id);

        $query = $wallet->transactions();

        // Filter by type if provided
        if ($request->has('type')) {
            $query->where('type', strtoupper($request->type));
        }

        $perPage = $request->input('per_page', 20);
        $transactions = $query->paginate($perPage);

        return response()->json([
            'success' => true,
            'data'    => $transactions,
        ]);
    }

    /**
     * Get wallet statistics.
     *
     * Get statistics about wallet transactions (total earned, total withdrawn, etc.).
     *
     * @response 200 {
     *   "success": true,
     *   "data": {
     *     "current_balance": "5250.00",
     *     "total_earned": "8500.00",
     *     "total_withdrawn": "3250.00",
     *     "total_credits": 12,
     *     "total_debits": 3,
     *     "currency": "NPR"
     *   }
     * }
     */
    public function getStatistics(Request $request): JsonResponse
    {
        $wallet = Wallet::getOrCreate($request->user()->id);

        $totalEarned = $wallet->transactions()
            ->where('type', 'CREDIT')
            ->sum('amount');

        $totalWithdrawn = $wallet->transactions()
            ->where('type', 'DEBIT')
            ->sum('amount');

        $totalCredits = $wallet->transactions()
            ->where('type', 'CREDIT')
            ->count();

        $totalDebits = $wallet->transactions()
            ->where('type', 'DEBIT')
            ->count();

        return response()->json([
            'success' => true,
            'data'    => [
                'current_balance' => $wallet->balance,
                'total_earned'    => $totalEarned,
                'total_withdrawn' => $totalWithdrawn,
                'total_credits'   => $totalCredits,
                'total_debits'    => $totalDebits,
                'currency'        => $wallet->currency,
            ],
        ]);
    }
}
