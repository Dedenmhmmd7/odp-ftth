<?php

namespace App\Providers;

use App\Models\Customer;
use App\Models\Odp;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        Gate::define('odp', fn (User $u) => in_array($u->role, ['superadmin', 'teknisi'], true));
        Gate::define('cust', fn (User $u) => in_array($u->role, ['superadmin', 'admin'], true));
        Gate::define('super', fn (User $u) => $u->role === 'superadmin');

        View::composer('partials.filters', function ($v) {
            $v->with('pons', Odp::distinct()->orderBy('pon')->pluck('pon'))
                ->with('lantais', Odp::distinct()->orderBy('lantai')->pluck('lantai'));
        });

        View::composer('layouts.app', function ($v) {
            $count = 0;
            if (auth()->check() && auth()->user()->can('super')) {
                $count = Odp::onlyTrashed()->count() + Customer::onlyTrashed()->whereHas('odp')->count();
            }
            $v->with('trashCount', $count);
        });
    }
}
