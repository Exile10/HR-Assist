<?php

namespace App\Events;

use App\Models\WorkExperience;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ExperienceTerminated
{
    use Dispatchable, SerializesModels;

    public function __construct(public readonly WorkExperience $experience) {}
}
