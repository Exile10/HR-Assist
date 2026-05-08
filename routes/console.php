<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('audit:verify-chain')->dailyAt('02:00')->onOneServer();
