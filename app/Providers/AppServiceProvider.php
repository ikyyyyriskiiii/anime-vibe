<?php

namespace App\Providers;

use App\Models\Anime;
use App\Models\Ulasan;
use App\Models\User;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Blade;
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

        // Tambahkan ?v=<filemtime> agar browser tidak memakai CSS/JS lama setelah deploy.
        Blade::directive('assetVersi', function (string $expression): string {
            return "<?php echo e(asset({$expression}).(is_file(public_path({$expression})) ? '?v='.filemtime(public_path({$expression})) : '')); ?>";
        });

        Gate::define('kelola-anime', function (User $user, Anime $anime) {
            return $user->isAdmin();
        });

        Gate::define('kelola-ulasan', function (User $user, Ulasan $ulasan) {
            return $user->isAdmin() || $user->id === $ulasan->user_id;
        });
    }
}
