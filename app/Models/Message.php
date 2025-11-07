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
 * @property int                 $collaboration_id
 * @property int|null            $sender_id
 * @property int|null            $receiver_id
 * @property bool                $is_system
 * @property string              $message
 * @property array|null          $attachments
 * @property \Carbon\Carbon|null $read_at
 * @property \Carbon\Carbon|null $edited_at
 * @property int                 $edit_count
 * @property bool                $is_evidence_locked
 * @property \Carbon\Carbon|null $created_at
 * @property \Carbon\Carbon|null $updated_at
 * @property \Carbon\Carbon|null $deleted_at
 */
class Message extends Model
{
    use HasFactory;
    use HasUuid;
    use SoftDeletes;

    protected $fillable = [
        'collaboration_id',
        'sender_id',
        'receiver_id',
        'is_system',
        'message',
        'attachments',
        'read_at',
        'edited_at',
        'edit_count',
        'is_evidence_locked',
    ];

    protected $casts = [
        'is_system'          => 'boolean',
        'is_evidence_locked' => 'boolean',
        'attachments'        => 'array',
        'read_at'            => 'datetime',
        'edited_at'          => 'datetime',
        'edit_count'         => 'integer',
    ];

    protected $hidden = [
        'id',
        'collaboration_id',
        'sender_id',
        'receiver_id',
    ];

    /**
     * Get the collaboration for the message.
     */
    public function collaboration(): BelongsTo
    {
        return $this->belongsTo(Collaboration::class);
    }

    /**
     * Get the sender of the message.
     */
    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    /**
     * Get the receiver of the message.
     */
    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'receiver_id');
    }

    /**
     * Scope to filter unread messages.
     */
    public function scopeUnread($query)
    {
        return $query->whereNull('read_at');
    }

    /**
     * Scope to filter read messages.
     */
    public function scopeRead($query)
    {
        return $query->whereNotNull('read_at');
    }

    /**
     * Scope to filter system messages.
     */
    public function scopeSystemMessages($query)
    {
        return $query->where('is_system', true);
    }

    /**
     * Scope to filter user messages (non-system).
     */
    public function scopeUserMessages($query)
    {
        return $query->where('is_system', false);
    }

    /**
     * Mark message as read.
     */
    public function markAsRead(): void
    {
        if (is_null($this->read_at)) {
            $this->update(['read_at' => now()]);
        }
    }

    /**
     * Check if message is read.
     */
    public function isRead(): bool
    {
        return !is_null($this->read_at);
    }

    /**
     * Check if message is a system message.
     */
    public function isSystemMessage(): bool
    {
        return $this->is_system === true;
    }

    /**
     * Get the edit history for this message.
     */
    public function history(): HasMany
    {
        return $this->hasMany(MessageHistory::class)->orderBy('version');
    }

    /**
     * Get the reactions for this message.
     */
    public function reactions(): HasMany
    {
        return $this->hasMany(MessageReaction::class);
    }

    /**
     * Check if message can be edited.
     */
    public function canBeEdited(): bool
    {
        // Cannot edit system messages
        if ($this->is_system) {
            return false;
        }

        // Cannot edit if evidence-locked
        if ($this->is_evidence_locked) {
            return false;
        }

        // Cannot edit if collaboration is disputed
        if ($this->collaboration && $this->collaboration->status === 'DISPUTED') {
            return false;
        }

        // Must be within 60 seconds
        $editWindowSeconds = 60;
        $timeSinceCreation = now()->diffInSeconds($this->created_at);

        return $timeSinceCreation <= $editWindowSeconds;
    }

    /**
     * Check if message has been edited.
     */
    public function isEdited(): bool
    {
        return $this->edit_count > 0;
    }
}
