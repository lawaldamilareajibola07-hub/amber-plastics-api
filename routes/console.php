<?php

use Illuminate\Support\Facades\Schedule;

// Run tier upgrades every day at midnight
Schedule::command('distributors:upgrade-tiers')
    ->dailyAt('00:00')
    ->withoutOverlapping();

// Send payment reminders every morning at 9AM
Schedule::command('payments:send-reminders')
    ->dailyAt('09:00')
    ->withoutOverlapping();

// Check anniversaries every day at 8AM
Schedule::command('distributors:anniversary-rewards')
    ->dailyAt('08:00')
    ->withoutOverlapping();