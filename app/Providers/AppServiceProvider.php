<?php

namespace App\Providers;

use App\Models\Anime;
use App\Models\Rak;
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

        Gate::define('kelola-rak', function (User $user, Rak $rak) {
            return $user->isAdmin() || $user->id === $rak->user_id;
        });

        Gate::define('kelola-anime', function (User $user, Anime $anime) {
            return $user->isAdmin() || $user->id === $anime->user_id;
        });

        Gate::define('kelola-progres', function (User $user, Anime $anime) {
            return $user->isAdmin() || $anime->user_id === null || $user->id === $anime->user_id;
        });

        Gate::define('kelola-ulasan', function (User $user, \App\Models\Ulasan $ulasan) {
            return $user->isAdmin() || $user->id === $ulasan->user_id;
        });
    }
}
