<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Position;
use App\Models\User;
use Illuminate\Http\Request;

class DirectoryController extends Controller
{

    public function users(Request $request) {
        abort_unless(auth()->user()?->role === 'admin', 403);

        $perPage = $request->input('per_page', 10);

        return User::with(['profile','position'])
            ->select('id','name','email','role','position_id')
            ->orderBy('id')
            ->paginate($perPage)
            ->through(function ($user) {
                return [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $user->role,
                    'position' => $user->position
                        ? [
                            'id' => $user->position->id,
                            'label' => $user->position->label,
                        ]
                        : null,
                    'profile' => $user->profile,
                ];
            });
    }

    public function positions(Request $request) {
        abort_unless(auth()->user()?->role === 'admin', 403);

        $perPage = $request->input('per_page', 5);

        return Position::orderBy('label')
            ->paginate($perPage);
    }

    // ✅ return ALL users without pagination
    public function allUsers() {
        abort_unless(auth()->user()?->role === 'admin', 403);

        return User::with(['profile','position'])
            ->select('id','name','email','role','position_id')
            ->orderBy('id')
            ->get()
            ->map(function ($user) {
                return [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $user->role,
                    'position' => $user->position
                        ? [
                            'id' => $user->position->id,
                            'label' => $user->position->label,
                        ]
                        : null,
                    'profile' => $user->profile,
                ];
            });
    }

    // ✅ return ALL positions without pagination
    public function allPositions() {
        abort_unless(auth()->user()?->role === 'admin', 403);

        return Position::orderBy('label')->get();
    }
}
