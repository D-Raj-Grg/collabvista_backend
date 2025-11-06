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
     * Scope to filter open campaigns.
     */
    public function scopeOpen($query)
    {
        return $query->where('status', 'OPEN');
    }

    /**
     * Scope to filter active campaigns (OPEN or IN_PROGRESS).
     */
    public function scopeActive($query)
    {
        return $query->whereIn('status', ['OPEN', 'IN_PROGRESS']);
    }
}
