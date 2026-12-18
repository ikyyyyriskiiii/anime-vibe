<?php

namespace App\Providers;

use App\Models\Anime;
use App\Models\Ulasan;
use App\Models\User;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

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
        Paginator::defaultView('pagination.simple');
        Paginator::defaultSimpleView('pagination.simple');

        Gate::define('kelola-anime', function (User $user, Anime $anime) {
            return $user->isAdmin();
        });

        Gate::define('kelola-ulasan', function (User $user, Ulasan $ulasan) {
            return $user->isAdmin() || $user->id === $ulasan->user_id;
        });
    }
}
