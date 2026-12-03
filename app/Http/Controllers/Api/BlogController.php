<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Blog;
use Illuminate\Http\Request;

class BlogController extends Controller
{
    // BREAD
    // B = BROWSE
    // R = READ
    // E = EDIT
    // A = ADD
    // D = DELETE

    public function browse(Request $request)
    {
        $blogs = Blog::with('user:id,name')
            ->get()
            ->transform(function($query) {
                return [
                    'id' => $query->id,
                    'title' => $query->title,
                    'content' => $query->content,
                    'date' => $query->created_at?->diffForHumans(),
                    'user' => [
                        'id' => $query->user?->id,
                        'name' => $query->user?->name,
                    ],
                ];
            });

        return response()->json([
            'data' => $blogs
        ]);
    }

    public function read($id, Request $request)
    {
        $blog = Blog::findOrFail($id);

        return response()->json([
            'message' => "Detail blog berhasil ditampilkan",
            'data' => $blog
        ]);
    }

    public function edit($id, Request $request)
    {
        $blog = Blog::findOrFail($id);

        $blog->update([
            'title' => request()->get('title'),
            'content' => request()->get('content'),
        ]);

        return response()->json([
            'message' => "Blog berhasil diubah",
        ]);
    }

    public function add(Request $request)
    {
        $blog = Blog::create([
            'title' => request()->get('title'),
            'content' => request()->get('content'),
        ]);

        return response()->json([
            'message' => "Blog berhasil ditambahkan",
            'data' => $blog
        ]);
    }

    public function delete($id, Request $request)
    {
        $blog = Blog::findOrFail($id);

        $blog->delete();

        return response()->json([
            'message' => "Blog berhasil dihapus",
        ]);
    }
}