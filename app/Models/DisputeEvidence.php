<?php

namespace App\Models;

use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int                 $id
 * @property string              $uuid
 * @property int                 $collaboration_id
 * @property int                 $submitted_by
 * @property string              $submitted_by_party
 * @property string              $evidence_type
 * @property string|null         $file_path
 * @property string|null         $file_name
 * @property string|null         $file_mime_type
 * @property int|null            $file_size
 * @property string|null         $description
 * @property string|null         $notes
 * @property array|null          $metadata
 * @property bool                $is_verified_by_admin
 * @property \Carbon\Carbon|null $verified_at
 * @property \Carbon\Carbon      $created_at
 * @property \Carbon\Carbon      $updated_at
 * @property \Carbon\Carbon|null $deleted_at
 */
class DisputeEvidence extends Model
{
    use HasUuid;
    use SoftDeletes;

    protected $table = 'dispute_evidence';

    protected $fillable = [
        'collaboration_id',
        'submitted_by',
        'submitted_by_party',
        'evidence_type',
        'file_path',
        'file_name',
        'file_mime_type',
        'file_size',
        'description',
        'notes',
        'metadata',
        'is_verified_by_admin',
        'verified_at',
    ];

    protected $casts = [
        'metadata'             => 'array',
        'file_size'            => 'integer',
        'is_verified_by_admin' => 'boolean',
        'verified_at'          => 'datetime',
        'created_at'           => 'datetime',
        'updated_at'           => 'datetime',
        'deleted_at'           => 'datetime',
    ];

    protected $hidden = [
        'id',
        'collaboration_id',
        'submitted_by',
    ];

    /**
     * Get the collaboration for this evidence.
     */
    public function collaboration(): BelongsTo
    {
        return $this->belongsTo(Collaboration::class);
    }

    /**
     * Get the user who submitted this evidence.
     */
    public function submittedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    /**
     * Scope: Filter verified evidence.
     */
    public function scopeVerified($query)
    {
        return $query->where('is_verified_by_admin', true);
    }

    /**
     * Scope: Filter by evidence type.
     */
    public function scopeOfType($query, string $type)
    {
        return $query->where('evidence_type', $type);
    }

    /**
     * Scope: Filter by party.
     */
    public function scopeByParty($query, string $party)
    {
        return $query->where('submitted_by_party', $party);
    }

    /**
     * Get human-readable file size.
     */
    public function getFileSizeHumanAttribute(): string
    {
        if (!$this->file_size) {
            return 'N/A';
        }

        $bytes = $this->file_size;
        $units = ['B', 'KB', 'MB', 'GB'];
        $i = 0;

        while ($bytes >= 1024 && $i < count($units) - 1) {
            $bytes /= 1024;
            $i++;
        }

        return round($bytes, 2) . ' ' . $units[$i];
    }

    /**
     * Mark as verified by admin.
     */
    public function verify(): bool
    {
        return $this->update([
            'is_verified_by_admin' => true,
            'verified_at'          => now(),
        ]);
    }
}
