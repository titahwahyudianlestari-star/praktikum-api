<?php

use Illuminate\Support\Facades\Route;
use App\Models\Blog;
use App\Http\Controllers\Api\AuthController;

Route::post('login', [AuthController::class, 'login']);
Route::post('register', [AuthController::class, 'register']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('logout', [AuthController::class, 'logout']);
    Route::get('profile', [AuthController::class, 'profile']);

    Route::get('/blogs', function() {
        return response()->json([
            'data' => Blog::get()
        ]);
    });

    Route::get('/blog/{id}', function($id) {
        $blog = Blog::findOrFail($id);

        return response()->json([
            'message' => "Detail blog berhasil ditampilkan",
            'data' => $blog
        ]);
    });

    Route::put('/blog/{id}', function($id) {
        $blog = Blog::findOrFail($id);

        $blog->update([
            'title' => request()->get('title'),
            'content' => request()->get('content'),
        ]);

        return response()->json([
            'message' => "Blog berhasil diubah"
        ]);
    });

    Route::post('/blogs', function() {
        $blog = Blog::create([
            'title' => request()->get('title'),
            'content' => request()->get('content'),
        ]);

        return response()->json([
            'message' => "Blog berhasil ditambahkan",
            'data' => $blog
        ]);
    });

    Route::delete('/blog/{id}', function($id) {
        $blog = Blog::findOrFail($id);
        $blog->delete();

        return response()->json([
            'message' => "Blog berhasil dihapus"
        ]);
    });
});