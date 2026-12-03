<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Blog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class BlogController extends Controller
{
    /**
     * Display all blogs.
     */
    public function index(): JsonResponse
    {
        $blogs = Blog::query()
            ->with('user:id,name')
            ->latest()
            ->get();

        return response()->json([
            'data' => $blogs,
        ]);
    }

    /**
     * Display a single blog.
     */
    public function show(Blog $blog): JsonResponse
    {
        $blog->load('user:id,name');

        return response()->json([
            'message' => 'Detail blog berhasil ditampilkan.',
            'data' => $blog,
        ]);
    }

    /**
     * Store a blog owned by the authenticated user.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'content' => ['nullable', 'string', 'max:10000'],
        ]);

        $blog = $request->user()
            ->blogs()
            ->create($validated);

        $blog->load('user:id,name');

        return response()->json([
            'message' => 'Blog berhasil ditambahkan.',
            'data' => $blog,
        ], 201);
    }

    /**
     * Update a blog after checking its owner or administrator permission.
     */
    public function update(Request $request, Blog $blog): JsonResponse
    {
        Gate::authorize('update', $blog);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'content' => ['nullable', 'string', 'max:10000'],
        ]);

        $blog->update($validated);
        $blog->load('user:id,name');

        return response()->json([
            'message' => 'Blog berhasil diubah.',
            'data' => $blog,
        ]);
    }

    /**
     * Delete a blog after checking its owner or administrator permission.
     */
    public function destroy(Blog $blog): JsonResponse
    {
        Gate::authorize('delete', $blog);

        $blog->delete();

        return response()->json([
            'message' => 'Blog berhasil dihapus.',
        ]);
    }
}
