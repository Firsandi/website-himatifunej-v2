<?php

namespace Tests\Feature;

use App\Enums\DivisionPosition;
use App\Enums\JobdeskStatus;
use App\Enums\ProkerAssignmentStatus;
use App\Enums\ProkerMemberLevel;
use App\Enums\UserRole;
use App\Models\Division;
use App\Models\Meeting;
use App\Models\Period;
use App\Models\PeriodUser;
use App\Models\PlottingWindow;
use App\Models\Proker;
use App\Models\ProkerDivision;
use App\Models\ProkerJobdesk;
use App\Models\ProkerUser;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MeetingAndAdaptiveDashboardTest extends TestCase
{
    use RefreshDatabase;

    private Period $period;

    private Division $divBph;

    private Division $divPsdm;

    private User $ketum;

    private User $anggota;

    protected function setUp(): void
    {
        parent::setUp();

        $this->period = Period::query()->create([
            'name' => '2026/2027',
            'slug' => '2026',
            'is_active' => true,
        ]);

        $this->divBph = Division::query()->create(['name' => 'BPH', 'slug' => 'badan-pengurus-harian', 'short_name' => 'BPH']);
        $this->divPsdm = Division::query()->create(['name' => 'PSDM', 'slug' => 'psdm', 'short_name' => 'PSDM']);

        $this->ketum = User::factory()->create(['role' => UserRole::Pengurus, 'is_active' => true]);
        $this->anggota = User::factory()->create(['role' => UserRole::Pengurus, 'is_active' => true, 'nim' => '252410102050']);

        PeriodUser::query()->create([
            'period_id' => $this->period->id,
            'user_id' => $this->ketum->id,
            'division_id' => $this->divBph->id,
            'position' => DivisionPosition::KetuaUmum,
        ]);

        PeriodUser::query()->create([
            'period_id' => $this->period->id,
            'user_id' => $this->anggota->id,
            'division_id' => $this->divPsdm->id,
            'position' => DivisionPosition::Anggota,
        ]);
    }

    public function test_scheduling_meeting_notifies_participants_and_appears_on_adaptive_dashboard(): void
    {
        $this->actingAs($this->ketum)
            ->post(route('dashboard.meetings.store'), [
                'title' => 'Rapat Besar Evaluasi Tengah Periode',
                'scope' => 'all_pengurus',
                'scheduled_at' => now()->addHours(2)->format('Y-m-d H:i:s'),
                'location_type' => 'online',
                'meeting_url' => 'https://meet.google.com/abc-defg-hij',
                'agenda' => 'Evaluasi seluruh divisi',
            ])
            ->assertRedirect(route('dashboard.meetings.index'));

        $meeting = Meeting::query()->firstOrFail();

        // Anggota immediately gets bell notification
        $this->assertDatabaseHas('portal_notifications', [
            'user_id' => $this->anggota->id,
            'type' => 'meeting_scheduled',
            'related_id' => $meeting->id,
        ]);

        // Adaptive dashboard shows upcoming meeting and hides Plotting card when plotting is closed
        $this->actingAs($this->anggota)
            ->get(route('dashboard.pengurus.index'))
            ->assertOk()
            ->assertSee('Rapat Besar Evaluasi Tengah Periode')
            ->assertSee('Rapat Terdekat Anda')
            ->assertDontSee('Kuota Plotting Aktif');
    }

    public function test_unified_reminder_command_sends_meeting_jobdesk_and_plotting_reminders(): void
    {
        // 1. Meeting starting in 45 minutes -> H-1h reminder
        $meeting = Meeting::query()->create([
            'title' => 'Rapat Koordinasi Cepat',
            'scope' => 'all_pengurus',
            'created_by' => $this->ketum->id,
            'scheduled_at' => now()->addMinutes(45),
            'location_type' => 'offline',
            'location' => 'Ruang 201',
        ]);

        // 2. Jobdesk due tomorrow -> H-1 reminder
        $proker = Proker::query()->create([
            'period_id' => $this->period->id,
            'name' => 'ITDEV 2026',
            'slug' => 'itdev-2026',
            'status' => true,
        ]);
        $sieAcara = ProkerDivision::query()->firstOrCreate(
            ['slug' => 'sie-acara'],
            ['name' => 'SIE. Acara', 'is_active' => true, 'sort_order' => 4]
        );
        ProkerUser::query()->create([
            'proker_id' => $proker->id,
            'user_id' => $this->anggota->id,
            'name' => $this->anggota->name,
            'nim' => '252410102050',
            'proker_division_id' => $sieAcara->id,
            'level' => ProkerMemberLevel::Anggota,
            'status' => ProkerAssignmentStatus::Ditetapkan,
        ]);
        $jobdesk = ProkerJobdesk::query()->create([
            'proker_id' => $proker->id,
            'proker_division_id' => $sieAcara->id,
            'title' => 'Finalisasi Rundown ITDEV',
            'status' => JobdeskStatus::InProgress,
            'deadline_at' => now()->addDay(),
        ]);

        // 3. Plotting window closing in 20 hours (min_prokers = 2, anggota only has 1)
        PlottingWindow::query()->create([
            'period_id' => $this->period->id,
            'is_open' => true,
            'is_finalized' => false,
            'starts_at' => now()->subDays(2),
            'ends_at' => now()->addHours(20),
            'min_prokers' => 2,
            'max_prokers' => 6,
            'max_same_division' => 2,
        ]);

        // Run single unified reminder command
        $this->artisan('notifications:send-reminders', ['--force' => true])->assertSuccessful();

        $this->assertNotNull($meeting->fresh()->reminded_1h_at);
        $this->assertDatabaseHas('portal_notifications', [
            'user_id' => $this->anggota->id,
            'type' => 'meeting_reminder',
            'related_id' => $meeting->id,
        ]);
        $this->assertDatabaseHas('portal_notifications', [
            'user_id' => $this->anggota->id,
            'type' => 'jobdesk_reminder',
            'related_id' => $jobdesk->id,
        ]);
        $this->assertDatabaseHas('portal_notifications', [
            'user_id' => $this->anggota->id,
            'type' => 'plotting_reminder',
        ]);
    }
}
