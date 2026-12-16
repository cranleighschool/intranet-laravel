<?php

use Illuminate\Support\Facades\Schedule;

/*
 * Nightly clean-ups, so personal data isn't kept longer than it's useful: who made each click, after a year,
 * and the record of admin changes, after a year (activitylog's clean_after_days).
 */
Schedule::command('intranet:anonymise-clicks')->dailyAt('02:00');
Schedule::command('activitylog:clean --force')->dailyAt('02:15');
