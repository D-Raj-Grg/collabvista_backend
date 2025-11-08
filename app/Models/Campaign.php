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
 * @property int                 $brand_id
 * @property int                 $workspace_id
 * @property string              $title
 * @property string              $description
 * @property string|null         $category
 * @property string|null         $brief_document
 * @property float|null          $budget_min
 * @property float|null          $budget_max
 * @property \Carbon\Carbon|null $deadline
 * @property array|null          $target_creators
 * @property string              $status
 * @property \Carbon\Carbon|null $created_at
 * @property \Carbon\Carbon|null $updated_at
 * @property \Carbon\Carbon|null $deleted_at
 */
class Campaign extends Model
{
    use HasFactory;
    use HasUuid;
    use SoftDeletes;

    protected $fillable = [
        'brand_id',
        'workspace_id',
        'title',
        'description',
        'category',
        'brief_document',
        'budget_min',
        'budget_max',
        'deadline',
        'target_creators',
        'status',
    ];

    protected $casts = [
        'budget_min'      => 'decimal:2',
        'budget_max'      => 'decimal:2',
        'deadline'        => 'date',
        'target_creators' => 'array',
    ];

    protected $hidden = [
        'id',
        'brand_id',
        'workspace_id',
    ];

    /**
     * Get the brand organization that owns the campaign.
     */
    public function brand(): BelongsTo
    {
        return $this->belongsTo(Organization::class, 'brand_id');
    }

    /**
     * Get the workspace that owns the campaign.
     */
    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    /**
     * Get the collaborations for the campaign.
     */
    public function collaborations(): HasMany
    {
        return $this->hasMany(Collaboration::class);
    }

    /**
     * Scope to filter by status.
     */
    public function scopeWithStatus($query, string $status)
    {
        return $query->where('status', $status);
    }

    /**
     * Scope to filter running campaigns.
     */
    public function scopeRunning($query)
    {
        return $query->where('status', 'RUNNING');
    }

    /**
     * Scope to filter active campaigns (RUNNING).
     */
    public function scopeActive($query)
    {
        return $query->where('status', 'RUNNING');
    }

    /**
     * Scope to get active collaborations (not terminal states).
     */
    public function scopeActiveCollaborations($query)
    {
        return $query->whereIn('status', ['PENDING', 'ACCEPTED', 'IN_PROGRESS', 'DELIVERED']);
    }

    /**
     * Check if campaign has any active collaborations.
     */
    public function hasActiveCollaborations(): bool
    {
        return $this->collaborations()
            ->whereIn('status', ['PENDING', 'ACCEPTED', 'IN_PROGRESS', 'DELIVERED'])
            ->exists();
    }

    /**
     * Get count of active collaborations.
     */
    public function getActiveCollaborationsCount(): int
    {
        return $this->collaborations()
            ->whereIn('status', ['PENDING', 'ACCEPTED', 'IN_PROGRESS', 'DELIVERED'])
            ->count();
    }

    /**
     * Check if campaign is editable by brands.
     * Terminal states (COMPLETED/CANCELLED) are not editable.
     */
    public function isEditable(): bool
    {
        return !in_array($this->status, ['COMPLETED', 'CANCELLED'], true);
    }

    /**
     * Check if campaign is in a terminal state.
     */
    public function isTerminal(): bool
    {
        return in_array($this->status, ['COMPLETED', 'CANCELLED'], true);
    }

    /**
     * Get list of editable fields based on current status and collaborations.
     *
     * @return array<string>
     */
    public function getEditableFields(): array
    {
        // Terminal states: no fields editable
        if ($this->isTerminal()) {
            return [];
        }

        // DRAFT: all fields editable
        if ($this->status === 'DRAFT') {
            return [
                'title',
                'description',
                'category',
                'brief_document',
                'budget_min',
                'budget_max',
                'deadline',
                'target_creators',
            ];
        }

        // RUNNING/PAUSED with active collaborations: budget and deadline locked
        if (($this->status === 'RUNNING' || $this->status === 'PAUSED') && $this->hasActiveCollaborations()) {
            return [
                'title',
                'description',
                'category',
                'brief_document',
                'target_creators',
            ];
        }

        // RUNNING/PAUSED without active collaborations: all fields editable
        return [
            'title',
            'description',
            'category',
            'brief_document',
            'budget_min',
            'budget_max',
            'deadline',
            'target_creators',
        ];
    }

    /**
     * Check if a specific field is editable.
     */
    public function isFieldEditable(string $field): bool
    {
        return in_array($field, $this->getEditableFields(), true);
    }
}
