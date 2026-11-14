<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Overdue shipments get later with every hour that passes, so the delay engine must re-run periodically.
// Production needs one cron entry:  * * * * * php /path/to/artisan schedule:run
Schedule::command('shipments:refresh-eta')->hourly()->withoutOverlapping();
