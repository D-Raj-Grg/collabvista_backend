<?php

namespace App\Models;

use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int                 $id
 * @property string              $uuid
 * @property int|null            $campaign_id
 * @property int                 $creator_id
 * @property int                 $brand_id
 * @property int|null            $service_id
 * @property string|null         $brief
 * @property array|null          $deliverables
 * @property float               $agreed_price
 * @property \Carbon\Carbon|null $deadline
 * @property int                 $allowed_revisions
 * @property int                 $revision_count
 * @property string              $status
 * @property string              $payment_status
 * @property int|null            $payment_id
 * @property string              $conversation_status
 * @property \Carbon\Carbon|null $conversation_status_changed_at
 * @property int|null            $conversation_status_changed_by
 * @property int|null            $creator_rating
 * @property string|null         $creator_review
 * @property int|null            $brand_rating
 * @property string|null         $brand_review
 * @property \Carbon\Carbon|null $disputed_at
 * @property string|null         $dispute_reason
 * @property string|null         $admin_notes
 * @property \Carbon\Carbon|null $created_at
 * @property \Carbon\Carbon|null $updated_at
 * @property \Carbon\Carbon|null $deleted_at
 */
class Collaboration extends Model
{
    use HasFactory;
    use HasUuid;
    use SoftDeletes;

    protected $fillable = [
        'campaign_id',
        'creator_id',
        'creator_organization_id',
        'brand_id',
        'service_id',
        'brief',
        'deliverables',
        'agreed_price',
        'deadline',
        'allowed_revisions',
        'revision_count',
        'status',
        'payment_status',
        'payment_id',
        'conversation_status',
        'conversation_status_changed_at',
        'conversation_status_changed_by',
        'creator_rating',
        'creator_review',
        'brand_rating',
        'brand_review',
        'disputed_at',
        'dispute_reason',
        'disputed_by',
        'disputed_by_party',
        'dispute_category',
        'dispute_severity',
        'admin_first_viewed_at',
        'admin_assigned_to',
        'admin_notes',
        'resolution_type',
        'creator_percentage',
        'brand_percentage',
        'creator_payout',
        'brand_refund',
        'refund_includes_commission',
        'resolved_at',
        'resolved_by',
        'resolution_notes',
        'creator_resolution_rating',
        'brand_resolution_rating',
        'creator_resolution_feedback',
        'brand_resolution_feedback',
    ];

    protected $casts = [
        'deliverables'                   => 'array',
        'agreed_price'                   => 'decimal:2',
        'deadline'                       => 'date',
        'allowed_revisions'              => 'integer',
        'revision_count'                 => 'integer',
        'creator_rating'                 => 'integer',
        'brand_rating'                   => 'integer',
        'disputed_at'                    => 'datetime',
        'admin_first_viewed_at'          => 'datetime',
        'conversation_status_changed_at' => 'datetime',
        'creator_percentage'             => 'decimal:2',
        'brand_percentage'               => 'decimal:2',
        'creator_payout'                 => 'decimal:2',
        'brand_refund'                   => 'decimal:2',
        'resolved_at'                    => 'datetime',
        'creator_resolution_rating'      => 'integer',
        'brand_resolution_rating'        => 'integer',
    ];

    protected $hidden = [
        'id',
        'campaign_id',
        'creator_id',
        'brand_id',
        'service_id',
        'payment_id',
    ];

    /**
     * Get the campaign for the collaboration.
     */
    public function campaign(): BelongsTo
    {
        return $this->belongsTo(Campaign::class);
    }

    /**
     * Get the creator user for the collaboration.
     * Note: This is the legacy relationship. Use creatorOrganization() for wallet operations.
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creator_id');
    }

    /**
     * Get the creator organization for the collaboration.
     * Use this for wallet operations and payouts.
     */
    public function creatorOrganization(): BelongsTo
    {
        return $this->belongsTo(Organization::class, 'creator_organization_id');
    }

    /**
     * Get the brand organization for the collaboration.
     */
    public function brand(): BelongsTo
    {
        return $this->belongsTo(Organization::class, 'brand_id');
    }

    /**
     * Get the service for the collaboration.
     */
    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    /**
     * Get the payment for the collaboration.
     */
    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    /**
     * Get the messages for the collaboration.
     */
    public function messages(): HasMany
    {
        return $this->hasMany(Message::class);
    }

    /**
     * Get the dispute history for the collaboration.
     */
    public function disputeHistory(): HasMany
    {
        return $this->hasMany(DisputeHistory::class);
    }

    /**
     * Get the dispute evidence for the collaboration.
     */
    public function disputeEvidence(): HasMany
    {
        return $this->hasMany(DisputeEvidence::class);
    }

    /**
     * Get the user who raised the dispute.
     */
    public function disputedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'disputed_by');
    }

    /**
     * Get the admin assigned to the dispute.
     */
    public function adminAssigned(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_assigned_to');
    }

    /**
     * Scope to filter by status.
     */
    public function scopeWithStatus($query, string $status)
    {
        return $query->where('status', $status);
    }

    /**
     * Scope to filter pending collaborations.
     */
    public function scopePending($query)
    {
        return $query->where('status', 'PENDING');
    }

    /**
     * Scope to filter active collaborations.
     */
    public function scopeActive($query)
    {
        return $query->whereIn('status', ['ACCEPTED', 'IN_PROGRESS', 'DELIVERED']);
    }

    /**
     * Scope to filter completed collaborations.
     */
    public function scopeCompleted($query)
    {
        return $query->where('status', 'COMPLETED');
    }

    /**
     * Scope to filter disputed collaborations.
     */
    public function scopeDisputed($query)
    {
        return $query->where('status', 'DISPUTED');
    }

    /**
     * Scope to filter by payment status.
     */
    public function scopeWithPaymentStatus($query, string $status)
    {
        return $query->where('payment_status', $status);
    }

    /**
     * Check if collaboration can be rated.
     */
    public function canBeRated(): bool
    {
        return $this->status === 'COMPLETED';
    }

    /**
     * Check if more revisions are allowed.
     */
    public function canRequestRevision(): bool
    {
        return $this->revision_count < $this->allowed_revisions;
    }

    /**
     * Get the user who last changed conversation status.
     */
    public function conversationStatusChanger(): BelongsTo
    {
        return $this->belongsTo(User::class, 'conversation_status_changed_by');
    }

    /**
     * Scope to filter by conversation status.
     */
    public function scopeConversationStatus($query, string $status)
    {
        return $query->where('conversation_status', $status);
    }

    /**
     * Scope for active conversations (not archived).
     */
    public function scopeActiveConversations($query)
    {
        return $query->whereIn('conversation_status', ['ACTIVE', 'COMPLETED']);
    }

    /**
     * Scope for archived conversations.
     */
    public function scopeArchivedConversations($query)
    {
        return $query->where('conversation_status', 'ARCHIVED');
    }

    /**
     * Check if conversation allows new messages.
     */
    public function canSendMessages(): bool
    {
        return $this->conversation_status === 'ACTIVE';
    }

    /**
     * Check if conversation is completed.
     */
    public function isConversationCompleted(): bool
    {
        return $this->conversation_status === 'COMPLETED';
    }

    /**
     * Check if conversation is archived.
     */
    public function isConversationArchived(): bool
    {
        return $this->conversation_status === 'ARCHIVED';
    }

    /**
     * Update conversation status with tracking.
     */
    public function updateConversationStatus(string $status, User $user): bool
    {
        $validStatuses = ['ACTIVE', 'COMPLETED', 'ARCHIVED'];

        if (!in_array($status, $validStatuses)) {
            return false;
        }

        $this->update([
            'conversation_status'            => $status,
            'conversation_status_changed_at' => now(),
            'conversation_status_changed_by' => $user->id,
        ]);

        // Log system message
        Message::create([
            'collaboration_id' => $this->id,
            'sender_id'        => $user->id,
            'receiver_id'      => $user->user_type === 'CREATOR'
                ? $this->brand->owner_id
                : $this->creator_id,
            'is_system' => true,
            'message'   => 'Conversation marked as ' . strtolower($status) . " by {$user->name}",
        ]);

        return true;
    }
}
