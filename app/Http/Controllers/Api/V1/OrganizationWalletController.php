<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\OrganizationWallet;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrganizationWalletController extends Controller
{
    /**
     * Get organization wallet balance.
     *
     * Returns wallet balance for the user's current organization.
     */
    public function balance(Request $request): JsonResponse
    {
        $user = $request->user();
        $organizationId = $user->current_organization_id;

        if (!$organizationId) {
            return $this->errorResponse('No active organization selected', 400);
        }

        $wallet = OrganizationWallet::where('organization_id', $organizationId)->first();

        if (!$wallet) {
            // Create wallet if doesn't exist
            $wallet = OrganizationWallet::getOrCreate($organizationId);
        }

        return $this->successResponse([
            'balance'  => (float) $wallet->balance,
            'currency' => $wallet->currency,
        ]);
    }

    /**
     * Get organization wallet transactions.
     *
     * Returns paginated transaction history for the user's current organization.
     */
    public function transactions(Request $request): JsonResponse
    {
        $user = $request->user();
        $organizationId = $user->current_organization_id;

        if (!$organizationId) {
            return $this->errorResponse('No active organization selected', 400);
        }

        $wallet = OrganizationWallet::where('organization_id', $organizationId)->first();

        if (!$wallet) {
            return $this->successResponse([
                'data'         => [],
                'current_page' => 1,
                'total'        => 0,
            ]);
        }

        $transactions = $wallet->transactions()
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        return $this->successResponse($transactions);
    }

    /**
     * Get organization wallet statistics.
     *
     * Returns earnings and payout statistics for the organization.
     */
    public function statistics(Request $request): JsonResponse
    {
        $user = $request->user();
        $organizationId = $user->current_organization_id;

        if (!$organizationId) {
            return $this->errorResponse('No active organization selected', 400);
        }

        $wallet = OrganizationWallet::where('organization_id', $organizationId)->first();

        if (!$wallet) {
            return $this->successResponse([
                'total_earned'          => 0,
                'total_withdrawn'       => 0,
                'pending_payout_amount' => 0,
                'pending_payout_count'  => 0,
            ]);
        }

        // Calculate total earnings (all credits)
        $totalEarned = $wallet->transactions()
            ->where('type', 'CREDIT')
            ->sum('amount');

        // Calculate total withdrawn (all debits)
        $totalWithdrawn = $wallet->transactions()
            ->where('type', 'DEBIT')
            ->sum('amount');

        // Get pending payouts for this organization (brand payouts)
        $pendingPayouts = \App\Models\PayoutRequest::where('organization_id', $organizationId)
            ->where('user_type', 'BRAND')
            ->whereIn('status', ['PENDING', 'APPROVED', 'PROCESSING'])
            ->get();

        return $this->successResponse([
            'total_earned'          => (float) $totalEarned,
            'total_withdrawn'       => (float) $totalWithdrawn,
            'pending_payout_amount' => (float) $pendingPayouts->sum('amount'),
            'pending_payout_count'  => $pendingPayouts->count(),
        ]);
    }
}
