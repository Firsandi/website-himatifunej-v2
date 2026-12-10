<?php

use App\Models\Period;
use App\Models\User;
use Database\Seeders\QaDummyAccountsSeeder;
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

Artisan::command('qa:cleanup-dummies', function () {
    $nims = QaDummyAccountsSeeder::DUMMY_NIMS;
    $users = User::query()->whereIn('nim', $nims)->get();

    foreach ($users as $user) {
        $user->prokerAssignments()->delete();
        $user->periodAssignments()->delete();
        $user->delete();
    }

    $this->info("Berhasil menghapus bersih {$users->count()} akun dummy QA.");
})->purpose('Hapus bersih akun dummy QA hasil QaDummyAccountsSeeder');

Schedule::command('elections:dispatch-online-tokens')
    ->everyMinute()
    ->withoutOverlapping();

Schedule::command('periods:sync-current')
    ->daily()
    ->withoutOverlapping();
