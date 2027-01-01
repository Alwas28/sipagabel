<?php

use App\Console\Commands\PruneDraftsCommand;
use Illuminate\Support\Facades\Schedule;

Schedule::command(PruneDraftsCommand::class)->hourly();
