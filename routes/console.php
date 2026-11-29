<?php

use Illuminate\Support\Facades\Schedule;

/*
 * Geplande taken. Vereist op de server één cronjob:
 * * * * * * cd /pad/naar/site && php artisan schedule:run >> /dev/null 2>&1
 */

// Nachtelijke back-up van database + foto's (30 dagen bewaard)
Schedule::command('site:backup')->dailyAt('04:00')->onOneServer();

// AVG: reserveringen ouder dan 12 maanden verwijderen
Schedule::command('model:prune')->dailyAt('04:30');
