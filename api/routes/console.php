<?php

use Illuminate\Support\Facades\Schedule;

// 08:20 UTC is after midnight everywhere in Mexico, so the agenda is ready before anyone opens the app.
Schedule::command('solvencia:extend-agenda')->dailyAt('08:20')->withoutOverlapping();
