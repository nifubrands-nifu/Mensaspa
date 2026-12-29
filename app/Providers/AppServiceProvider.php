<?php

namespace App\Providers;

use App\Payments\PaymentManager;
use App\Support\Settings;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(PaymentManager::class);
        $this->app->singleton(\App\Integrations\IntegrationManager::class);
        $this->app->singleton(\App\Services\Comms\AfricasTalkingSms::class);
        $this->app->singleton(\App\Services\Comms\WhatsAppCloud::class);
        $this->app->singleton(\App\Services\Comms\CommsService::class);
    }

    public function boot(): void
    {
        Paginator::defaultView('partials.pagination');
        Paginator::defaultSimpleView('partials.pagination');

        // @perm('reports.view') ... @endperm
        Blade::if('perm', fn (string $code) => auth()->check() && auth()->user()->hasPerm($code));

        // Share business branding with every view, but only once the schema exists (fresh install, tests).
        view()->composer('*', function ($view) {
            static $shared = null;
            if ($shared === null) {
                $shared = ['spaName' => config('spa.name')];
                try {
                    if (Schema::hasTable('settings')) {
                        $shared['spaName'] = Settings::get('business_name', config('spa.name'));
                    }
                } catch (\Throwable) {
                    // database not ready yet: keep defaults
                }
            }
            $view->with($shared);
        });
    }
}
