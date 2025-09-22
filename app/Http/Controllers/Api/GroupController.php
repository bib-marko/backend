<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Group;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class GroupController extends Controller
{
    public function index() {
        abort_unless(auth()->user()?->role === 'admin', 403);
        // include users with pivot position_id
        return Group::with(['users' => function($q){ $q->select('users.id','name','email','role'); }])->get();
    }

    public function store(Request $request) {
        abort_unless($request->user()?->role === 'admin', 403);

        $data = $request->validate([
            'name' => ['required','string','max:255'],
            'description' => ['nullable','string'],
            'members' => ['array'],
            'members.*.id' => ['required','exists:users,id'],
            'members.*.position_id' => ['nullable','exists:positions,id'],
        ]);

        $group = Group::create([
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
        ]);

        // attach members with optional position_id
        $sync = [];
        foreach ($data['members'] ?? [] as $m) {
            $sync[$m['id']] = ['position_id' => $m['position_id'] ?? null];
        }
        if (!empty($sync)) {
            $group->users()->sync($sync);
        }

        return $group->load(['users' => function($q){ $q->select('users.id','name','email','role'); }]);
    }
}
