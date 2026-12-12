<?php

namespace Tests\Feature;

use App\Enums\DivisionPosition;
use App\Enums\JobdeskStatus;
use App\Enums\ProkerAssignmentStatus;
use App\Enums\ProkerMemberLevel;
use App\Enums\UserRole;
use App\Models\Division;
use App\Models\Period;
use App\Models\PeriodUser;
use App\Models\Proker;
use App\Models\ProkerArchive;
use App\Models\ProkerDivision;
use App\Models\ProkerJobdesk;
use App\Models\ProkerUser;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProkerArchiveAndTransferTest extends TestCase
{
    use RefreshDatabase;

    private Period $period2025;

    private Period $period2026;

    private Proker $proker2025;

    private Proker $proker2026;

    private ProkerDivision $sieAcara;

    private User $ketupel;

    private User $outsider;

    protected function setUp(): void
    {
        parent::setUp();

        $this->period2025 = Period::query()->create([
            'name' => '2025/2026',
            'slug' => '2025',
            'is_active' => false,
        ]);

        $this->period2026 = Period::query()->create([
            'name' => '2026/2027',
            'slug' => '2026',
            'is_active' => true,
        ]);

        $divPsdm = Division::query()->create(['name' => 'PSDM', 'slug' => 'psdm']);

        $this->proker2025 = Proker::query()->create([
            'period_id' => $this->period2025->id,
            'name' => 'DIESGREET 2025',
            'slug' => 'diesgreet-2025',
            'status' => true,
        ]);

        $this->proker2026 = Proker::query()->create([
            'period_id' => $this->period2026->id,
            'name' => 'DIESGREET 2026',
            'slug' => 'diesgreet-2026',
            'status' => true,
        ]);

        $ketuaPanitia = ProkerDivision::query()->firstOrCreate(
            ['slug' => 'ketua-panitia'],
            ['name' => 'Ketua Panitia', 'is_active' => true, 'sort_order' => 0]
        );
        $this->sieAcara = ProkerDivision::query()->firstOrCreate(
            ['slug' => 'sie-acara'],
            ['name' => 'SIE. Acara', 'is_active' => true, 'sort_order' => 4]
        );

        $this->ketupel = User::factory()->create(['role' => UserRole::Pengurus, 'is_active' => true]);
        $this->outsider = User::factory()->create(['role' => UserRole::Pengurus, 'is_active' => true]);

        PeriodUser::query()->create([
            'period_id' => $this->period2026->id,
            'user_id' => $this->ketupel->id,
            'division_id' => $divPsdm->id,
            'position' => DivisionPosition::Anggota,
        ]);

        PeriodUser::query()->create([
            'period_id' => $this->period2026->id,
            'user_id' => $this->outsider->id,
            'division_id' => $divPsdm->id,
            'position' => DivisionPosition::Anggota,
        ]);

        ProkerUser::query()->create([
            'proker_id' => $this->proker2026->id,
            'user_id' => $this->ketupel->id,
            'name' => $this->ketupel->name,
            'nim' => '252410102010',
            'proker_division_id' => $ketuaPanitia->id,
            'level' => ProkerMemberLevel::BphProker,
            'status' => ProkerAssignmentStatus::Ditetapkan,
        ]);
    }

    public function test_bph_proker_can_save_core_slots_and_flexible_archives_while_outsider_is_blocked(): void
    {
        // Outsider cannot save core archives
        $this->actingAs($this->outsider)
            ->post(route('dashboard.pengurus.prokers.archives.core', $this->proker2026), [
                'slots' => ['proposal' => 'https://docs.google.com/document/d/abc123/edit'],
            ])
            ->assertForbidden();

        // Ketupel saves core archive slots
        $this->actingAs($this->ketupel)
            ->post(route('dashboard.pengurus.prokers.archives.core', $this->proker2026), [
                'slots' => [
                    'proposal' => 'https://docs.google.com/document/d/1PropDoc/edit',
                    'rab' => 'https://docs.google.com/spreadsheets/d/1RabSheet/edit',
                    'lpj' => 'https://docs.google.com/document/d/1LpjDoc/edit',
                ],
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('proker_archives', [
            'proker_id' => $this->proker2026->id,
            'slot_key' => 'proposal',
            'url' => 'https://docs.google.com/document/d/1PropDoc/edit',
        ]);

        // Ketupel adds flexible custom archive (Skrip MC)
        $this->actingAs($this->ketupel)
            ->post(route('dashboard.pengurus.prokers.archives.store', $this->proker2026), [
                'title' => 'Skrip MC & Rundown Hari-H',
                'category' => 'Acara',
                'url' => 'https://docs.google.com/document/d/1SkripMc/edit',
                'note' => 'Final revisi ke-2',
            ])
            ->assertRedirect();

        $custom = ProkerArchive::query()->whereNull('slot_key')->firstOrFail();
        $this->assertSame('Skrip MC & Rundown Hari-H', $custom->title);

        // Ketupel can delete custom archive
        $this->actingAs($this->ketupel)
            ->delete(route('dashboard.pengurus.prokers.archives.destroy', [$this->proker2026, $custom]))
            ->assertRedirect();

        $this->assertDatabaseMissing('proker_archives', ['id' => $custom->id]);
    }

    public function test_transfer_jobdesks_from_previous_period_resets_status_and_prevents_duplicates(): void
    {
        ProkerJobdesk::query()->create([
            'proker_id' => $this->proker2025->id,
            'proker_division_id' => $this->sieAcara->id,
            'section' => 'Pra-Acara',
            'title' => 'Menyusun Rundown & Skrip MC',
            'status' => JobdeskStatus::Done,
            'deadline_at' => '2025-09-01',
            'submission_url' => 'https://docs.google.com/document/d/1OldRundown2025/edit',
            'submission_note' => 'Selesai 2025',
        ]);

        ProkerArchive::query()->create([
            'proker_id' => $this->proker2025->id,
            'slot_key' => 'proposal',
            'category' => 'Kesekretariatan',
            'title' => 'Proposal Kegiatan',
            'url' => 'https://docs.google.com/document/d/1Prop2025/edit',
        ]);

        // Transfer jobdesk from DIESGREET 2025 -> DIESGREET 2026
        $this->actingAs($this->ketupel)
            ->post(route('dashboard.pengurus.prokers.jobdesks.transfer', $this->proker2026), [
                'source_proker_id' => $this->proker2025->id,
            ])
            ->assertRedirect();

        $copied = ProkerJobdesk::query()
            ->where('proker_id', $this->proker2026->id)
            ->firstOrFail();

        $this->assertSame('Menyusun Rundown & Skrip MC', $copied->title);
        $this->assertSame('Pra-Acara', $copied->section);
        $this->assertSame(JobdeskStatus::Pending, $copied->status);
        $this->assertNull($copied->submission_url);
        $this->assertNull($copied->deadline_at);

        // Running transfer a second time skips duplicates
        $this->actingAs($this->ketupel)
            ->post(route('dashboard.pengurus.prokers.jobdesks.transfer', $this->proker2026), [
                'source_proker_id' => $this->proker2025->id,
            ])
            ->assertRedirect();

        $this->assertSame(1, ProkerJobdesk::query()->where('proker_id', $this->proker2026->id)->count());

        // Previous-year reference links appear inside Kelola Proker edit view
        $this->actingAs($this->ketupel)
            ->get(route('dashboard.pengurus.prokers.edit', $this->proker2026))
            ->assertOk()
            ->assertSee('Referensi 1–2 Tahun Terakhir')
            ->assertSee('DIESGREET 2025')
            ->assertSee('https://docs.google.com/document/d/1OldRundown2025/edit');

        // Opsi B: Outsider NOT in DIESGREET is blocked from DIESGREET 2025 archive (403)
        $this->actingAs($this->outsider)
            ->get(route('dashboard.archives.bank.show', $this->proker2025))
            ->assertForbidden();

        // Ketupel of DIESGREET 2026 CAN browse DIESGREET 2025 archive read-only
        $this->actingAs($this->ketupel)
            ->get(route('dashboard.archives.bank.index'))
            ->assertOk()
            ->assertSee('DIESGREET 2025');

        $this->actingAs($this->ketupel)
            ->get(route('dashboard.archives.bank.show', $this->proker2025))
            ->assertOk()
            ->assertSee('Menyusun Rundown &amp; Skrip MC', false)
            ->assertSee('https://docs.google.com/document/d/1Prop2025/edit');
    }
}
