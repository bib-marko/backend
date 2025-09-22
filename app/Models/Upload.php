<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Upload extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'path',
        'type',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function getUrlAttribute()
    {
        return asset("storage/{$this->path}");
    }

    public function uploads()
    {
        return $this->hasMany(\App\Models\Upload::class);
    }

    public function profile()
    {
        // latest upload as profile
        return $this->hasOne(\App\Models\Upload::class)->where('type', 'profile');
    }
}
