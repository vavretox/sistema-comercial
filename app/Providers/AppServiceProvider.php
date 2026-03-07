<?php

namespace App\Providers;

use App\Models\SystemSetting;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\View;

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
        Paginator::defaultView('pagination.compact');
        Paginator::defaultSimpleView('pagination.compact-simple');

        View::composer('*', function ($view) {
            static $settings = null;

            if ($settings === null) {
                $settings = Schema::hasTable('system_settings')
                    ? SystemSetting::allAsMap()
                    : [];
            }

            $view->with('systemSettings', $settings);
        });
    }
}
