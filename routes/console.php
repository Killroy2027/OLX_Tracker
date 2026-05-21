<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('prices:check')->everyThirtyMinutes();
Schedule::command('listings:cleanup')->daily();
