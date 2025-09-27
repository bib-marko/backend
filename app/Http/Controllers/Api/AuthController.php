<?php

namespace App\Http\Controllers\Api;

use App\Models\User;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class AuthController extends Controller
{
    public function register(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|unique:users',
            'password' => 'required|string|min:6',
            'role' => 'in:admin,user' // only admin can create admin
        ]);

        // Ensure only admin can assign roles
        if ($request->user() && $request->user()->role !== 'admin') {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        // store profile picture
        $profilePath = null;
        if ($request->hasFile('profile_picture')) {
            $profilePath = $request->file('profile_picture')->store('profile', 'public');
        }

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'role' => $request->role ?? 'user',
            'profile_picture' => $profilePath
        ]);


        // store multiple uploads
        if ($request->hasFile('uploads')) {
            foreach ($request->file('uploads') as $file) {
                $path = $file->store('upload', 'public');
                $user->uploads()->create(['path' => $path]);
            }
        }

        return response()->json(['user' => $user]);
    }

public function update(Request $request, $id)
{
    $request->validate([
        'name' => 'required|string|max:255',
        'email' => 'required|string|email|unique:users,email,' . $id,
        'password' => 'nullable|string|min:6',
        'role' => 'in:admin,user',
        'profile_picture' => 'nullable', // allow file OR string OR "undefined"
        'position_id' => 'nullable|exists:positions,id',
    ]);

    $user = User::findOrFail($id);

    // 🟢 Case 1: File uploaded
    if ($request->hasFile('profile_picture')) {
        $newFile = $request->file('profile_picture');
        $path = $newFile->store('uploads/User', 'public');

        // delete old profile upload if exists
        $oldProfile = $user->uploads()->where('type', 'profile')->first();
        if ($oldProfile) {
            if (Storage::disk('public')->exists($oldProfile->path)) {
                Storage::disk('public')->delete($oldProfile->path);
            }
            $oldProfile->update([
                'path' => $path,
                'original_name' => $newFile->getClientOriginalName(),
            ]);
        } else {
            $user->uploads()->create([
                'user_id' => $user->id,
                'type' => 'profile',
                'path' => $path,
                'original_name' => $newFile->getClientOriginalName(),
            ]);
        }

        $user->profile_picture = $path;
    }

    // 🟡 Case 2: Path string (not file)
    elseif ($request->filled('profile_picture') && $request->profile_picture !== "undefined") {
        $user->profile_picture = $request->profile_picture;
    }

    // 🔴 Case 3: profile_picture explicitly set to "undefined"
    elseif ($request->profile_picture === "undefined") {
        // remove from uploads table
        $oldProfiles = $user->uploads()->where('type', 'profile')->get();
        foreach ($oldProfiles as $oldProfile) {
            if (Storage::disk('public')->exists($oldProfile->path)) {
                Storage::disk('public')->delete($oldProfile->path);
            }
            $oldProfile->delete();
        }

        // set DB column to null
        $user->profile_picture = null;
    }

    // Update other fields
    $user->name = $request->name;
    $user->email = $request->email;

    if ($request->filled('password')) {
        $user->password = \Hash::make($request->password);
    }

    if ($request->role) {
        $user->role = $request->role;
    }

    if ($request->has('position_id')) {
        $user->position_id = $request->position_id;
    }

    $user->save();

    return response()->json([
        'user' => $user->load('uploads'),
    ]);
}



    public function deleteUsers(Request $request)
    {
        $request->validate([
            'ids'   => 'required|array|min:1',
            'ids.*' => 'integer|exists:users,id',
        ]);

        $ids = $request->input('ids');

        // Prevent deleting yourself
        if (in_array(auth()->id(), $ids)) {
            return response()->json(['message' => 'You cannot delete yourself'], 403);
        }

        $users = User::whereIn('id', $ids)->get();

        foreach ($users as $user) {
            // Delete uploads and their files
            foreach ($user->uploads as $upload) {
                \Storage::disk('public')->delete($upload->path);
                $upload->delete();
            }

            $user->delete();
        }

        return response()->json([
            'message' => count($ids) > 1
                ? 'Users deleted successfully'
                : 'User deleted successfully',
        ]);
    }


    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required'
        ]);

        $user = User::where('email', $request->email)->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            return response()->json(['message' => 'Invalid credentials'], 401);
        }

        $token = $user->createToken('auth_token')->plainTextToken;

        $user->load(['uploads' => function ($q) {
            $q->where('type', 'profile');
        }]);

        $user->profile_picture = $user->uploads->first()->path ?? null;

        return response()->json([
            'user' => $user,
            'token' => $token
        ]);
    }

    public function logout(Request $request)
    {
        $request->user()->tokens()->delete();
        return response()->json(['message' => 'Logged out']);
    }
}
