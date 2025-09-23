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
            'profile_picture' => 'nullable|file|mimes:jpg,jpeg,png,webp|max:5120',
        ]);

        $user = User::findOrFail($id);

        // Handle profile picture update
        if ($request->hasFile('profile_picture')) {
            $newFile = $request->file('profile_picture');

            // find existing profile upload
            $oldProfile = $user->uploads()->where('type', 'profile')->first();

            if ($oldProfile) {
                    Log::info(['TRUE']);

                    // delete old file from public storage if it exists
                    if (Storage::disk('public')->exists($oldProfile->path)) {
                        Storage::disk('public')->delete($oldProfile->path);
                    }

                    // update same row
                    $oldProfile->update([
                        'path' => $newFile->store('uploads/User', 'public'),
                        'original_name' => $newFile->getClientOriginalName(),
                    ]);
                } else {
                    $user->uploads()->create([
                        'user_id' => $user->id,
                        'type' => 'profile',
                        'path' => $newFile->store('uploads/User', 'public'),
                        'original_name' => $newFile->getClientOriginalName(),
                    ]);
                }
        }

        // Update user info
        $user->name = $request->name;
        $user->email = $request->email;

        if ($request->filled('password')) {
            $user->password = \Hash::make($request->password);
        }

        if ($request->role) {
            $user->role = $request->role;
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
