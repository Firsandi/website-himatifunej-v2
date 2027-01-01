<?php

namespace Tests\Feature;

use App\Enums\DivisionPosition;
use App\Enums\ProkerAssignmentStatus;
use App\Enums\ProkerMemberLevel;
use App\Enums\PublicationTicketStatus;
use App\Enums\UserRole;
use App\Models\Division;
use App\Models\Period;
use App\Models\PortalNotification;
use App\Models\Proker;
use App\Models\ProkerDivision;
use App\Models\ProkerUser;
use App\Models\PublicationSchedule;
use App\Models\PublicationTicket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicationTimelineTest extends TestCase
{
    use RefreshDatabase;

    public function test_pemtek_sees_organisasi_sub_tabs_including_periode_kabinet(): void
    {
        $period = Period::query()->create(['name' => 'Kabinet 2026', 'slug' => 'kabinet-2026', 'is_active' => true]);
        $pemtekDiv = Division::query()->create(['name' => 'Pengembangan Teknologi', 'short_name' => 'PEMTEK', 'slug' => 'pengembangan-teknologi']);
        $pemtek = User::factory()->create(['role' => UserRole::Pengurus, 'is_active' => true, 'must_change_password' => false]);
        $pemtek->periods()->attach($period->id, ['division_id' => $pemtekDiv->id, 'position' => DivisionPosition::Anggota->value]);

        $this->actingAs($pemtek)
            ->get(route('dashboard.admin.users.index'))
            ->assertOk()
            ->assertSee('Periode')
            ->assertSee('Divisi')
            ->assertSee('Keanggotaan')
            ->assertSee('Program Kerja');
    }

    public function test_guide_shows_corrected_co_humas_and_co_pdd_proker_sop(): void
    {
        $user = User::factory()->create(['role' => UserRole::Pengurus, 'is_active' => true, 'must_change_password' => false]);

        $this->actingAs($user)
            ->get(route('dashboard.guide.index'))
            ->assertOk()
            ->assertSee('SOP Timeline Share')
            ->assertDontSee('Kadiv Humas')
            ->assertDontSee('Kadiv PDD');

        $this->actingAs($user)
            ->get(route('dashboard.guide.show', 'sop-publikasi-7-tahap'))
            ->assertOk()
            ->assertSee('CO Humas / BPH Proker')
            ->assertSee('CO PDD Proker')
            ->assertDontSee('Kadiv Humas')
            ->assertDontSee('Kadiv PDD');

        $this->actingAs($user)
            ->get(route('dashboard.guide.show', 'timeline-share-ig-wa'))
            ->assertOk()
            ->assertSee('SOP Timeline Share')
            ->assertDontSee('Kadiv Humas')
            ->assertDontSee('Kadiv PDD');
    }

    public function test_timeline_share_submission_permissions_conflict_detection_and_medsos_review(): void
    {
        $period = Period::query()->create(['name' => 'Kabinet 2026', 'slug' => 'kabinet-2026', 'is_active' => true]);
        $medsosDiv = Division::query()->create(['name' => 'Media Sosial', 'slug' => 'media-sosial']);
        $humasDiv = Division::query()->create(['name' => 'Hubungan Mahasiswa', 'slug' => 'humas']);

        $medsos = User::factory()->create(['role' => UserRole::Pengurus, 'is_active' => true, 'must_change_password' => false]);
        $medsos->periods()->attach($period->id, ['division_id' => $medsosDiv->id, 'position' => DivisionPosition::KepalaSubdivisi->value]);

        $coHumas = User::factory()->create(['role' => UserRole::Pengurus, 'is_active' => true, 'must_change_password' => false]);
        $coHumas->periods()->attach($period->id, ['division_id' => $humasDiv->id, 'position' => DivisionPosition::Anggota->value]);

        $memberHumas = User::factory()->create(['role' => UserRole::Pengurus, 'is_active' => true, 'must_change_password' => false]);
        $memberHumas->periods()->attach($period->id, ['division_id' => $humasDiv->id, 'position' => DivisionPosition::Anggota->value]);

        $proker = Proker::query()->create(['period_id' => $period->id, 'name' => 'Talk In Tech', 'slug' => 'talk-in-tech', 'status' => true]);
        $pDiv = ProkerDivision::query()->create(['proker_id' => $proker->id, 'name' => 'Humas', 'slug' => 'humas']);

        ProkerUser::query()->create([
            'proker_id' => $proker->id,
            'user_id' => $coHumas->id,
            'name' => $coHumas->name,
            'nim' => '242410102010',
            'proker_division_id' => $pDiv->id,
            'level' => ProkerMemberLevel::Co,
            'status' => ProkerAssignmentStatus::Ditetapkan,
        ]);

        ProkerUser::query()->create([
            'proker_id' => $proker->id,
            'user_id' => $memberHumas->id,
            'name' => $memberHumas->name,
            'nim' => '242410102011',
            'proker_division_id' => $pDiv->id,
            'level' => ProkerMemberLevel::Anggota,
            'status' => ProkerAssignmentStatus::Ditetapkan,
        ]);

        // Regular member cannot submit Timeline Share
        $this->actingAs($memberHumas)
            ->post(route('dashboard.publications.timeline.store'), [
                'proker_id' => $proker->id,
                'channel' => 'instagram',
                'publish_date' => now()->addDays(7)->format('Y-m-d'),
                'publish_time' => '09.00',
                'content_type' => 'FEED N STORY',
                'notes' => 'Poster Oprec',
            ])
            ->assertForbidden();

        // CO Humas Proker submits Instagram schedule
        $date = now()->addDays(7)->format('Y-m-d');
        $this->actingAs($coHumas)
            ->post(route('dashboard.publications.timeline.store'), [
                'proker_id' => $proker->id,
                'channel' => 'instagram',
                'publish_date' => $date,
                'publish_time' => '09.00',
                'content_type' => 'FEED N STORY',
                'notes' => 'Poster Oprec',
            ])
            ->assertRedirect();

        $schedule = PublicationSchedule::query()->firstOrFail();
        $this->assertSame('pending', $schedule->status);
        $this->assertTrue(PortalNotification::query()->where('user_id', $medsos->id)->where('related_type', 'publication_schedule')->exists());

        // CO Humas Proker submits WhatsApp Story schedule with target divisions
        $this->actingAs($coHumas)
            ->post(route('dashboard.publications.timeline.store'), [
                'proker_id' => $proker->id,
                'channel' => 'whatsapp',
                'publish_date' => $date,
                'publish_time' => '10.00',
                'content_type' => 'Poster',
                'target_divisions' => ['BPH', 'PSDM', 'HUMAS'],
                'notes' => 'Share Story Oprec',
            ])
            ->assertRedirect();

        // Second IG schedule at same date & time triggers clash warning badge
        $this->actingAs($coHumas)
            ->post(route('dashboard.publications.timeline.store'), [
                'proker_id' => $proker->id,
                'channel' => 'instagram',
                'publish_date' => $date,
                'publish_time' => '09.00',
                'content_type' => 'STORY',
                'notes' => 'Story Tambahan',
            ])
            ->assertRedirect();

        $this->actingAs($medsos)
            ->get(route('dashboard.publications.timeline.index'))
            ->assertOk()
            ->assertSee('Bentrok Jadwal')
            ->assertSee('Poster Oprec')
            ->assertSee('BPH');

        // Medsos approves the schedule
        $this->actingAs($medsos)
            ->patch(route('dashboard.publications.timeline.review', $schedule), [
                'decision' => 'approved',
                'review_note' => 'Oke lanjut',
            ])
            ->assertRedirect();

        $this->assertSame('approved', $schedule->fresh()->status);
        $this->assertTrue(PortalNotification::query()->where('user_id', $coHumas->id)->where('related_type', 'publication_schedule')->exists());
    }

    public function test_bph_umum_is_read_only_on_timeline_share_and_revision_resubmit_and_ticket_sync_work(): void
    {
        $period = Period::query()->create(['name' => 'Kabinet 2026', 'slug' => 'kabinet-2026', 'is_active' => true]);
        $medsosDiv = Division::query()->create(['name' => 'Media Sosial', 'slug' => 'media-sosial']);
        $bphDiv = Division::query()->create(['name' => 'Badan Pengurus Harian', 'short_name' => 'BPH', 'slug' => 'badan-pengurus-harian']);
        $humasDiv = Division::query()->create(['name' => 'Hubungan Mahasiswa', 'slug' => 'humas']);

        $medsos = User::factory()->create(['role' => UserRole::Pengurus, 'is_active' => true, 'must_change_password' => false]);
        $medsos->periods()->attach($period->id, ['division_id' => $medsosDiv->id, 'position' => DivisionPosition::KepalaSubdivisi->value]);

        $bphUmum = User::factory()->create(['role' => UserRole::Pengurus, 'is_active' => true, 'must_change_password' => false]);
        $bphUmum->periods()->attach($period->id, ['division_id' => $bphDiv->id, 'position' => DivisionPosition::KetuaUmum->value]);

        $coHumas = User::factory()->create(['role' => UserRole::Pengurus, 'is_active' => true, 'must_change_password' => false]);
        $coHumas->periods()->attach($period->id, ['division_id' => $humasDiv->id, 'position' => DivisionPosition::Anggota->value]);

        $proker = Proker::query()->create(['period_id' => $period->id, 'name' => 'Talk In Tech', 'slug' => 'talk-in-tech', 'status' => true]);
        $pDiv = ProkerDivision::query()->create(['proker_id' => $proker->id, 'name' => 'Humas', 'slug' => 'humas']);
        ProkerUser::query()->create([
            'proker_id' => $proker->id,
            'user_id' => $coHumas->id,
            'name' => $coHumas->name,
            'nim' => '242410102020',
            'proker_division_id' => $pDiv->id,
            'level' => ProkerMemberLevel::Co,
            'status' => ProkerAssignmentStatus::Ditetapkan,
        ]);

        // CO Humas submits schedule -> Medsos notified, BPH Umum NOT notified
        $date = now()->addDays(10)->format('Y-m-d');
        $this->actingAs($coHumas)->post(route('dashboard.publications.timeline.store'), [
            'proker_id' => $proker->id,
            'channel' => 'instagram',
            'publish_date' => $date,
            'publish_time' => '09.00',
            'content_type' => 'FEED N STORY',
            'notes' => 'Selamat Tahun Baru',
        ])->assertRedirect();

        $schedule = PublicationSchedule::query()->firstOrFail();
        $this->assertTrue(PortalNotification::query()->where('user_id', $medsos->id)->where('related_type', 'publication_schedule')->exists());
        $this->assertFalse(PortalNotification::query()->where('user_id', $bphUmum->id)->where('related_type', 'publication_schedule')->exists());

        // BPH Umum can monitor (200) but CANNOT create, review, or delete (403)
        $this->actingAs($bphUmum)
            ->get(route('dashboard.publications.timeline.index'))
            ->assertOk()
            ->assertSee('Mode Pantau (BPH Umum)');

        $this->actingAs($bphUmum)
            ->patch(route('dashboard.publications.timeline.review', $schedule), ['decision' => 'approved'])
            ->assertForbidden();

        $this->actingAs($bphUmum)
            ->delete(route('dashboard.publications.timeline.destroy', $schedule))
            ->assertForbidden();

        $this->actingAs($bphUmum)
            ->post(route('dashboard.publications.timeline.store'), [
                'proker_id' => $proker->id,
                'channel' => 'instagram',
                'publish_date' => $date,
                'publish_time' => '12.00',
                'content_type' => 'STORY',
                'notes' => 'Coba BPH',
            ])
            ->assertForbidden();

        // Medsos requests revision -> CO Humas edits & resubmits -> status returns to pending
        $this->actingAs($medsos)->patch(route('dashboard.publications.timeline.review', $schedule), [
            'decision' => 'revision',
            'review_note' => 'Geser ke jam 15.00',
        ])->assertRedirect();
        $this->assertSame('revision', $schedule->fresh()->status);

        $this->actingAs($coHumas)->put(route('dashboard.publications.timeline.update', $schedule), [
            'channel' => 'instagram',
            'publish_date' => $date,
            'publish_time' => '15.00',
            'content_type' => 'FEED N STORY',
            'notes' => 'Selamat Tahun Baru',
        ])->assertRedirect();
        $this->assertSame('pending', $schedule->fresh()->status);
        $this->assertNull($schedule->fresh()->review_note);
        $this->assertSame('15.00', $schedule->fresh()->publish_time);

        // Medsos ACC schedule
        $this->actingAs($medsos)->patch(route('dashboard.publications.timeline.review', $schedule), [
            'decision' => 'approved',
        ])->assertRedirect();

        // CO Humas creates linked ticket via schedule_id
        $this->actingAs($coHumas)->post(route('dashboard.publications.store'), [
            'proker_id' => $proker->id,
            'schedule_id' => $schedule->id,
            'title' => 'Selamat Tahun Baru',
            'content_type' => 'Feed IG',
            'target_publish_at' => $date,
            'script_content' => 'Caption final tahun baru HIMATIF!',
            'submit_now' => 0,
        ])->assertRedirect();

        $ticket = PublicationTicket::query()->firstOrFail();
        $this->assertSame($ticket->id, $schedule->fresh()->ticket_id);

        // When ticket reaches ReadyToPublish, Timeline Share shows "Konten Siap Up!" & caption
        $ticket->update([
            'status' => PublicationTicketStatus::ReadyToPublish,
            'design_url' => 'https://canva.com/design/abc',
        ]);

        $this->actingAs($medsos)
            ->get(route('dashboard.publications.timeline.index'))
            ->assertOk()
            ->assertSee('Konten Siap Up!')
            ->assertSee('Lihat Caption & Desain', false)
            ->assertSee('Caption final tahun baru HIMATIF!');

        // Two-way sync: Medsos marks schedule published -> linked ReadyToPublish ticket also becomes Published
        $this->actingAs($medsos)->patch(route('dashboard.publications.timeline.review', $schedule), [
            'decision' => 'published',
        ])->assertRedirect();

        $this->assertSame(PublicationTicketStatus::Published, $ticket->fresh()->status);
    }

    public function test_co_humas_can_submit_multiple_non_consecutive_dates_in_one_request(): void
    {
        $period = Period::query()->create(['name' => 'Periode 2026/2027', 'slug' => '2026', 'is_active' => true]);
        $humasDiv = Division::query()->create(['name' => 'Hubungan Mahasiswa', 'short_name' => 'HUMAS', 'slug' => 'humas']);
        $coHumas = User::factory()->create(['role' => UserRole::Pengurus, 'is_active' => true, 'must_change_password' => false]);
        $coHumas->periods()->attach($period->id, ['division_id' => $humasDiv->id, 'position' => DivisionPosition::Anggota->value]);

        $proker = Proker::query()->create(['period_id' => $period->id, 'name' => 'IT Dev', 'slug' => 'it-dev', 'status' => true]);
        $pDiv = ProkerDivision::query()->create(['proker_id' => $proker->id, 'name' => 'Humas', 'slug' => 'humas']);
        ProkerUser::query()->create([
            'proker_id' => $proker->id,
            'user_id' => $coHumas->id,
            'name' => $coHumas->name,
            'nim' => '242410102099',
            'proker_division_id' => $pDiv->id,
            'level' => ProkerMemberLevel::Co,
            'status' => ProkerAssignmentStatus::Ditetapkan,
        ]);

        $this->actingAs($coHumas)->post(route('dashboard.publications.timeline.store'), [
            'proker_id' => $proker->id,
            'channel' => 'instagram',
            'publish_dates' => ['2026-05-12', '2026-05-15', '2026-05-17', '2026-05-15'],
            'publish_date' => '2026-05-18',
            'publish_time' => '09.00',
            'content_type' => 'STORY',
            'notes' => 'Poster Oprec IT Dev',
        ])->assertRedirect()->assertSessionHas('type', 'success');

        $dates = PublicationSchedule::query()
            ->where('proker_id', $proker->id)
            ->orderBy('publish_date')
            ->get()
            ->map(fn (PublicationSchedule $s): string => $s->publish_date->format('Y-m-d'))
            ->all();

        $this->assertSame(['2026-05-12', '2026-05-15', '2026-05-17', '2026-05-18'], $dates);
    }

    public function test_linking_ticket_to_one_schedule_auto_links_sibling_schedules_with_same_notes(): void
    {
        $period = Period::query()->create(['name' => 'Periode 2026/2027', 'slug' => '2026', 'is_active' => true]);
        $humasDiv = Division::query()->create(['name' => 'Hubungan Mahasiswa', 'short_name' => 'HUMAS', 'slug' => 'humas']);
        $coHumas = User::factory()->create(['role' => UserRole::Pengurus, 'is_active' => true, 'must_change_password' => false]);
        $coHumas->periods()->attach($period->id, ['division_id' => $humasDiv->id, 'position' => DivisionPosition::Anggota->value]);

        $proker = Proker::query()->create(['period_id' => $period->id, 'name' => 'IT Dev', 'slug' => 'it-dev', 'status' => true]);
        $pDiv = ProkerDivision::query()->create(['proker_id' => $proker->id, 'name' => 'Humas', 'slug' => 'humas']);
        ProkerUser::query()->create([
            'proker_id' => $proker->id,
            'user_id' => $coHumas->id,
            'name' => $coHumas->name,
            'nim' => '242410102088',
            'proker_division_id' => $pDiv->id,
            'level' => ProkerMemberLevel::Co,
            'status' => ProkerAssignmentStatus::Ditetapkan,
        ]);

        // 3 sibling schedules with same notes + 1 unrelated schedule
        $s1 = PublicationSchedule::query()->create([
            'proker_id' => $proker->id,
            'created_by' => $coHumas->id,
            'channel' => 'instagram',
            'publish_date' => '2026-05-12',
            'content_type' => 'STORY',
            'notes' => 'Poster Oprec IT Dev',
            'status' => 'pending',
        ]);
        $s2 = PublicationSchedule::query()->create([
            'proker_id' => $proker->id,
            'created_by' => $coHumas->id,
            'channel' => 'instagram',
            'publish_date' => '2026-05-15',
            'content_type' => 'STORY',
            'notes' => 'Poster Oprec IT Dev',
            'status' => 'pending',
        ]);
        $s3 = PublicationSchedule::query()->create([
            'proker_id' => $proker->id,
            'created_by' => $coHumas->id,
            'channel' => 'whatsapp',
            'publish_date' => '2026-05-17',
            'content_type' => 'SHARE STORY WA',
            'target_divisions' => ['HUMAS'],
            'notes' => 'poster oprec it dev',
            'status' => 'pending',
        ]);
        $other = PublicationSchedule::query()->create([
            'proker_id' => $proker->id,
            'created_by' => $coHumas->id,
            'channel' => 'instagram',
            'publish_date' => '2026-05-20',
            'content_type' => 'FEED',
            'notes' => 'Pengumuman Juara',
            'status' => 'pending',
        ]);

        // Create ticket linked to s1 -> s2 and s3 must auto-link too, while $other stays null
        $this->actingAs($coHumas)->post(route('dashboard.publications.store'), [
            'proker_id' => $proker->id,
            'schedule_id' => $s1->id,
            'title' => 'Poster Oprec IT Dev',
            'content_type' => 'Poster',
            'script_content' => 'Yuk daftar IT Dev!',
            'submit_now' => 0,
        ])->assertRedirect();

        $ticket = PublicationTicket::query()->firstOrFail();
        $this->assertSame($ticket->id, $s1->fresh()->ticket_id);
        $this->assertSame($ticket->id, $s2->fresh()->ticket_id);
        $this->assertSame($ticket->id, $s3->fresh()->ticket_id);
        $this->assertNull($other->fresh()->ticket_id);
    }
}
