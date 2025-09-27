<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use App\Models\Upload;
use App\Models\Group;
use App\Models\Position;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'position_id',
        'role',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
    ];

    public function uploads()
    {
        return $this->hasMany(Upload::class);
    }

    public function profile()
    {
        return $this->hasOne(Upload::class)->latestOfMany();
    }

    public function groups()
    {
        return $this->belongsToMany(Group::class)
            ->withPivot('position_id')
            ->withTimestamps();
    }

    // ✅ Add this
    public function position()
    {
        return $this->belongsTo(Position::class);
    }
}
