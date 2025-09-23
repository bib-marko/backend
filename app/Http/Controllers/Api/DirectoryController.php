<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Position;
use App\Models\User;
use Illuminate\Http\Request;

class DirectoryController extends Controller
{
    public function users(Request $request) {
        // only for admins
        abort_unless(auth()->user()?->role === 'admin', 403);

        // default 5 per page, allow ?per_page=... in query
        $perPage = $request->input('per_page', 10);

        return User::with('profile')
            ->select('id','name','email','role')
            ->orderBy('id')
            ->paginate($perPage);

        }

    public function positions(Request $request) {
        abort_unless(auth()->user()?->role === 'admin', 403);

        $perPage = $request->input('per_page', 5);

        return Position::orderBy('name')
            ->paginate($perPage);
    }

    // ✅ return ALL users without pagination
    public function allUsers() {
        abort_unless(auth()->user()?->role === 'admin', 403);

        return User::with('profile')
            ->select('id','name','email','role')
            ->orderBy('id')
            ->get();
    }

    // ✅ return ALL positions without pagination
    public function allPositions() {
        abort_unless(auth()->user()?->role === 'admin', 403);

        return Position::orderBy('name')->get();
    }
}
