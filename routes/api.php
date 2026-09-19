<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\BlogController;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:api');

Route::get('/hello-world', function (Request $request) {
    $name = $request->get('name') ?? 'Titah';

    return response()->json([
        'message' => "Hello World, {$name}"
    ]);
});

// Menampilkan semua data blog
Route::get('/blogs', [BlogController::class, 'index']);

// Menambahkan data blog baru
Route::post('/blogs', [BlogController::class, 'store']);

// Menampilkan data blog berdasarkan ID
Route::get('/blog/{id}', [BlogController::class, 'show']);

// Mengupdate data blog berdasarkan ID
Route::put('/blog/{id}', [BlogController::class, 'update']);

// Menghapus data blog berdasarkan ID
Route::delete('/blog/{id}', [BlogController::class, 'destroy']);