<?php

use Illuminate\Support\Facades\Schedule;

/*
 * Clean-up promised in the privacy notice (resources/markdown/privacy-notice.md).
 */
Schedule::command('intranet:anonymise-clicks')->dailyAt('02:00');
Schedule::command('activitylog:clean --force')->dailyAt('02:15');
