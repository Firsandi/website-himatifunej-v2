<?php

namespace Tests\Feature;

use App\Enums\DivisionPosition;
use App\Enums\ProkerAssignmentStatus;
use App\Enums\ProkerMemberLevel;
use App\Enums\PublicationTicketStatus;
use App\Enums\UserRole;
use App\Models\Division;
use App\Models\Period;
use App\Models\PeriodUser;
use App\Models\PortalNotification;
use App\Models\Proker;
use App\Models\ProkerDivision;
use App\Models\ProkerUser;
use App\Models\PublicationTicket;
use App\Models\User;
use App\Services\NotificationService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class NotificationAndReminderTest extends TestCase
{
    use RefreshDatabase;

    private Period $period;

    private Proker $proker;

    private User $humasUser;

    private User $medsosUser;

    private User $ketumUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->period = Period::query()->create([
            'name' => '2026/2027',
            'slug' => '2026-2027',
            'is_active' => true,
        ]);

        $divMedsos = Division::query()->create(['name' => 'Media Sosial', 'slug' => 'media-sosial']);
        $divBph = Division::query()->create(['name' => 'Badan Pengurus Harian', 'slug' => 'badan-pengurus-harian', 'short_name' => 'BPH']);
        $divPsdm = Division::query()->create(['name' => 'PSDM', 'slug' => 'psdm']);

        $this->proker = Proker::query()->create([
            'period_id' => $this->period->id,
            'name' => 'ITDEV 2026',
            'slug' => 'itdev-2026',
            'status' => true,
        ]);

        $sieHumas = ProkerDivision::query()->firstOrCreate(
            ['slug' => 'sie-humas'],
            ['name' => 'SIE. Humas', 'is_active' => true, 'sort_order' => 1]
        );

        $this->humasUser = User::factory()->create(['role' => UserRole::Pengurus, 'is_active' => true]);
        $this->medsosUser = User::factory()->create(['role' => UserRole::Pengurus, 'is_active' => true, 'nim' => '252410102011']);
        $this->ketumUser = User::factory()->create(['role' => UserRole::Pengurus, 'is_active' => true, 'nim' => '242410102001']);

        PeriodUser::query()->create([
            'period_id' => $this->period->id,
            'user_id' => $this->humasUser->id,
            'division_id' => $divPsdm->id,
            'position' => DivisionPosition::Anggota,
        ]);

        PeriodUser::query()->create([
            'period_id' => $this->period->id,
            'user_id' => $this->medsosUser->id,
            'division_id' => $divMedsos->id,
            'position' => DivisionPosition::KepalaSubdivisi,
        ]);

        PeriodUser::query()->create([
            'period_id' => $this->period->id,
            'user_id' => $this->ketumUser->id,
            'division_id' => $divBph->id,
            'position' => DivisionPosition::KetuaUmum,
        ]);

        ProkerUser::query()->create([
            'proker_id' => $this->proker->id,
            'user_id' => $this->humasUser->id,
            'name' => $this->humasUser->name,
            'nim' => '252410102099',
            'proker_division_id' => $sieHumas->id,
            'level' => ProkerMemberLevel::Co,
            'status' => ProkerAssignmentStatus::Ditetapkan,
        ]);
    }

    public function test_submitting_script_notifies_medsos_and_opening_marks_as_read(): void
    {
        $this->actingAs($this->humasUser)
            ->post(route('dashboard.publications.store'), [
                'proker_id' => $this->proker->id,
                'title' => 'Poster Open Registration ITDEV',
                'content_type' => 'Feed IG',
                'script_content' => 'Yuk daftar ITDEV 2026!',
                'submit_now' => '1',
            ])
            ->assertRedirect();

        $notif = PortalNotification::query()
            ->where('user_id', $this->medsosUser->id)
            ->where('type', 'publication_action')
            ->firstOrFail();

        $this->assertTrue($notif->isUnread());

        // Medsos sees notification in /dashboard/notifikasi
        $this->actingAs($this->medsosUser)
            ->get(route('dashboard.notifications.index'))
            ->assertOk()
            ->assertSee('Poster Open Registration ITDEV');

        // Opening notification marks it read and redirects to publications
        $this->actingAs($this->medsosUser)
            ->get(route('dashboard.notifications.open', $notif))
            ->assertRedirect();

        $this->assertFalse($notif->fresh()->isUnread());
    }

    public function test_tiered_reminders_6h_24h_48h_and_reset_after_acc(): void
    {
        Mail::fake();

        $ticket = PublicationTicket::query()->create([
            'proker_id' => $this->proker->id,
            'created_by' => $this->humasUser->id,
            'title' => 'Teaser Lomba UI/UX',
            'content_type' => 'Poster',
            'status' => PublicationTicketStatus::ReviewMedsos,
            'stage_entered_at' => now()->subHours(7),
            'reminder_level' => 0,
        ]);

        // 1. After 7 hours -> Level 1 reminder sent to Medsos
        $this->artisan('notifications:send-reminders', ['--force' => true])->assertSuccessful();
        $this->assertSame(1, $ticket->fresh()->reminder_level);
        $this->assertDatabaseHas('portal_notifications', [
            'user_id' => $this->medsosUser->id,
            'type' => 'publication_reminder',
            'related_id' => $ticket->id,
        ]);

        // 2. After 25 hours -> Level 2 urgent reminder sent to Medsos
        $ticket->forceFill(['stage_entered_at' => now()->subHours(25)])->save();
        $this->artisan('notifications:send-reminders', ['--force' => true])->assertSuccessful();
        $this->assertSame(2, $ticket->fresh()->reminder_level);

        // 3. After 49 hours -> Level 3 escalation sent to BPH Inti / Kadiv (Ketum)
        $ticket->forceFill(['stage_entered_at' => now()->subHours(49)])->save();
        $this->artisan('notifications:send-reminders', ['--force' => true])->assertSuccessful();
        $this->assertSame(3, $ticket->fresh()->reminder_level);
        $this->assertDatabaseHas('portal_notifications', [
            'user_id' => $this->ketumUser->id,
            'type' => 'publication_escalation',
            'related_id' => $ticket->id,
        ]);

        // 4. Once Medsos ACCs -> reminder_level resets to 0 (stops old reminders!)
        $this->actingAs($this->medsosUser)
            ->post(route('dashboard.publications.review', $ticket), [
                'decision' => 'approve',
                'note' => 'ACC!',
            ])
            ->assertRedirect();

        $this->assertSame(0, $ticket->fresh()->reminder_level);
        $this->assertSame(PublicationTicketStatus::DesignPdd, $ticket->fresh()->status);

        // Mark all read works
        $this->actingAs($this->medsosUser)
            ->post(route('dashboard.notifications.read-all'))
            ->assertRedirect();

        $this->assertSame(0, $this->medsosUser->portalNotifications()->whereNull('read_at')->count());
    }

    public function test_quiet_hours_detection_in_wib(): void
    {
        $service = app(NotificationService::class);

        $this->assertTrue($service->isQuietHours(Carbon::create(2026, 12, 10, 23, 0, 0, 'Asia/Jakarta')));
        $this->assertTrue($service->isQuietHours(Carbon::create(2026, 12, 10, 5, 30, 0, 'Asia/Jakarta')));
        $this->assertFalse($service->isQuietHours(Carbon::create(2026, 12, 10, 10, 0, 0, 'Asia/Jakarta')));
        $this->assertFalse($service->isQuietHours(Carbon::create(2026, 12, 10, 21, 59, 0, 'Asia/Jakarta')));
    }
}
