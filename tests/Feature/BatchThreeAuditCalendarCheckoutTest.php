<?php

namespace Tests\Feature;

use App\Enums\DivisionPosition;
use App\Enums\IthingsOrderStatus;
use App\Enums\IthingsPaymentStatus;
use App\Enums\UserRole;
use App\Models\ActivityLog;
use App\Models\Division;
use App\Models\Election;
use App\Models\IthingsOrder;
use App\Models\Period;
use App\Models\PeriodUser;
use App\Models\Proker;
use App\Models\PublicationSchedule;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BatchThreeAuditCalendarCheckoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_ithings_checkout_renders_manual_region_fallback_controls(): void
    {
        $this->get(route('frontpage.ithings.checkout'))
            ->assertOk()
            ->assertSee('Ketik Wilayah Manual')
            ->assertSee('manualRegionMode');
    }

    public function test_publication_timeline_renders_monthly_calendar_switcher(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin, 'is_active' => true]);

        $this->actingAs($admin)
            ->get(route('dashboard.publications.timeline.index'))
            ->assertOk()
            ->assertSee('Tampilan Daftar')
            ->assertSee('Kalender Bulanan');
    }

    public function test_critical_actions_record_activity_logs_and_restrict_audit_viewer(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin, 'is_active' => true]);
        $pengurus = User::factory()->create(['role' => UserRole::Pengurus, 'is_active' => true]);

        $period = Period::query()->create([
            'name' => 'HIMATIF 2026/2027',
            'slug' => '2026-2027',
            'is_active' => false,
        ]);

        $election = Election::query()->create([
            'name' => 'Pemilu 2026',
            'theme' => 'Pemilu 2026',
            'year' => 2026,
            'campaign_start_at' => now()->subDays(2),
            'voting_start_at' => now()->subHour(),
            'voting_end_at' => now()->addHours(4),
            'is_active' => true,
            'show_results_publicly' => false,
        ]);

        $order = IthingsOrder::query()->create([
            'order_code' => 'ITH-DEL01',
            'buyer_type' => 'ti',
            'buyer_name' => 'Hapus Uji',
            'buyer_whatsapp' => '6281234567890',
            'buyer_email' => 'hapus@example.com',
            'delivery_method' => 'pickup',
            'payment_method' => 'cash',
            'subtotal' => 50000,
            'discount_amount' => 0,
            'shipping_cost' => 0,
            'total_amount' => 50000,
            'status' => IthingsOrderStatus::Pending,
            'payment_status' => IthingsPaymentStatus::Unpaid,
        ]);

        $this->actingAs($admin)->post(route('dashboard.admin.periods.activate', $period))->assertRedirect();
        $this->actingAs($admin)->post(route('dashboard.admin.elections.toggle-results', $election))->assertRedirect();
        $this->actingAs($admin)->delete(route('dashboard.admin.ithings-orders.destroy', $order))->assertRedirect();

        $this->assertDatabaseHas('activity_logs', ['action' => 'period.activate', 'user_id' => $admin->id]);
        $this->assertDatabaseHas('activity_logs', ['action' => 'election.toggle_results', 'user_id' => $admin->id]);
        $this->assertDatabaseHas('activity_logs', ['action' => 'ithings_order.delete', 'user_id' => $admin->id]);
        $this->assertSame(3, ActivityLog::query()->count());

        // Ordinary pengurus cannot access audit logs
        $this->actingAs($pengurus)
            ->get(route('dashboard.admin.audit-logs.index'))
            ->assertForbidden();

        // Admin can view and filter audit logs
        $this->actingAs($admin)
            ->get(route('dashboard.admin.audit-logs.index', ['action' => 'ithings_order.delete']))
            ->assertOk()
            ->assertSee('Log Aktivitas Kritis')
            ->assertSee('ITH-DEL01');
    }

    public function test_publication_schedule_day_reminder_notifies_target_wa_divisions_once(): void
    {
        $period = Period::query()->create([
            'name' => 'HIMATIF 2026/2027',
            'slug' => '2026',
            'is_active' => true,
        ]);

        $mediatek = Division::query()->create([
            'name' => 'Media dan Teknologi',
            'slug' => 'mediatek',
            'short_name' => 'MEDIATEK',
            'is_active' => true,
        ]);

        $pemtek = Division::query()->create([
            'parent_id' => $mediatek->id,
            'name' => 'Pengembangan Teknologi',
            'slug' => 'pemtek',
            'short_name' => 'PEMTEK',
            'is_active' => true,
        ]);

        $pengurus = User::factory()->create(['role' => UserRole::Pengurus, 'is_active' => true]);
        PeriodUser::query()->create([
            'period_id' => $period->id,
            'user_id' => $pengurus->id,
            'division_id' => $pemtek->id,
            'position' => DivisionPosition::Anggota,
        ]);

        $proker = Proker::query()->create([
            'period_id' => $period->id,
            'name' => 'COD 2026',
            'slug' => 'cod-2026',
            'status' => true,
        ]);

        $schedule = PublicationSchedule::query()->create([
            'proker_id' => $proker->id,
            'created_by' => $pengurus->id,
            'channel' => 'whatsapp',
            'publish_date' => now()->toDateString(),
            'publish_time' => '18:00',
            'content_type' => 'Poster',
            'target_divisions' => ['MEDIATEK'],
            'notes' => 'Poster Oprec Panitia',
            'status' => 'approved',
        ]);

        $service = app(NotificationService::class);
        $firstRun = $service->sendPublicationScheduleDayReminders();
        $secondRun = $service->sendPublicationScheduleDayReminders();

        $this->assertGreaterThanOrEqual(1, $firstRun);
        $this->assertSame(0, $secondRun);
        $this->assertDatabaseHas('portal_notifications', [
            'user_id' => $pengurus->id,
            'type' => 'publication_schedule_day',
            'related_type' => 'publication_schedule_day',
            'related_id' => $schedule->id,
        ]);
    }
}
