<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('bkstok:vault-due')
    ->cron('0 3,4 * * *')->timezone('Europe/Istanbul')->withoutOverlapping(120);
