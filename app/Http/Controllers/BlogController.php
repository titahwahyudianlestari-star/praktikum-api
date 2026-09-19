<?php

namespace App\Http\Controllers;

use App\Models\Blog;
use Illuminate\Http\Request;

class BlogController extends Controller
{
    // Menampilkan semua data blog
    public function index()
    {
        $blogs = Blog::all();

        return response()->json($blogs);
    }

    // Menambahkan data blog baru
    public function store(Request $request)
    {
        $blog = Blog::create([
            'title' => $request->title,
            'content' => $request->content,
        ]);

        return response()->json($blog, 201);
    }

    // Menampilkan data blog berdasarkan ID
    public function show($id)
    {
        $blog = Blog::find($id);

        if (!$blog) {
            return response()->json([
                'message' => 'Blog tidak ditemukan'
            ], 404);
        }

        return response()->json($blog);
    }

    // Mengupdate data blog berdasarkan ID
    public function update(Request $request, $id)
    {
        $blog = Blog::find($id);

        if (!$blog) {
            return response()->json([
                'message' => 'Blog tidak ditemukan'
            ], 404);
        }

        $blog->update([
            'title' => $request->title,
            'content' => $request->content,
        ]);

        return response()->json($blog);
    }

    // Menghapus data blog berdasarkan ID
    public function destroy($id)
    {
        $blog = Blog::find($id);

        if (!$blog) {
            return response()->json([
                'message' => 'Blog tidak ditemukan'
            ], 404);
        }

        $blog->delete();

        return response()->json([
            'message' => 'Blog berhasil dihapus'
        ]);
    }
}