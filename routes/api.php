<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:api');

Route::get('/hello-world', function (Request $request) {
    $name = $request->get('name') ?? 'Titah';

    return response()->json([
        'message' => "Hello World, {$name}"
    ]);
});

// blogs : untuk menampilkan semua data blogs (GET)
// blogs : untuk menambah data blog baru (POST)
// blog/{id} : untuk menampilkan data blog berdasarkan id (GET)
// blog/{id} : untuk mengupdate data blog berdasarkan id (PUT)
// blog/{id} : untuk menghapus data blog berdasarkan id (DELETE)