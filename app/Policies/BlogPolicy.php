<?php

namespace App\Policies;

use App\Models\Blog;
use App\Models\User;

class BlogPolicy
{
    /**
     * Determine whether the user may update the blog.
     */
    public function update(User $user, Blog $blog): bool
    {
        if ($user->role === 'admin' && $user->tokenCan('blogs:update')) {
            return true;
        }

        return $user->tokenCan('blogs:update:own')
            && $blog->user_id !== null
            && (int) $blog->user_id === (int) $user->getAuthIdentifier();
    }

    /**
     * Determine whether the user may delete the blog.
     */
    public function delete(User $user, Blog $blog): bool
    {
        if ($user->role === 'admin' && $user->tokenCan('blogs:delete')) {
            return true;
        }

        return $user->tokenCan('blogs:delete:own')
            && $blog->user_id !== null
            && (int) $blog->user_id === (int) $user->getAuthIdentifier();
    }
}
