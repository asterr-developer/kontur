<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Gate::define('invite-employees', fn (User $user): bool => (bool) $user->is_admin);
        Gate::define('manage-rates', fn (User $user): bool => (bool) $user->is_admin);
    }
}
