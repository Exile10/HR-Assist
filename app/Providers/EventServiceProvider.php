<?php

namespace App\Providers;

use App\Listeners\NotifyEmployeeOfExperience;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;

class EventServiceProvider extends ServiceProvider
{
    protected $subscribe = [
        NotifyEmployeeOfExperience::class,
    ];

    public function shouldDiscoverEvents(): bool
    {
        return false;
    }
}
