<?php

use App\Models\Period;
use App\Models\User;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('periods:sync-current', function () {
    $period = Period::ensureCurrentYearExists();
    $deactivated = User::deactivateExpiredPengurus();
    $this->info("Periode tahun berjalan tersinkronisasi: {$period->name} ({$period->slug}). {$deactivated} pengurus (>3 periode) dinonaktifkan.");
})->purpose('Pastikan periode kepengurusan untuk tahun berjalan tersedia dan nonaktifkan pengurus >3 periode secara otomatis');

Schedule::command('elections:dispatch-online-tokens')
    ->everyMinute()
    ->withoutOverlapping();

Schedule::command('periods:sync-current')
    ->daily()
    ->withoutOverlapping();
