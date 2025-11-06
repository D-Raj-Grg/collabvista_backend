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
 * @property int                 $creator_id
 * @property int                 $workspace_id
 * @property string              $title
 * @property string              $description
 * @property string|null         $category
 * @property string|null         $platform
 * @property array|null          $deliverables
 * @property float               $price
 * @property int                 $delivery_time
 * @property bool                $is_active
 * @property \Carbon\Carbon|null $created_at
 * @property \Carbon\Carbon|null $updated_at
 * @property \Carbon\Carbon|null $deleted_at
 */
class Service extends Model
{
    use HasFactory;
    use HasUuid;
    use SoftDeletes;

    protected $fillable = [
        'creator_id',
        'workspace_id',
        'title',
        'description',
        'category',
        'platform',
        'deliverables',
        'price',
        'delivery_time',
        'is_active',
    ];

    protected $casts = [
        'deliverables'  => 'array',
        'price'         => 'decimal:2',
        'delivery_time' => 'integer',
        'is_active'     => 'boolean',
    ];

    protected $hidden = [
        'id',
        'creator_id',
        'workspace_id',
    ];

    /**
     * Get the creator that owns the service.
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creator_id');
    }

    /**
     * Get the workspace that owns the service.
     */
    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    /**
     * Scope to filter active services.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope to filter by platform.
     */
    public function scopeForPlatform($query, string $platform)
    {
        return $query->where('platform', $platform);
    }

    /**
     * Scope to filter by category.
     */
    public function scopeInCategory($query, string $category)
    {
        return $query->where('category', $category);
    }

    /**
     * Scope to filter by price range.
     */
    public function scopePriceBetween($query, float $min, float $max)
    {
        return $query->whereBetween('price', [$min, $max]);
    }
}
