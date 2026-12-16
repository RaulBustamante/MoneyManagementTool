<?php

use Illuminate\Support\Facades\Schedule;

// 08:20 UTC is after midnight everywhere in Mexico, so the agenda is ready before anyone opens the app.
Schedule::command('solvencia:extend-agenda')->dailyAt('08:20')->withoutOverlapping();

// The Diario Oficial publishes the dollar FIX on business-day mornings; the afternoon run catches a late edition (FX-01).
Schedule::command('solvencia:official-fx')->cron('30 15,20 * * 1-5')->withoutOverlapping();
Schedule::command('solvencia:udi')->dailyAt('16:10')->withoutOverlapping();

// Each person has their own hour, so it asks often; what was already sent is never repeated.
Schedule::command('solvencia:send-notices')->everyFiveMinutes()->withoutOverlapping();
