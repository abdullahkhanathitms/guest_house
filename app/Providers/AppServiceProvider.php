<?php

namespace App\Providers;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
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
        Paginator::useBootstrapFive();

        Gate::before(function (User $user, string $ability): ?bool {
            if ($user->isSuperAdmin()) {
                return true;
            }

            return $user->hasPermission($ability) ? true : null;
        });

        Blade::if('permission', function (string ...$permissions): bool {
            $user = auth()->user();
            if (! $user) {
                return false;
            }
            if ($user->isSuperAdmin()) {
                return true;
            }
            foreach ($permissions as $permission) {
                if ($user->hasPermission($permission)) {
                    return true;
                }
            }

            return false;
        });

        View::composer('*', function ($view): void {
            $settings = [];
            try {
                if (Schema::hasTable('settings')) {
                    $settings = Setting::getAllCached();
                }
            } catch (\Throwable) {
                $settings = [];
            }

            $view->with('appSettings', $settings);
        });
    }
}
