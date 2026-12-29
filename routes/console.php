<?php

use App\Enums\PublicationTicketStatus;
use App\Models\Period;
use App\Models\PublicationTicket;
use App\Models\User;
use App\Services\IthingsOrderPruningService;
use App\Services\NotificationService;
use App\Services\WebPushService;
use App\Support\PrivateStorage;
use Database\Seeders\QaDummyAccountsSeeder;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Mail;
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

Artisan::command('mail:test {email : Alamat email tujuan pengujian SMTP}', function (string $email) {
    $this->info("Mengirim email uji SMTP ke {$email} ...");

    try {
        Mail::raw(
            'Halo! Ini adalah email uji koneksi SMTP dari Portal HIMATIF UNEJ ('.config('app.url').') pada '.now()->format('d M Y H:i:s').'.',
            function ($message) use ($email): void {
                $message->to($email)->subject('[HIMATIF] Uji Koneksi SMTP Berhasil');
            }
        );

        $this->info("SUKSES: Email uji berhasil dikirim ke {$email}. Cek inbox / folder spam.");
    } catch (Throwable $e) {
        $this->error('GAGAL mengirim email SMTP: '.$e->getMessage());

        return 1;
    }

    return 0;
})->purpose('Uji pengiriman email SMTP pada server produksi/lokal');

Artisan::command('notifications:send-reminders {--force : Abaikan jam tenang 22.00-07.00 WIB}', function (NotificationService $notifications) {
    if (! $this->option('force') && $notifications->isQuietHours()) {
        $this->info('Sedang jam tenang (22.00-07.00 WIB). Pengiriman reminder ditahan hingga pagi.');

        return;
    }

    $tickets = PublicationTicket::query()
        ->with(['proker', 'creator'])
        ->whereNotIn('status', [
            PublicationTicketStatus::DraftScript->value,
            PublicationTicketStatus::Published->value,
        ])
        ->get();

    $remindedCount = 0;
    foreach ($tickets as $ticket) {
        $enteredAt = $ticket->stage_entered_at ?? $ticket->updated_at;
        if (! $enteredAt) {
            continue;
        }

        $hours = $enteredAt->diffInHours(now());
        $currentLevel = (int) $ticket->reminder_level;

        if ($hours >= 48 && $currentLevel < NotificationService::LEVEL_48H_ESCALATION) {
            $remindedCount += $notifications->sendTicketReminder($ticket, NotificationService::LEVEL_48H_ESCALATION);
        } elseif ($hours >= 24 && $currentLevel < NotificationService::LEVEL_24H) {
            $remindedCount += $notifications->sendTicketReminder($ticket, NotificationService::LEVEL_24H);
        } elseif ($hours >= 6 && $currentLevel < NotificationService::LEVEL_6H) {
            $remindedCount += $notifications->sendTicketReminder($ticket, NotificationService::LEVEL_6H);
        }
    }

    $meetingCount = $notifications->sendMeetingReminders();
    $jobdeskCount = $notifications->sendJobdeskDeadlineReminders();
    $plottingCount = $notifications->sendPlottingClosingReminders();
    $scheduleDayCount = $notifications->sendPublicationScheduleDayReminders();

    $total = $remindedCount + $meetingCount + $jobdeskCount + $plottingCount + $scheduleDayCount;
    $this->info("Reminder terpadu selesai: {$total} notifikasi terkirim (Publikasi: {$remindedCount}, Hari-H Upload: {$scheduleDayCount}, Rapat: {$meetingCount}, Jobdesk: {$jobdeskCount}, Plotting: {$plottingCount}).");
})->purpose('Kirim semua reminder otomatis (Publikasi 6/24/48 jam, Rapat H-1 & 1 jam, Deadline Jobdesk, Penutupan Plotting)');

Artisan::command('webpush:vapid', function (WebPushService $webPush) {
    $pair = $webPush->generateVapidKeyPair();
    $this->info('Salin nilai berikut ke .env jika ingin mengunci VAPID keys secara manual:');
    $this->line('VAPID_PUBLIC_KEY='.$pair['public_key']);
    $this->line('VAPID_PRIVATE_KEY='.$pair['private_key']);
    $this->line('VAPID_SUBJECT=mailto:himatif@himatifunej.my.id');
    $this->info('Catatan: Tanpa mengisi .env, sistem tetap otomatis membuat & menyimpan VAPID keys terenkripsi di database.');
})->purpose('Generate pasangan VAPID keys untuk Web Push PWA');

Artisan::command('ithings:prune-unpaid-orders', function (IthingsOrderPruningService $pruningService) {
    $result = $pruningService->pruneAndRemind();
    $this->info("iThings unpaid pruning selesai: {$result['cancelled']} pesanan dibatalkan & dihapus otomatis, {$result['reminded']} email pengingat dikirim.");
})->purpose('Kirim pengingat & batalkan/hapus otomatis pesanan QRIS iThings yang melewati batas waktu pembayaran');

Schedule::command('elections:dispatch-online-tokens')
    ->everyMinute()
    ->withoutOverlapping();

Schedule::command('notifications:send-reminders')
    ->everyFifteenMinutes()
    ->withoutOverlapping();

Schedule::command('ithings:prune-unpaid-orders')
    ->hourly()
    ->withoutOverlapping();

Schedule::command('periods:sync-current')
    ->daily()
    ->withoutOverlapping();

Schedule::command('backup:b2')
    ->dailyAt('02:30')
    ->when(fn (): bool => PrivateStorage::isB2Configured())
    ->withoutOverlapping();
