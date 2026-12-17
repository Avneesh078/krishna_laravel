<?php

namespace App\Providers;

use App\Services\Catalog;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // One catalog per request, shared by the layout and the page.
        $this->app->scoped(Catalog::class);
    }

    public function boot(): void
    {
        // Store views read products and categories through $catalog.
        View::composer(['layouts.market', 'store.*', 'partials.*', 'errors.*'], function ($view) {
            $view->with('catalog', app(Catalog::class));
        });

        if (str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }
    }
}
