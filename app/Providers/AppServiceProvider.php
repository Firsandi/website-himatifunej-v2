<?php

namespace App\Providers;

use App\Models\Post;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Gate::before(fn (User $user): ?bool => $user->is_active ? null : false);

        Gate::define('manage-system', fn (User $user): bool => $user->canManageSystem());
        Gate::define('manage-system-critical', fn (User $user): bool => $user->canManageCriticalSystem());
        Gate::define('manage-plotting', fn (User $user): bool => $user->isBphUmum());
        Gate::define('manage-plotting-actions', fn (User $user): bool => $user->isAdmin() || $user->isBphInti());
        Gate::define('manage-ithings', fn (User $user): bool => $user->canManageIthings());
        Gate::define('manage-pemilu', fn (User $user): bool => $user->canManagePemilu());
        Gate::define('manage-pemilu-full', fn (User $user): bool => $user->canManagePemiluFull());
        Gate::define('manage-publication', fn (User $user): bool => $user->canManagePublication());
        Gate::define('manage-short-urls', fn (User $user): bool => $user->canManageShortUrls());
        Gate::define('manage-forms', fn (User $user): bool => $user->canManageFormsAndCertificates());
        Gate::define('manage-certificates', fn (User $user): bool => $user->canManageFormsAndCertificates());

        View::composer('components.frontpage.footer', function ($view): void {
            $footerLatestPosts = Post::query()
                ->published()
                ->latest('published_at')
                ->latest('id')
                ->take(3)
                ->get();

            $view->with('footerLatestPosts', $footerLatestPosts);
        });
    }
}
