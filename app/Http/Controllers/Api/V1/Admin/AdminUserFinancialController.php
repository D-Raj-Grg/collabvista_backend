<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Api\BaseApiController;
use App\Models\OrganizationWallet;
use App\Models\Payment;
use App\Models\PayoutRequest;
use App\Models\User;
use App\Models\UserWallet;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * @group Admin - User Financial Data
 *
 * Admin APIs for viewing user financial information.
 */
class AdminUserFinancialController extends BaseApiController
{
    /**
     * Get user financial summary.
     */
    public function financialSummary(string $uuid): JsonResponse
    {
        $user = User::where('uuid', $uuid)->firstOrFail();

        $summary = [
            'wallet_balance'            => 0,
            'total_earnings'            => 0,
            'total_spent'               => 0,
            'pending_in_escrow'         => 0,
            'total_payouts_received'    => 0,
            'total_payouts_sent'        => 0,
            'commission_paid'           => 0,
            'average_project_value'     => 0,
            'pending_payout_requests'   => 0,
            'completed_payout_requests' => 0,
        ];

        // Get wallet balance
        if ($user->user_type === 'CREATOR') {
            $wallet = UserWallet::getOrCreate($user->id);
            $summary['wallet_balance'] = (float) $wallet->balance;

            // Total earnings from completed collaborations
            $summary['total_earnings'] = (float) Payment::where('user_id', $user->id)
                ->where('status', 'completed')
                ->where('payment_type', 'ESCROW')
                ->sum('net_amount');

            // Total payouts received
            $summary['total_payouts_received'] = (float) PayoutRequest::where('user_id', $user->id)
                ->where('status', 'COMPLETED')
                ->sum('amount');

            // Commission paid to platform
            $summary['commission_paid'] = (float) Payment::where('user_id', $user->id)
                ->where('status', 'completed')
                ->where('payment_type', 'ESCROW')
                ->sum('commission_amount');
        } else {
            // For brands, aggregate from all owned organizations
            $ownedOrganizations = $user->ownedOrganizations()->pluck('id');

            foreach ($ownedOrganizations as $orgId) {
                $orgWallet = OrganizationWallet::getOrCreate($orgId);
                $summary['wallet_balance'] += (float) $orgWallet->balance;
            }

            // Total spent on collaborations
            $summary['total_spent'] = (float) Payment::whereIn('organization_id', $ownedOrganizations)
                ->where('status', 'completed')
                ->where('payment_type', 'ESCROW')
                ->sum('amount');
        }

        // Pending in escrow (active collaborations)
        $summary['pending_in_escrow'] = (float) $user->creatorCollaborations()
            ->whereIn('status', ['ACCEPTED', 'IN_PROGRESS', 'DELIVERED'])
            ->whereNotNull('payment_id')
            ->sum('agreed_price');

        // Average project value
        $totalCollaborations = $user->creatorCollaborations()->where('status', 'COMPLETED')->count();
        if ($totalCollaborations > 0) {
            $summary['average_project_value'] = (float) $user->creatorCollaborations()
                ->where('status', 'COMPLETED')
                ->avg('agreed_price');
        }

        // Payout request counts
        $summary['pending_payout_requests'] = PayoutRequest::where('user_id', $user->id)
            ->where('status', 'PENDING')
            ->count();

        $summary['completed_payout_requests'] = PayoutRequest::where('user_id', $user->id)
            ->where('status', 'COMPLETED')
            ->count();

        return $this->successResponse($summary);
    }

    /**
     * Get user wallet transactions.
     */
    public function walletTransactions(string $uuid, Request $request): JsonResponse
    {
        $user = User::where('uuid', $uuid)->firstOrFail();

        $perPage = $request->input('per_page', 20);

        if ($user->user_type === 'CREATOR') {
            $wallet = UserWallet::getOrCreate($user->id);
            $transactions = $wallet->transactions()
                ->orderBy('created_at', 'desc')
                ->paginate($perPage);
        } else {
            // For brands, get transactions from all owned organizations
            $ownedOrganizations = $user->ownedOrganizations()->pluck('id');
            $transactions = \App\Models\OrganizationWalletTransaction::whereIn('organization_wallet_id', function ($query) use ($ownedOrganizations): void {
                $query->select('id')
                    ->from('organization_wallets')
                    ->whereIn('organization_id', $ownedOrganizations);
            })
                ->with('wallet.organization')
                ->orderBy('created_at', 'desc')
                ->paginate($perPage);
        }

        return $this->successResponse($transactions);
    }

    /**
     * Get user payout requests.
     */
    public function payoutRequests(string $uuid, Request $request): JsonResponse
    {
        $user = User::where('uuid', $uuid)->firstOrFail();

        $perPage = $request->input('per_page', 10);

        $payouts = PayoutRequest::where('user_id', $user->id)
            ->orderBy('created_at', 'desc')
            ->paginate($perPage);

        return $this->successResponse($payouts);
    }
}
