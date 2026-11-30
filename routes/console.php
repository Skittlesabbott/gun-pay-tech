<?php

use Illuminate\Support\Facades\Schedule;

// Delete uploaded statements after 30 days. Requires the scheduler to be
// turned on for this app in Laravel Cloud.
Schedule::command('statements:prune')->dailyAt('03:15');
