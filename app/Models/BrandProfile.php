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
 * @property int                 $organization_id
 * @property string|null         $industry
 * @property string|null         $company_size
 * @property string|null         $description
 * @property string|null         $target_audience
 * @property array|null          $goals
 * @property string|null         $typical_budget_range
 * @property array|null          $preferred_creator_categories
 * @property bool                $verified
 * @property float               $rating_avg
 * @property int                 $total_collaborations
 * @property int                 $total_reviews
 * @property \Carbon\Carbon|null $created_at
 * @property \Carbon\Carbon|null $updated_at
 * @property \Carbon\Carbon|null $deleted_at
 */
class BrandProfile extends Model
{
    use HasFactory;
    use HasUuid;
    use SoftDeletes;

    protected $fillable = [
        'organization_id',
        'industry',
        'company_size',
        'description',
        'target_audience',
        'goals',
        'typical_budget_range',
        'preferred_creator_categories',
        'verified',
        'rating_avg',
        'total_collaborations',
        'total_reviews',
    ];

    protected $casts = [
        'goals'                        => 'array',
        'preferred_creator_categories' => 'array',
        'verified'                     => 'boolean',
        'rating_avg'                   => 'decimal:2',
        'total_collaborations'         => 'integer',
        'total_reviews'                => 'integer',
    ];

    protected $hidden = [
        'id',
        'organization_id',
    ];

    /**
     * Get the organization that owns the brand profile.
     */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    /**
     * Scope to filter verified brands.
     */
    public function scopeVerified($query)
    {
        return $query->where('verified', true);
    }

    /**
     * Scope to filter by industry.
     */
    public function scopeInIndustry($query, string $industry)
    {
        return $query->where('industry', $industry);
    }

    /**
     * Scope to filter by minimum rating.
     */
    public function scopeMinRating($query, float $rating)
    {
        return $query->where('rating_avg', '>=', $rating);
    }
}
