<?php

namespace App\Providers;

use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AuthServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Gate::define('create-flat', function ($user) {
            return $user->email === 'admin@boss.com';
        });
        Gate::define('delete-flat', function ($user) {
            return $user->email === 'admin@boss.com';
        });
        Gate::define('update-flat', function ($user) {
            return $user->email === 'admin@boss.com';
        });
    }
}