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
 * @property int                 $organization_id
 * @property string|null         $bio
 * @property string|null         $tagline
 * @property string|null         $location
 * @property array|null          $languages
 * @property array|null          $categories
 * @property array|null          $platforms
 * @property array|null          $content_samples
 * @property float|null          $hourly_rate
 * @property float|null          $project_rate
 * @property string              $availability_status
 * @property float               $rating_avg
 * @property int                 $total_collaborations
 * @property int                 $total_reviews
 * @property \Carbon\Carbon|null $created_at
 * @property \Carbon\Carbon|null $updated_at
 * @property \Carbon\Carbon|null $deleted_at
 */
class CreatorProfile extends Model
{
    use HasFactory;
    use HasUuid;
    use SoftDeletes;

    protected $fillable = [
        'user_id',
        'organization_id',
        'bio',
        'tagline',
        'location',
        'languages',
        'categories',
        'platforms',
        'content_samples',
        'hourly_rate',
        'project_rate',
        'availability_status',
        'rating_avg',
        'total_collaborations',
        'total_reviews',
    ];

    protected $casts = [
        'languages'            => 'array',
        'categories'           => 'array',
        'platforms'            => 'array',
        'content_samples'      => 'array',
        'hourly_rate'          => 'decimal:2',
        'project_rate'         => 'decimal:2',
        'rating_avg'           => 'decimal:2',
        'total_collaborations' => 'integer',
        'total_reviews'        => 'integer',
    ];

    protected $hidden = [
        'id',
        'user_id',
        'organization_id',
    ];

    /**
     * Get the user that owns the creator profile.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the organization that owns the creator profile.
     */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    /**
     * Scope to filter available creators.
     */
    public function scopeAvailable($query)
    {
        return $query->where('availability_status', 'AVAILABLE');
    }

    /**
     * Scope to filter by category.
     */
    public function scopeWithCategory($query, string $category)
    {
        return $query->whereJsonContains('categories', $category);
    }

    /**
     * Scope to filter by platform.
     */
    public function scopeWithPlatform($query, string $platform)
    {
        return $query->whereJsonContains('platforms', ['platform' => $platform]);
    }

    /**
     * Scope to filter by location.
     */
    public function scopeInLocation($query, string $location)
    {
        return $query->where('location', 'LIKE', "%{$location}%");
    }

    /**
     * Scope to filter by minimum rating.
     */
    public function scopeMinRating($query, float $rating)
    {
        return $query->where('rating_avg', '>=', $rating);
    }
}
