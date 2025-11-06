<?php

namespace App\Models;

use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int            $id
 * @property string         $uuid
 * @property int            $user_id
 * @property int            $issued_by
 * @property string         $reason
 * @property string         $severity
 * @property \Carbon\Carbon $created_at
 */
class UserWarning extends Model
{
    use HasFactory;
    use HasUuid;

    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'issued_by',
        'reason',
        'severity',
    ];

    protected $hidden = [
        'id',
        'user_id',
        'issued_by',
    ];

    protected $casts = [
        'created_at' => 'datetime',
    ];

    /**
     * Get the user who received the warning.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Get the admin who issued the warning.
     */
    public function issuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }

    /**
     * Scope for high severity warnings.
     */
    public function scopeHighSeverity($query)
    {
        return $query->where('severity', 'HIGH');
    }

    /**
     * Scope for medium severity warnings.
     */
    public function scopeMediumSeverity($query)
    {
        return $query->where('severity', 'MEDIUM');
    }

    /**
     * Scope for low severity warnings.
     */
    public function scopeLowSeverity($query)
    {
        return $query->where('severity', 'LOW');
    }

    /**
     * Check if warning is high severity.
     */
    public function isHighSeverity(): bool
    {
        return $this->severity === 'HIGH';
    }

    /**
     * Check if warning is medium severity.
     */
    public function isMediumSeverity(): bool
    {
        return $this->severity === 'MEDIUM';
    }

    /**
     * Check if warning is low severity.
     */
    public function isLowSeverity(): bool
    {
        return $this->severity === 'LOW';
    }
}
