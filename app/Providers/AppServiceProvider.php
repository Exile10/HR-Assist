<?php

namespace App\Providers;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use PragmaRX\Google2FA\Google2FA;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(Google2FA::class, fn () => new Google2FA());

        $this->app->singleton(\App\Services\Audit\AuditService::class,
            fn () => \App\Services\Audit\AuditService::default());
    }

    public function boot(): void
    {
        // Strict mode is great for catching N+1 in dev, but in tests it
        // surfaces false positives during fixture setup. Restrict to local.
        Model::shouldBeStrict($this->app->environment('local'));
        Model::unguard(false);

        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }
    }
}
