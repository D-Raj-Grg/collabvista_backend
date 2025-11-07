<?php

namespace App\Models;

use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int                 $id
 * @property string              $uuid
 * @property int                 $user_id
 * @property float               $amount
 * @property string              $method
 * @property array|null          $account_details
 * @property string              $status
 * @property string|null         $admin_note
 * @property int|null            $approved_by
 * @property \Carbon\Carbon|null $processed_at
 * @property int|null            $payment_id
 * @property \Carbon\Carbon|null $created_at
 * @property \Carbon\Carbon|null $updated_at
 * @property \Carbon\Carbon|null $deleted_at
 */
class PayoutRequest extends Model
{
    use HasFactory;
    use HasUuid;
    use SoftDeletes;

    protected $fillable = [
        'user_id',
        'organization_id',
        'user_type',
        'amount',
        'method',
        'account_details',
        'verification_documents',
        'status',
        'admin_note',
        'approved_by',
        'processed_at',
        'last_payout_date',
        'payment_id',
    ];

    protected $casts = [
        'amount'                 => 'decimal:2',
        'account_details'        => 'array',
        'verification_documents' => 'array',
        'processed_at'           => 'datetime',
        'last_payout_date'       => 'datetime',
    ];

    protected $hidden = [
        'id',
        'user_id',
        'approved_by',
        'payment_id',
        'account_details', // Hide sensitive payment details
    ];

    /**
     * Get the user that requested the payout.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the admin who approved the payout.
     */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /**
     * Get the payment transaction.
     */
    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    /**
     * Get the organization (for brand payouts).
     */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    /**
     * Scope to filter pending requests.
     */
    public function scopePending($query)
    {
        return $query->where('status', 'PENDING');
    }

    /**
     * Scope to filter approved requests.
     */
    public function scopeApproved($query)
    {
        return $query->where('status', 'APPROVED');
    }

    /**
     * Scope to filter completed requests.
     */
    public function scopeCompleted($query)
    {
        return $query->where('status', 'COMPLETED');
    }

    /**
     * Scope to filter rejected requests.
     */
    public function scopeRejected($query)
    {
        return $query->where('status', 'REJECTED');
    }

    /**
     * Check if payout can be approved.
     */
    public function canBeApproved(): bool
    {
        return $this->status === 'PENDING';
    }

    /**
     * Check if payout can be rejected.
     */
    public function canBeRejected(): bool
    {
        return in_array($this->status, ['PENDING', 'APPROVED']);
    }

    /**
     * Get minimum payout amount based on user type.
     */
    public static function getMinimumAmount(string $userType): float
    {
        return $userType === 'BRAND' ? 5000.00 : 1000.00;
    }

    /**
     * Get allowed payment methods based on user type.
     */
    public static function getAllowedMethods(string $userType): array
    {
        if ($userType === 'BRAND') {
            return ['bank_transfer'];
        }

        return ['esewa', 'khalti', 'bank_transfer'];
    }

    /**
     * Check if user can request a new payout (frequency limit for brands).
     */
    public static function canRequestPayout(int $userId, ?int $organizationId, string $userType): bool
    {
        // Creators have no frequency limit
        if ($userType === 'CREATOR') {
            return true;
        }

        // Brands: Check for payout in last 30 days
        $lastPayout = self::where('organization_id', $organizationId)
            ->where('user_type', 'BRAND')
            ->whereIn('status', ['COMPLETED'])
            ->where('last_payout_date', '>=', now()->subDays(30))
            ->first();

        return $lastPayout === null;
    }

    /**
     * Get days remaining until next payout allowed (for brands).
     */
    public static function getDaysUntilNextPayout(?int $organizationId): ?int
    {
        $lastPayout = self::where('organization_id', $organizationId)
            ->where('user_type', 'BRAND')
            ->whereIn('status', ['COMPLETED'])
            ->orderBy('last_payout_date', 'desc')
            ->first();

        if (!$lastPayout || !$lastPayout->last_payout_date) {
            return null;
        }

        $nextAllowedDate = $lastPayout->last_payout_date->addDays(30);
        $daysRemaining = now()->diffInDays($nextAllowedDate, false);

        return $daysRemaining > 0 ? (int) ceil($daysRemaining) : null;
    }

    /**
     * Check if organization has pending payout.
     */
    public static function hasPendingPayout(int $userId, ?int $organizationId, string $userType): bool
    {
        $query = self::whereIn('status', ['PENDING', 'APPROVED', 'PROCESSING']);

        if ($userType === 'BRAND' && $organizationId) {
            $query->where('organization_id', $organizationId);
        } else {
            $query->where('user_id', $userId);
        }

        return $query->exists();
    }
}
