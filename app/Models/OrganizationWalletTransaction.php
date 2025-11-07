<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class OrganizationWalletTransaction extends Model
{
    use HasFactory;

    protected $fillable = [
        'organization_wallet_id',
        'type',
        'amount',
        'balance_after',
        'description',
        'related_type',
        'related_id',
        'metadata',
    ];

    protected $casts = [
        'amount'        => 'decimal:2',
        'balance_after' => 'decimal:2',
        'metadata'      => 'array',
    ];

    /**
     * Get the wallet that owns this transaction.
     */
    public function organizationWallet(): BelongsTo
    {
        return $this->belongsTo(OrganizationWallet::class);
    }

    /**
     * Get the related model (polymorphic).
     */
    public function related(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Scope to filter by transaction type.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @param string                                $type  'CREDIT' or 'DEBIT'
     *
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeOfType($query, string $type)
    {
        return $query->where('type', $type);
    }

    /**
     * Scope to filter credit transactions.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     *
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeCredits($query)
    {
        return $query->where('type', 'CREDIT');
    }

    /**
     * Scope to filter debit transactions.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     *
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeDebits($query)
    {
        return $query->where('type', 'DEBIT');
    }

    /**
     * Check if transaction is a credit.
     */
    public function isCredit(): bool
    {
        return $this->type === 'CREDIT';
    }

    /**
     * Check if transaction is a debit.
     */
    public function isDebit(): bool
    {
        return $this->type === 'DEBIT';
    }
}
