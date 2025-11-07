<?php

namespace App\Models;

use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int            $id
 * @property string         $uuid
 * @property int            $message_id
 * @property string         $content_snapshot
 * @property int            $version
 * @property int            $edited_by
 * @property string|null    $ip_address
 * @property string|null    $user_agent
 * @property string|null    $edit_reason
 * @property \Carbon\Carbon $created_at
 */
class MessageHistory extends Model
{
    use HasUuid;

    public $timestamps = false; // Only created_at, no updated_at

    protected $fillable = [
        'message_id',
        'content_snapshot',
        'version',
        'edited_by',
        'ip_address',
        'user_agent',
        'edit_reason',
    ];

    protected $casts = [
        'version'    => 'integer',
        'created_at' => 'datetime',
    ];

    protected $hidden = [
        'id',
        'message_id',
        'edited_by',
    ];

    /**
     * Get the message this history entry belongs to.
     */
    public function message(): BelongsTo
    {
        return $this->belongsTo(Message::class);
    }

    /**
     * Get the user who edited the message.
     */
    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'edited_by');
    }
}
