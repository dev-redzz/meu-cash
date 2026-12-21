<?php

namespace App\Providers;

use App\Models\AppNotification;
use App\Models\User;
use App\Support\Tenant;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;
use App\Mail\Transport\BrevoTransport;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(Tenant::class);
    }

    public function boot(): void
    {
        \Illuminate\Support\Carbon::setLocale(config('app.locale', 'pt_BR'));
        Schema::defaultStringLength(191);
        Paginator::useBootstrapFive();

        Mail::extend('brevo', fn (array $config) => new BrevoTransport((string) ($config['key'] ?? '')));

        Gate::define('admin', fn (User $user) => $user->isAdmin());

        View::composer('layouts.app', function ($view) {
            $view->with([
                'unreadNotifications' => AppNotification::unread()->count(),
                'overdueInstallments' => tenant()->check() ? \App\Models\Installment::open()->whereDate('due_date', '<', today())->count() : 0,
                'pendingOrders' => \App\Models\CatalogOrder::pending()->count(),
                'showOrders' => \App\Models\Setting::get('catalog_enabled', '0') === '1' || \App\Models\CatalogOrder::exists(),
                'companyName' => tenant()->company()?->name ?? 'Meu Cash',
                'unseenNews' => auth()->check() ? \App\Models\Announcement::unseenFor(auth()->user())->count() : 0,
            ]);
        });
    }
}
