<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// RF-20: la suspensión temporal pasa a CUMPLIDA al vencer su duración.
Schedule::command('sanciones:expirar')->daily();
