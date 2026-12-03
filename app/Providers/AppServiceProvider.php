<?php

namespace App\Providers;

use App\Models\Blog;
use App\Policies\BlogPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Laravel\Passport\Passport;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Passport::tokensCan([
            'blogs:read' => 'Melihat daftar dan detail blog.',
            'blogs:create' => 'Membuat blog baru.',
            'blogs:update:own' => 'Mengubah blog milik sendiri.',
            'blogs:delete:own' => 'Menghapus blog milik sendiri.',
            'blogs:update' => 'Mengubah seluruh blog sebagai admin.',
            'blogs:delete' => 'Menghapus seluruh blog sebagai admin.',
        ]);

        Passport::personalAccessTokensExpireIn(now()->addDays(7));

        Gate::policy(Blog::class, BlogPolicy::class);
    }
}
