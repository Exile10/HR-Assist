<?php

namespace App\Providers;

use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;

class AuthServiceProvider extends ServiceProvider
{
    /** @var array<class-string, class-string> */
    protected $policies = [
        // wired up per phase as resources land
    ];

    public function boot(): void
    {
        $this->registerPolicies();

        // Super-admin override.
        Gate::before(function ($user, string $ability) {
            return $user?->isSystemAdmin() ? true : null;
        });
    }
}
