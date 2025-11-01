<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UsernameHistory extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $table = 'username_history';

    protected $fillable = [
        'user_id',
        'old_username',
        'new_username',
        'changed_by',
        'ip_address',
        'changed_at',
    ];

    protected $casts = [
        'changed_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
