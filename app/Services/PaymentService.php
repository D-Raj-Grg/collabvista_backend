<?php

namespace App\Services;

use App\Models\Collaboration;
use App\Models\Payment;
use App\Models\Wallet;

class PaymentService
{
    /**
     * Platform commission rate (15%).
     */
    public const COMMISSION_RATE = 0.15;

    /**
     * Calculate commission amount from total.
     *
     * @param float $amount Total amount
     *
     * @return float Commission amount
     */
    public function calculateCommission(float $amount): float
    {
        return round($amount * self::COMMISSION_RATE, 2);
    }

    /**
     * Calculate net amount after commission.
     *
     * @param float $amount Total amount
     *
     * @return float Net amount (amount - commission)
     */
    public function calculateNetAmount(float $amount): float
    {
        return round($amount - $this->calculateCommission($amount), 2);
    }

    /**
     * Process collaboration payment and credit creator wallet.
     *
     *
     *
     *
     * @throws \Exception
     *
     * @return array ['commission' => float, 'net_amount' => float, 'transaction' => WalletTransaction]
     */
    public function processCollaborationPayment(Collaboration $collaboration, Payment $payment): array
    {
        if ($payment->payment_type !== 'ESCROW') {
            throw new \Exception('Payment must be of type ESCROW');
        }

        if ($payment->status !== 'completed') {
            throw new \Exception('Payment must be completed before processing');
        }

        $totalAmount = (float) $payment->amount;
        $commission = $this->calculateCommission($totalAmount);
        $netAmount = $this->calculateNetAmount($totalAmount);

        // Get or create creator organization wallet (not user wallet)
        $wallet = \App\Models\OrganizationWallet::getOrCreate($collaboration->creator_organization_id);

        // Credit creator organization wallet with net amount
        $briefPreview = $collaboration->brief
            ? (strlen($collaboration->brief) > 50
                ? substr($collaboration->brief, 0, 50) . '...'
                : $collaboration->brief)
            : "Collaboration #{$collaboration->id}";

        $transaction = $wallet->credit(
            $netAmount,
            "Payment received: {$briefPreview}",
            Collaboration::class,
            $collaboration->id,
            [
                'total_amount'        => $totalAmount,
                'commission'          => $commission,
                'commission_rate'     => self::COMMISSION_RATE,
                'payment_id'          => $payment->id,
                'collaboration_uuid'  => $collaboration->uuid,
                'collaboration_brief' => $collaboration->brief,
            ]
        );

        // Update payment with commission details
        $payment->update([
            'commission_rate'   => self::COMMISSION_RATE,
            'commission_amount' => $commission,
            'net_amount'        => $netAmount,
        ]);

        return [
            'commission'  => $commission,
            'net_amount'  => $netAmount,
            'transaction' => $transaction,
        ];
    }

    /**
     * Process payout request.
     *
     * @param int    $userId         User ID
     * @param float  $amount         Amount to payout
     * @param string $paymentMethod  Payment method (esewa/khalti)
     * @param array  $paymentDetails Payment details (account number, etc.)
     *
     * @throws \Exception
     *
     * @return array ['wallet_transaction' => WalletTransaction, 'payout_request' => PayoutRequest]
     */
    public function processPayout(int $userId, float $amount, string $paymentMethod, array $paymentDetails): array
    {
        $wallet = Wallet::where('user_id', $userId)->first();

        if (!$wallet) {
            throw new \Exception('Wallet not found');
        }

        if (!$wallet->hasSufficientBalance($amount)) {
            throw new \Exception('Insufficient wallet balance');
        }

        // Debit from wallet
        $transaction = $wallet->debit(
            $amount,
            "Payout request via {$paymentMethod}",
            null,
            null,
            [
                'payment_method'  => $paymentMethod,
                'payment_details' => $paymentDetails,
            ]
        );

        // Create payout request (will be created in PayoutRequest model later)
        // For now, return the transaction
        return [
            'wallet_transaction' => $transaction,
            'amount'             => $amount,
            'payment_method'     => $paymentMethod,
        ];
    }

    /**
     * Get payment breakdown (total, commission, net).
     *
     * @param float $amount Total amount
     */
    public function getPaymentBreakdown(float $amount): array
    {
        $commission = $this->calculateCommission($amount);
        $netAmount = $this->calculateNetAmount($amount);

        return [
            'total_amount'          => $amount,
            'commission'            => $commission,
            'commission_rate'       => self::COMMISSION_RATE,
            'commission_percentage' => self::COMMISSION_RATE * 100,
            'net_amount'            => $netAmount,
        ];
    }
}
