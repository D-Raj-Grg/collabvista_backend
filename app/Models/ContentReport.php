<?php

namespace App\Models;

use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * @property int                 $id
 * @property string              $uuid
 * @property int                 $reporter_id
 * @property string              $target_type
 * @property int                 $target_id
 * @property string              $reason
 * @property string|null         $evidence
 * @property string              $status
 * @property int|null            $reviewed_by
 * @property string|null         $review_notes
 * @property string|null         $action_taken
 * @property \Carbon\Carbon      $created_at
 * @property \Carbon\Carbon      $updated_at
 */
class ContentReport extends Model
{
    use HasFactory;
    use HasUuid;

    protected $fillable = [
        'reporter_id',
        'target_type',
        'target_id',
        'reason',
        'evidence',
        'status',
        'reviewed_by',
        'review_notes',
        'action_taken',
    ];

    protected $hidden = [
        'id',
        'reporter_id',
        'reviewed_by',
        'target_id',
    ];

    /**
     * Get the user who reported the content.
     */
    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reporter_id');
    }

    /**
     * Get the admin who reviewed the report.
     */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /**
     * Get the reported target (polymorphic).
     */
    public function target(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Scope for pending reports.
     */
    public function scopePending($query)
    {
        return $query->where('status', 'PENDING');
    }

    /**
     * Scope for reviewed reports.
     */
    public function scopeReviewed($query)
    {
        return $query->where('status', 'REVIEWED');
    }

    /**
     * Scope for actioned reports.
     */
    public function scopeActioned($query)
    {
        return $query->where('status', 'ACTIONED');
    }

    /**
     * Scope for dismissed reports.
     */
    public function scopeDismissed($query)
    {
        return $query->where('status', 'DISMISSED');
    }

    /**
     * Scope by target type.
     */
    public function scopeOfType($query, string $type)
    {
        return $query->where('target_type', strtoupper($type));
    }

    /**
     * Check if report is pending.
     */
    public function isPending(): bool
    {
        return $this->status === 'PENDING';
    }

    /**
     * Check if report has been reviewed.
     */
    public function isReviewed(): bool
    {
        return in_array($this->status, ['REVIEWED', 'ACTIONED', 'DISMISSED']);
    }
}
