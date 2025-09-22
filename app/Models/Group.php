<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Group extends Model
{
    use HasFactory;

    protected $fillable = ['name','description'];

    public function index() {
        $groups = Group::with(['users'])->get();

        return $groups->map(function ($group) {
            $group->members = $group->users->map(function ($user) {
                return [
                    'id' => $user->id,
                    'name' => $user->name,
                    'role' => $user->role,
                    'position' => optional(\App\Models\Position::find($user->pivot->position_id))->name,
                ];
            });
            unset($group->users);
            return $group;
        });
    }

    public function users() {
        return $this->belongsToMany(User::class)
            ->withPivot('position_id')
            ->withTimestamps();
    }
}
