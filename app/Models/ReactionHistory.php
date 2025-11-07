<?php

namespace App\Models;

use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int            $id
 * @property string         $uuid
 * @property int            $reaction_id
 * @property string         $action
 * @property int            $actor_id
 * @property string|null    $ip_address
 * @property string|null    $user_agent
 * @property \Carbon\Carbon $created_at
 */
class ReactionHistory extends Model
{
    use HasUuid;

    public $timestamps = false; // Only created_at

    protected $fillable = [
        'reaction_id',
        'action',
        'actor_id',
        'ip_address',
        'user_agent',
    ];

    protected $casts = [
        'created_at' => 'datetime',
    ];

    protected $hidden = [
        'id',
        'reaction_id',
        'actor_id',
    ];

    /**
     * Get the reaction this history entry belongs to.
     */
    public function reaction(): BelongsTo
    {
        return $this->belongsTo(MessageReaction::class, 'reaction_id');
    }

    /**
     * Get the user who performed the action.
     */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
