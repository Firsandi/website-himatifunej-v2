<?php

namespace App\Providers;

use App\Models\Post;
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
