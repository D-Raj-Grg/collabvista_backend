<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class Wallet extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'balance',
        'currency',
    ];

    protected $casts = [
        'balance' => 'decimal:2',
    ];

    /**
     * Get the user that owns the wallet.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get all transactions for this wallet.
     */
    public function transactions(): HasMany
    {
        return $this->hasMany(WalletTransaction::class)->orderBy('created_at', 'desc');
    }

    /**
     * Credit amount to wallet with atomic transaction.
     *
     * @param float       $amount      Amount to credit
     * @param string      $description Transaction description
     * @param string|null $relatedType Related model type (e.g., 'App\Models\Collaboration')
     * @param int|null    $relatedId   Related model ID
     * @param array|null  $metadata    Additional metadata
     */
    public function credit(
        float $amount,
        string $description,
        ?string $relatedType = null,
        ?int $relatedId = null,
        ?array $metadata = null
    ): WalletTransaction {
        return DB::transaction(function () use ($amount, $description, $relatedType, $relatedId, $metadata) {
            // Lock wallet row for update to prevent race conditions
            $wallet = self::lockForUpdate()->find($this->id);

            $newBalance = $wallet->balance + $amount;
            $wallet->update(['balance' => $newBalance]);

            return $wallet->transactions()->create([
                'type'          => 'CREDIT',
                'amount'        => $amount,
                'balance_after' => $newBalance,
                'description'   => $description,
                'related_type'  => $relatedType,
                'related_id'    => $relatedId,
                'metadata'      => $metadata,
            ]);
        });
    }

    /**
     * Debit amount from wallet with atomic transaction.
     *
     * @param float       $amount      Amount to debit
     * @param string      $description Transaction description
     * @param string|null $relatedType Related model type
     * @param int|null    $relatedId   Related model ID
     * @param array|null  $metadata    Additional metadata
     *
     * @throws \Exception If insufficient balance
     */
    public function debit(
        float $amount,
        string $description,
        ?string $relatedType = null,
        ?int $relatedId = null,
        ?array $metadata = null
    ): WalletTransaction {
        return DB::transaction(function () use ($amount, $description, $relatedType, $relatedId, $metadata) {
            // Lock wallet row for update
            $wallet = self::lockForUpdate()->find($this->id);

            if ($wallet->balance < $amount) {
                throw new \Exception('Insufficient wallet balance');
            }

            $newBalance = $wallet->balance - $amount;
            $wallet->update(['balance' => $newBalance]);

            return $wallet->transactions()->create([
                'type'          => 'DEBIT',
                'amount'        => $amount,
                'balance_after' => $newBalance,
                'description'   => $description,
                'related_type'  => $relatedType,
                'related_id'    => $relatedId,
                'metadata'      => $metadata,
            ]);
        });
    }

    /**
     * Check if wallet has sufficient balance.
     *
     * @param float $amount Amount to check
     */
    public function hasSufficientBalance(float $amount): bool
    {
        return $this->balance >= $amount;
    }

    /**
     * Get or create wallet for a user.
     *
     * @param int    $userId   User ID
     * @param string $currency Currency code (default: NPR)
     */
    public static function getOrCreate(int $userId, string $currency = 'NPR'): self
    {
        return self::firstOrCreate(
            ['user_id' => $userId],
            ['balance' => 0.00, 'currency' => $currency]
        );
    }
}
