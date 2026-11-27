<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('marketplace:maintain')->everyMinute()->withoutOverlapping();
Schedule::command('sanctum:prune-expired --hours=24')->daily();
