<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('clinic:backup')->dailyAt('02:00')->withoutOverlapping()->onOneServer();
Schedule::command('clinic:send-reminders')->dailyAt('09:00')->withoutOverlapping()->onOneServer();
