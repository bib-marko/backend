<?php

namespace App\Http\Controllers;

use App\Models\Upload;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class UploadController extends Controller
{
    /**
     * Display a listing of the uploads for the logged-in user.
     */
    public function index()
    {
        $uploads = Upload::where('user_id', Auth::id())->get();
        return response()->json($uploads);
    }

    /**
     * Store a newly created upload (POST /uploads).
     */
    public function store(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:jpg,jpeg,png,webp|max:5120',
            'model' => 'required|string',
            'model_id' => 'required|integer',
        ]);

        // Store file inside storage/app/public/uploads/{model}
        $path = $request->file('file')->store("uploads/{$request->model}", 'public');

        // Save in uploads table
        $upload = Upload::create([
            'user_id' => $request->model_id,
            'path'    => $path,
            'type' => $request->type,
        ]);

        return response()->json([
            'id' => $upload->id,
            'path' => $upload->path,
            'url'  => asset("storage/{$upload->path}"),
            'type'  => $upload->type,
        ]);


    }

    /**
     * Display the specified upload.
     */
    public function show(Upload $upload)
    {
        return response()->json($upload);
    }

    /**
     * Remove the specified upload (DELETE /uploads/{id}).
     */
    public function destroy(Upload $upload)
    {
        if ($upload->user_id !== Auth::id()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $upload->delete();

        return response()->json(['message' => 'Upload deleted'], 200);
    }
}
