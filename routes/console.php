<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('odp:backup')->dailyAt('02:00');
Schedule::command('odp:purge-trash')->dailyAt('02:30');
