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
        'amount',
        'method',
        'account_details',
        'status',
        'admin_note',
        'approved_by',
        'processed_at',
        'payment_id',
    ];

    protected $casts = [
        'amount'          => 'decimal:2',
        'account_details' => 'array',
        'processed_at'    => 'datetime',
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
}
