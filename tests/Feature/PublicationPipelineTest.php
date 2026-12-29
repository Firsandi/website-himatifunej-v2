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
use App\Models\Proker;
use App\Models\ProkerDivision;
use App\Models\ProkerUser;
use App\Models\PublicationTicket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicationPipelineTest extends TestCase
{
    use RefreshDatabase;

    private Period $period;

    private Proker $proker;

    private User $humasUser;

    private User $medsosUser;

    private User $pddUser;

    private User $medfoUser;

    private User $ketupelUser;

    private User $bphUmumUser;

    private User $outsiderUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->period = Period::query()->create([
            'name' => '2026/2027',
            'slug' => '2026-2027',
            'is_active' => true,
        ]);

        $divMedsos = Division::query()->create(['name' => 'Media Sosial', 'slug' => 'media-sosial']);
        $divMedfo = Division::query()->create(['name' => 'Media Informasi', 'slug' => 'media-informasi']);
        $divBph = Division::query()->create(['name' => 'Badan Pengurus Harian', 'slug' => 'bph']);
        $divPsdm = Division::query()->create(['name' => 'PSDM', 'slug' => 'psdm']);

        $this->proker = Proker::query()->create([
            'period_id' => $this->period->id,
            'name' => 'DIESGREET 2026',
            'slug' => 'diesgreet-2026',
            'description' => 'Dies Natalis & Meet and Greet',
            'status' => true,
        ]);

        $sieHumas = ProkerDivision::query()->firstOrCreate(
            ['slug' => 'sie-humas'],
            ['name' => 'SIE. Humas', 'is_active' => true, 'sort_order' => 1]
        );
        $siePdd = ProkerDivision::query()->firstOrCreate(
            ['slug' => 'sie-pdd'],
            ['name' => 'SIE. PDD', 'is_active' => true, 'sort_order' => 2]
        );
        $ketuaPanitia = ProkerDivision::query()->firstOrCreate(
            ['slug' => 'ketua-panitia'],
            ['name' => 'Ketua Panitia', 'is_active' => true, 'sort_order' => 0]
        );

        $this->humasUser = $this->makePengurus($divPsdm, DivisionPosition::Anggota);
        $this->medsosUser = $this->makePengurus($divMedsos, DivisionPosition::Anggota);
        $this->pddUser = $this->makePengurus($divPsdm, DivisionPosition::Anggota);
        $this->medfoUser = $this->makePengurus($divMedfo, DivisionPosition::Anggota);
        $this->ketupelUser = $this->makePengurus($divPsdm, DivisionPosition::Anggota);
        $this->bphUmumUser = $this->makePengurus($divBph, DivisionPosition::KetuaUmum);
        $this->outsiderUser = $this->makePengurus($divPsdm, DivisionPosition::Anggota);

        ProkerUser::query()->create([
            'proker_id' => $this->proker->id,
            'user_id' => $this->humasUser->id,
            'name' => $this->humasUser->name,
            'nim' => '242410102001',
            'proker_division_id' => $sieHumas->id,
            'level' => ProkerMemberLevel::Co,
            'status' => ProkerAssignmentStatus::Ditetapkan,
        ]);

        ProkerUser::query()->create([
            'proker_id' => $this->proker->id,
            'user_id' => $this->pddUser->id,
            'name' => $this->pddUser->name,
            'nim' => '242410102002',
            'proker_division_id' => $siePdd->id,
            'level' => ProkerMemberLevel::Co,
            'status' => ProkerAssignmentStatus::Ditetapkan,
        ]);

        ProkerUser::query()->create([
            'proker_id' => $this->proker->id,
            'user_id' => $this->ketupelUser->id,
            'name' => $this->ketupelUser->name,
            'nim' => '242410102003',
            'proker_division_id' => $ketuaPanitia->id,
            'level' => ProkerMemberLevel::BphProker,
            'status' => ProkerAssignmentStatus::Ditetapkan,
        ]);
    }

    private function makePengurus(Division $division, DivisionPosition $position): User
    {
        $user = User::factory()->create(['role' => UserRole::Pengurus]);

        PeriodUser::query()->create([
            'period_id' => $this->period->id,
            'user_id' => $user->id,
            'division_id' => $division->id,
            'position' => $position,
        ]);

        return $user;
    }

    public function test_full_end_to_end_publication_approval_pipeline(): void
    {
        // 1. Humas creates ticket & submits script directly to Medsos
        $this->actingAs($this->humasUser)
            ->post(route('dashboard.publications.store'), [
                'proker_id' => $this->proker->id,
                'title' => 'Teaser Open Registration DIESGREET',
                'content_type' => 'Feed IG',
                'target_publish_at' => '2026-12-20',
                'script_content' => 'Halo warga TI! Oprec DIESGREET segera dibuka!',
                'script_url' => 'https://docs.google.com/document/d/1AbCdEfGhIjKlMnOpQrStUvWxYz/edit',
                'submit_now' => '1',
            ])
            ->assertRedirect();

        $ticket = PublicationTicket::query()->firstOrFail();
        $this->assertSame(PublicationTicketStatus::ReviewMedsos, $ticket->status);
        $this->assertSame('Google Docs', $ticket->scriptPlatform()['label']);

        // 2. Medsos approves script -> Design PDD
        $this->actingAs($this->medsosUser)
            ->post(route('dashboard.publications.review', $ticket), [
                'decision' => 'approve',
                'note' => 'Caption sudah sesuai tone HIMATIF.',
            ])
            ->assertRedirect();

        $ticket->refresh();
        $this->assertSame(PublicationTicketStatus::DesignPdd, $ticket->status);

        // 3. PDD submits Canva design link -> Review Medfo
        $this->actingAs($this->pddUser)
            ->post(route('dashboard.publications.submit-design', $ticket), [
                'design_url' => 'https://www.canva.com/design/DAG12345/view',
                'design_note' => 'Slide 1-4 sudah jadi.',
            ])
            ->assertRedirect();

        $ticket->refresh();
        $this->assertSame(PublicationTicketStatus::ReviewMedfo, $ticket->status);
        $this->assertSame('Desain Canva', $ticket->designPlatform()['label']);

        // 4. Medfo approves visual -> Review Ketupel
        $this->actingAs($this->medfoUser)
            ->post(route('dashboard.publications.review', $ticket), [
                'decision' => 'approve',
                'note' => 'Warna dan tipografi lolos brand guideline.',
            ])
            ->assertRedirect();

        $ticket->refresh();
        $this->assertSame(PublicationTicketStatus::ReviewKetupel, $ticket->status);

        // 5. Ketupel (BPH Proker) submits design to BPH Umum (does not ACC, only submits)
        $this->actingAs($this->ketupelUser)
            ->post(route('dashboard.publications.submit-bph', $ticket), [
                'note' => 'Mohon ACC final dari BPH Umum.',
            ])
            ->assertRedirect();

        $ticket->refresh();
        $this->assertSame(PublicationTicketStatus::ReviewBph, $ticket->status);

        // 6. BPH Umum gives final ACC -> Ready to Publish
        $this->actingAs($this->bphUmumUser)
            ->post(route('dashboard.publications.review', $ticket), [
                'decision' => 'approve',
                'note' => 'ACC gas naik!',
            ])
            ->assertRedirect();

        $ticket->refresh();
        $this->assertSame(PublicationTicketStatus::ReadyToPublish, $ticket->status);

        // 7. PDD marks published with Instagram URL -> Published
        $this->actingAs($this->pddUser)
            ->post(route('dashboard.publications.publish', $ticket), [
                'published_url' => 'https://www.instagram.com/p/ABC123XYZ/',
                'note' => 'Sudah tayang di @himatifunej.',
            ])
            ->assertRedirect();

        $ticket->refresh();
        $this->assertSame(PublicationTicketStatus::Published, $ticket->status);
        $this->assertNotNull($ticket->published_at);
        $this->assertSame('https://www.instagram.com/p/ABC123XYZ/', $ticket->published_url);
        $this->assertCount(7, $ticket->logs);
    }

    public function test_revision_loops_require_note_and_return_to_correct_actor(): void
    {
        $ticket = PublicationTicket::query()->create([
            'proker_id' => $this->proker->id,
            'created_by' => $this->humasUser->id,
            'title' => 'Poster Lomba',
            'content_type' => 'Poster',
            'status' => PublicationTicketStatus::ReviewMedsos,
            'script_content' => 'Draft caption awal',
        ]);

        // Revise without note should fail validation
        $this->actingAs($this->medsosUser)
            ->post(route('dashboard.publications.review', $ticket), [
                'decision' => 'revise',
                'note' => '',
            ])
            ->assertSessionHasErrors('publication');

        $this->assertSame(PublicationTicketStatus::ReviewMedsos, $ticket->fresh()->status);

        // Medsos revises with note -> RevisionScript
        $this->actingAs($this->medsosUser)
            ->post(route('dashboard.publications.review', $ticket), [
                'decision' => 'revise',
                'note' => 'Tambahkan hashtag resmi HIMATIF.',
            ])
            ->assertRedirect();

        $this->assertSame(PublicationTicketStatus::RevisionScript, $ticket->fresh()->status);

        // Humas resubmits script -> back to ReviewMedsos
        $this->actingAs($this->humasUser)
            ->post(route('dashboard.publications.submit-script', $ticket), [
                'script_content' => 'Draft caption revisi #HIMATIFUNEJ',
            ])
            ->assertRedirect();

        $this->assertSame(PublicationTicketStatus::ReviewMedsos, $ticket->fresh()->status);

        // Jump to ReviewMedfo and test design revision loop
        $ticket->update(['status' => PublicationTicketStatus::ReviewMedfo]);

        $this->actingAs($this->medfoUser)
            ->post(route('dashboard.publications.review', $ticket), [
                'decision' => 'revise',
                'note' => 'Logo himpunan terlalu mepet tepi.',
            ])
            ->assertRedirect();

        $this->assertSame(PublicationTicketStatus::RevisionDesign, $ticket->fresh()->status);

        $this->actingAs($this->pddUser)
            ->post(route('dashboard.publications.submit-design', $ticket), [
                'design_url' => 'https://drive.google.com/file/d/1ZxYvWuTsRqPoNmLkJiHgFeDcBa/view',
                'design_note' => 'Margin logo sudah diperbaiki.',
            ])
            ->assertRedirect();

        $this->assertSame(PublicationTicketStatus::ReviewMedfo, $ticket->fresh()->status);
    }

    public function test_strict_stage_authorization_blocks_unauthorized_actors(): void
    {
        // Outsider cannot create ticket for proker they are not part of
        $this->actingAs($this->outsiderUser)
            ->post(route('dashboard.publications.store'), [
                'proker_id' => $this->proker->id,
                'title' => 'Unauthorized Ticket',
                'content_type' => 'Story',
            ])
            ->assertForbidden();

        $ticket = PublicationTicket::query()->create([
            'proker_id' => $this->proker->id,
            'created_by' => $this->humasUser->id,
            'title' => 'Konten Resmi',
            'content_type' => 'Feed IG',
            'status' => PublicationTicketStatus::ReviewMedsos,
            'script_content' => 'Isi caption',
        ]);

        // Medfo & Humas cannot review Medsos stage
        $this->actingAs($this->medfoUser)
            ->post(route('dashboard.publications.review', $ticket), ['decision' => 'approve'])
            ->assertForbidden();

        $this->actingAs($this->humasUser)
            ->post(route('dashboard.publications.review', $ticket), ['decision' => 'approve'])
            ->assertForbidden();

        // At DesignPdd stage, Humas cannot submit design
        $ticket->update(['status' => PublicationTicketStatus::DesignPdd]);
        $this->actingAs($this->humasUser)
            ->post(route('dashboard.publications.submit-design', $ticket), [
                'design_url' => 'https://www.canva.com/design/abc/view',
            ])
            ->assertForbidden();

        // At ReviewMedfo stage, Medsos cannot approve
        $ticket->update(['status' => PublicationTicketStatus::ReviewMedfo]);
        $this->actingAs($this->medsosUser)
            ->post(route('dashboard.publications.review', $ticket), ['decision' => 'approve'])
            ->assertForbidden();

        // At ReviewBph stage, Ketupel cannot give final BPH Umum ACC
        $ticket->update(['status' => PublicationTicketStatus::ReviewBph]);
        $this->actingAs($this->ketupelUser)
            ->post(route('dashboard.publications.review', $ticket), ['decision' => 'approve'])
            ->assertForbidden();
    }

    public function test_index_renders_and_action_scope_filters_per_actor(): void
    {
        PublicationTicket::query()->create([
            'proker_id' => $this->proker->id,
            'created_by' => $this->humasUser->id,
            'title' => 'Tiket Menunggu Medsos',
            'content_type' => 'Feed IG',
            'status' => PublicationTicketStatus::ReviewMedsos,
            'script_content' => 'Caption test',
        ]);

        // Medsos sees it in scope=action
        $this->actingAs($this->medsosUser)
            ->get(route('dashboard.publications.index', ['scope' => 'action']))
            ->assertOk()
            ->assertSee('Tiket Menunggu Medsos');

        // Medfo does NOT see it in scope=action
        $this->actingAs($this->medfoUser)
            ->get(route('dashboard.publications.index', ['scope' => 'action']))
            ->assertOk()
            ->assertDontSee('Tiket Menunggu Medsos');
    }

    public function test_stakeholders_can_comment_and_reply_in_threaded_discussion_with_notifications(): void
    {
        $ticket = PublicationTicket::query()->create([
            'proker_id' => $this->proker->id,
            'created_by' => $this->humasUser->id,
            'title' => 'Poster Diskusi Interaktif',
            'content_type' => 'Poster',
            'status' => PublicationTicketStatus::ReviewMedsos,
            'script_content' => 'Caption awal',
        ]);

        // 1. CO Humas posts a comment -> Medsos notified
        $this->actingAs($this->humasUser)
            ->post(route('dashboard.publications.comment', $ticket), [
                'note' => 'Kak Medsos, apakah hashtag acaranya sudah sesuai?',
            ])
            ->assertRedirect()
            ->assertSessionHas('open_discussion', $ticket->id);

        $firstComment = $ticket->logs()->where('action', 'comment')->firstOrFail();
        $this->assertNull($firstComment->parent_id);
        $this->assertDatabaseHas('portal_notifications', [
            'user_id' => $this->medsosUser->id,
            'type' => 'publication_comment',
            'related_id' => $ticket->id,
        ]);

        // 2. Medsos replies to CO Humas's comment -> parent_id set & CO Humas notified
        $this->actingAs($this->medsosUser)
            ->post(route('dashboard.publications.comment', $ticket), [
                'parent_id' => $firstComment->id,
                'note' => 'Sudah pas kak, tinggal tambahkan tanggal tutup pendaftaran ya.',
            ])
            ->assertRedirect()
            ->assertSessionHas('open_discussion', $ticket->id);

        $reply = $ticket->logs()->where('parent_id', $firstComment->id)->firstOrFail();
        $this->assertSame($this->medsosUser->id, $reply->user_id);
        $this->assertDatabaseHas('portal_notifications', [
            'user_id' => $this->humasUser->id,
            'type' => 'publication_comment',
            'related_id' => $ticket->id,
        ]);

        // 3. Index renders threaded reply quote
        $this->actingAs($this->humasUser)
            ->get(route('dashboard.publications.index'))
            ->assertOk()
            ->assertSee('Diskusi & Riwayat', false)
            ->assertSee('Membalas '.$this->humasUser->name)
            ->assertSee('Sudah pas kak, tinggal tambahkan tanggal tutup pendaftaran ya.');

        // 4. Unauthorized regular member (non-CO) cannot comment
        $regularUser = User::factory()->create([
            'role' => UserRole::Pengurus,
            'is_active' => true,
            'must_change_password' => false,
        ]);
        $this->actingAs($regularUser)
            ->post(route('dashboard.publications.comment', $ticket), [
                'note' => 'Komentar ilegal',
            ])
            ->assertForbidden();
    }

    public function test_bph_inti_acc_and_rollback_while_bph_umum_gives_feedback_and_react_aman(): void
    {
        $divPsdm = Division::query()->where('slug', 'psdm')->firstOrFail();
        $kadivBphUmum = $this->makePengurus($divPsdm, DivisionPosition::KepalaDivisi);

        $ticket = PublicationTicket::query()->create([
            'proker_id' => $this->proker->id,
            'created_by' => $this->humasUser->id,
            'title' => 'Pamflet Seminar Nasional',
            'content_type' => 'Pamflet',
            'status' => PublicationTicketStatus::ReviewBph,
            'design_url' => 'https://www.canva.com/design/DAG999/view',
        ]);

        // 1. BPH Umum non-Inti (Kadiv) CANNOT give final ACC at ReviewBph (403)
        $this->actingAs($kadivBphUmum)
            ->post(route('dashboard.publications.review', $ticket), [
                'decision' => 'approve',
                'note' => 'Coba ACC sebagai Kadiv',
            ])
            ->assertForbidden();

        $this->assertSame(PublicationTicketStatus::ReviewBph, $ticket->fresh()->status);

        // 2. BPH Umum non-Inti CAN react "Aman" (JSON toggle) and send feedback comment
        $this->actingAs($kadivBphUmum)
            ->postJson(route('dashboard.publications.react', $ticket))
            ->assertOk()
            ->assertJson([
                'reacted' => true,
                'count' => 1,
                'users' => [$kadivBphUmum->name],
            ]);

        $this->actingAs($kadivBphUmum)
            ->post(route('dashboard.publications.comment', $ticket), [
                'note' => 'Secara konten aman, mohon cek ulang tanggal di pojok kanan bawah.',
            ])
            ->assertRedirect();

        // Non-BPH (CO PDD) CANNOT react Aman (403)
        $this->actingAs($this->pddUser)
            ->postJson(route('dashboard.publications.react', $ticket))
            ->assertForbidden();

        // 3. BPH Inti (Ketua Umum) gives final ACC -> ReadyToPublish
        $this->actingAs($this->bphUmumUser)
            ->post(route('dashboard.publications.review', $ticket), [
                'decision' => 'approve',
                'note' => 'ACC Final BPH Inti.',
            ])
            ->assertRedirect();

        $this->assertSame(PublicationTicketStatus::ReadyToPublish, $ticket->fresh()->status);

        // 4. BPH Umum non-Inti CANNOT rollback ACC (403)
        $this->actingAs($kadivBphUmum)
            ->post(route('dashboard.publications.rollback', $ticket), [
                'target' => PublicationTicketStatus::ReviewBph->value,
                'note' => 'Coba rollback sebagai Kadiv',
            ])
            ->assertForbidden();

        // 5. BPH Inti CAN rollback ACC -> back to RevisionDesign & resets stale Aman reactions
        $this->actingAs($this->bphUmumUser)
            ->post(route('dashboard.publications.rollback', $ticket), [
                'target' => PublicationTicketStatus::RevisionDesign->value,
                'note' => 'Ternyata ada typo tanggal setelah konsultasi BPH Umum.',
            ])
            ->assertRedirect();

        $ticket->refresh();
        $this->assertSame(PublicationTicketStatus::RevisionDesign, $ticket->status);
        $this->assertDatabaseMissing('publication_ticket_reactions', [
            'publication_ticket_id' => $ticket->id,
        ]);
        $this->assertDatabaseHas('publication_ticket_logs', [
            'publication_ticket_id' => $ticket->id,
            'action' => 'rollback_bph',
            'from_status' => PublicationTicketStatus::ReadyToPublish->value,
            'to_status' => PublicationTicketStatus::RevisionDesign->value,
        ]);
    }

    public function test_pemtek_pengurus_sees_data_nim_tab_in_layanan_section_bar(): void
    {
        $divPemtek = Division::query()->firstOrCreate(
            ['slug' => 'pengembangan-teknologi'],
            ['name' => 'Pengembangan Teknologi']
        );
        $pemtek = $this->makePengurus($divPemtek, DivisionPosition::Anggota);

        $this->actingAs($pemtek)
            ->get(route('dashboard.admin.nim-records.index'))
            ->assertOk()
            ->assertSee('Short URL')
            ->assertSee(route('dashboard.admin.nim-records.index'));
    }
}
