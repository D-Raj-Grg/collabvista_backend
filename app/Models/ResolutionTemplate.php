<?php

namespace App\Models;

use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int            $id
 * @property string         $uuid
 * @property string         $name
 * @property string|null    $description
 * @property string         $resolution_type
 * @property float|null     $creator_percentage
 * @property float|null     $brand_percentage
 * @property string         $notes_template
 * @property string|null    $dispute_category
 * @property int            $times_used
 * @property float|null     $avg_satisfaction
 * @property bool           $is_active
 * @property int            $created_by
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 */
class ResolutionTemplate extends Model
{
    use HasUuid;

    protected $fillable = [
        'name',
        'description',
        'resolution_type',
        'creator_percentage',
        'brand_percentage',
        'notes_template',
        'dispute_category',
        'times_used',
        'avg_satisfaction',
        'is_active',
        'created_by',
    ];

    protected $casts = [
        'creator_percentage' => 'decimal:2',
        'brand_percentage'   => 'decimal:2',
        'times_used'         => 'integer',
        'avg_satisfaction'   => 'decimal:2',
        'is_active'          => 'boolean',
        'created_at'         => 'datetime',
        'updated_at'         => 'datetime',
    ];

    protected $hidden = [
        'id',
        'created_by',
    ];

    /**
     * Get the user who created this template.
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Scope: Get active templates.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope: Filter by category.
     */
    public function scopeForCategory($query, string $category)
    {
        return $query->where('dispute_category', $category)
            ->orWhereNull('dispute_category');
    }

    /**
     * Scope: Order by popularity.
     */
    public function scopePopular($query)
    {
        return $query->orderBy('times_used', 'desc');
    }

    /**
     * Scope: Order by satisfaction.
     */
    public function scopeBySatisfaction($query)
    {
        return $query->orderByDesc('avg_satisfaction');
    }

    /**
     * Increment usage counter.
     */
    public function incrementUsage(): bool
    {
        return $this->increment('times_used');
    }

    /**
     * Update satisfaction rating.
     *
     * @param float $newRating 1-5 stars
     */
    public function updateSatisfaction(float $newRating): bool
    {
        $currentAvg = $this->avg_satisfaction ?? 0;
        $currentCount = $this->times_used;

        if ($currentCount === 0) {
            $newAvg = $newRating;
        } else {
            $newAvg = (($currentAvg * $currentCount) + $newRating) / ($currentCount + 1);
        }

        return $this->update(['avg_satisfaction' => round($newAvg, 2)]);
    }

    /**
     * Activate template.
     */
    public function activate(): bool
    {
        return $this->update(['is_active' => true]);
    }

    /**
     * Deactivate template.
     */
    public function deactivate(): bool
    {
        return $this->update(['is_active' => false]);
    }
}
