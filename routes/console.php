<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule; // Pastikan import ini ada

// Ini perintah bawaan Laravel
Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// --- Tambahkan kode kamu di bawah ini ---

Schedule::command('app:check-update')
    ->dailyAt('09:00')
    ->withoutOverlapping()
    ->runInBackground();
