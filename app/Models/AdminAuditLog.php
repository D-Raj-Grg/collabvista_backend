<?php

namespace App\Models;

use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int            $id
 * @property string         $uuid
 * @property int            $admin_id
 * @property string         $action
 * @property string|null    $target_type
 * @property string|null    $target_id
 * @property array|null     $metadata
 * @property string|null    $ip_address
 * @property string|null    $user_agent
 * @property \Carbon\Carbon $created_at
 */
class AdminAuditLog extends Model
{
    use HasFactory;
    use HasUuid;

    public $timestamps = false;

    protected $fillable = [
        'admin_id',
        'action',
        'target_type',
        'target_id',
        'metadata',
        'ip_address',
        'user_agent',
    ];

    protected $hidden = [
        'id',
        'admin_id',
    ];

    protected $casts = [
        'metadata'   => 'array',
        'created_at' => 'datetime',
    ];

    /**
     * Get the admin who performed the action.
     */
    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_id');
    }

    /**
     * Scope by admin.
     */
    public function scopeByAdmin($query, int $adminId)
    {
        return $query->where('admin_id', $adminId);
    }

    /**
     * Scope by action.
     */
    public function scopeByAction($query, string $action)
    {
        return $query->where('action', $action);
    }

    /**
     * Scope by target type.
     */
    public function scopeByTargetType($query, string $targetType)
    {
        return $query->where('target_type', $targetType);
    }

    /**
     * Scope by date range.
     */
    public function scopeDateRange($query, $startDate, $endDate)
    {
        return $query->whereBetween('created_at', [$startDate, $endDate]);
    }

    /**
     * Create audit log entry.
     *
     * @param int         $adminId    Admin user ID
     * @param string      $action     Action performed
     * @param string|null $targetType Target model type
     * @param string|null $targetId   Target UUID
     * @param array|null  $metadata   Additional metadata
     * @param string|null $ipAddress  IP address
     * @param string|null $userAgent  User agent
     */
    public static function log(
        int $adminId,
        string $action,
        ?string $targetType = null,
        ?string $targetId = null,
        ?array $metadata = null,
        ?string $ipAddress = null,
        ?string $userAgent = null
    ): self {
        return self::create([
            'admin_id'    => $adminId,
            'action'      => $action,
            'target_type' => $targetType,
            'target_id'   => $targetId,
            'metadata'    => $metadata,
            'ip_address'  => $ipAddress,
            'user_agent'  => $userAgent,
        ]);
    }
}
