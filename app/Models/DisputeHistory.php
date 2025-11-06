<?php

namespace App\Models;

use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int            $id
 * @property string         $uuid
 * @property int            $collaboration_id
 * @property string         $event_type
 * @property int            $actor_id
 * @property string         $actor_type
 * @property array|null     $event_data
 * @property string|null    $description
 * @property string|null    $ip_address
 * @property string|null    $user_agent
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 */
class DisputeHistory extends Model
{
    use HasUuid;

    protected $table = 'dispute_history';

    protected $fillable = [
        'collaboration_id',
        'event_type',
        'actor_id',
        'actor_type',
        'event_data',
        'description',
        'ip_address',
        'user_agent',
    ];

    protected $casts = [
        'event_data' => 'array',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    protected $hidden = [
        'id',
        'collaboration_id',
        'actor_id',
    ];

    /**
     * Get the collaboration for this history entry.
     */
    public function collaboration(): BelongsTo
    {
        return $this->belongsTo(Collaboration::class);
    }

    /**
     * Get the user who performed this action.
     */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    /**
     * Scope: Get timeline for a collaboration.
     */
    public function scopeTimeline($query, int $collaborationId)
    {
        return $query->where('collaboration_id', $collaborationId)
            ->orderBy('created_at', 'asc')
            ->with('actor:id,name,email,user_type');
    }

    /**
     * Scope: Filter by event type.
     */
    public function scopeOfType($query, string $eventType)
    {
        return $query->where('event_type', $eventType);
    }

    /**
     * Scope: Filter by actor.
     */
    public function scopeByActor($query, int $actorId)
    {
        return $query->where('actor_id', $actorId);
    }
}
