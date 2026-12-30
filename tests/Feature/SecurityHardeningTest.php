<?php

namespace Tests\Feature;

use App\Enums\DivisionPosition;
use App\Enums\JobdeskStatus;
use App\Enums\ProkerAssignmentStatus;
use App\Enums\ProkerMemberLevel;
use App\Enums\PublicationTicketStatus;
use App\Enums\StudentStatus;
use App\Enums\UserRole;
use App\Enums\VotingMode;
use App\Mail\CertificateMail;
use App\Models\Category;
use App\Models\Certificate;
use App\Models\CustomForm;
use App\Models\Division;
use App\Models\Election;
use App\Models\ElectionKiosk;
use App\Models\IthingsOrder;
use App\Models\NimRecord;
use App\Models\Period;
use App\Models\PeriodUser;
use App\Models\PortalNotification;
use App\Models\Post;
use App\Models\Proker;
use App\Models\ProkerDivision;
use App\Models\ProkerJobdesk;
use App\Models\ProkerUser;
use App\Models\PublicationTicket;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    private Period $activePeriod;

    private Division $divPemtek;

    private Division $divPsdm;

    protected function setUp(): void
    {
        parent::setUp();

        $this->activePeriod = Period::query()->create([
            'name' => 'Periode 2026/2027',
            'slug' => '2026-2027',
            'is_active' => true,
        ]);

        $this->divPemtek = Division::query()->create([
            'name' => 'Pengembangan Teknologi',
            'short_name' => 'PEMTEK',
            'slug' => 'pengembangan-teknologi',
            'sort_order' => 1,
        ]);

        $this->divPsdm = Division::query()->create([
            'name' => 'Pengembangan Sumber Daya Manusia',
            'short_name' => 'PSDM',
            'slug' => 'psdm',
            'sort_order' => 2,
        ]);
    }

    private function createPemtekUser(DivisionPosition $position = DivisionPosition::KepalaSubdivisi): User
    {
        $user = User::factory()->create([
            'role' => UserRole::Pengurus,
            'nim' => '242410102001',
            'email' => '242410102001@mail.unej.ac.id',
            'is_active' => true,
        ]);

        PeriodUser::query()->create([
            'period_id' => $this->activePeriod->id,
            'user_id' => $user->id,
            'division_id' => $this->divPemtek->id,
            'position' => $position,
        ]);

        return $user;
    }

    public function test_pemtek_cannot_create_promote_edit_or_toggle_break_glass_admin(): void
    {
        $admin = User::factory()->create([
            'role' => UserRole::Admin,
            'name' => 'Emergency Admin',
            'email' => 'admin@himatif.test',
            'is_active' => true,
        ]);
        $pemtek = $this->createPemtekUser();
        $targetPengurus = User::factory()->create([
            'role' => UserRole::Pengurus,
            'name' => 'Pengurus Biasa',
            'email' => '242410102002@mail.unej.ac.id',
            'is_active' => true,
        ]);

        // Admin is hidden from users.index
        $this->actingAs($pemtek)
            ->get(route('dashboard.admin.users.index'))
            ->assertOk()
            ->assertDontSee('Emergency Admin')
            ->assertSee('Pengurus Biasa');

        // Cannot create admin
        $this->actingAs($pemtek)
            ->post(route('dashboard.admin.users.store'), [
                'name' => 'Fake Admin',
                'email' => 'fakeadmin@mail.unej.ac.id',
                'password' => 'SecretPass123',
                'role' => 'admin',
            ])
            ->assertForbidden();

        // Cannot promote pengurus to admin
        $this->actingAs($pemtek)
            ->put(route('dashboard.admin.users.update', $targetPengurus), [
                'name' => $targetPengurus->name,
                'email' => $targetPengurus->email,
                'role' => 'admin',
                'is_active' => true,
            ])
            ->assertForbidden();

        // Cannot edit, update, or toggle break-glass admin
        $this->actingAs($pemtek)->get(route('dashboard.admin.users.edit', $admin))->assertForbidden();
        $this->actingAs($pemtek)->put(route('dashboard.admin.users.update', $admin), [
            'name' => 'Hacked Admin',
            'email' => $admin->email,
            'password' => 'NewPass123',
            'is_active' => true,
        ])->assertForbidden();
        $this->actingAs($pemtek)->post(route('dashboard.admin.users.toggle-status', $admin))->assertForbidden();

        // Cannot deactivate self
        $this->actingAs($pemtek)
            ->post(route('dashboard.admin.users.toggle-status', $pemtek))
            ->assertRedirect();
        $this->assertTrue($pemtek->fresh()->is_active);
    }

    public function test_html_sanitizer_strips_xss_in_posts_prokers_and_site_settings(): void
    {
        $pemtek = $this->createPemtekUser();
        $category = Category::query()->create(['name' => 'Berita', 'slug' => 'berita']);

        // Post body XSS
        $this->actingAs($pemtek)->post(route('dashboard.admin.posts.store'), [
            'title' => 'Artikel Uji Keamanan',
            'category_id' => $category->id,
            'status' => 1,
            'body' => '<p>Halo <strong>Dunia</strong></p><script>alert(1)</script><img src="x" onerror="alert(2)"><a href="javascript:alert(3)">Klik</a>',
        ])->assertRedirect();

        $post = Post::query()->where('title', 'Artikel Uji Keamanan')->firstOrFail();
        $this->assertStringNotContainsString('<script', $post->body);
        $this->assertStringNotContainsString('onerror', $post->body);
        $this->assertStringNotContainsString('javascript:', $post->body);
        $this->assertStringContainsString('<strong>Dunia</strong>', $post->body);

        // Proker description XSS + invalid javascript: link
        $proker = Proker::query()->create([
            'name' => 'Workshop Keamanan',
            'slug' => 'workshop-keamanan',
            'period_id' => $this->activePeriod->id,
            'division_id' => $this->divPemtek->id,
            'status' => true,
        ]);

        $this->actingAs($pemtek)->put(route('dashboard.pengurus.prokers.update', $proker), [
            'description' => '<p>Deskripsi aman</p><svg onload="alert(1)"></svg>',
            'link_instagram' => 'javascript:alert(1)',
        ])->assertSessionHasErrors('link_instagram');

        $this->actingAs($pemtek)->put(route('dashboard.pengurus.prokers.update', $proker), [
            'description' => '<p>Deskripsi aman</p><script>alert(1)</script>',
            'link_instagram' => 'https://instagram.com/himatifunej',
        ])->assertRedirect();

        $proker->refresh();
        $this->assertStringNotContainsString('<script', (string) $proker->description);
        $this->assertStringContainsString('Deskripsi aman', (string) $proker->description);

        // SiteSetting XSS
        $setting = SiteSetting::query()->create([
            'group' => 'tentang',
            'key' => 'vision_mission',
            'label' => 'Visi Misi',
            'data' => ['4-mission_text2' => ['content' => '<p>Misi</p>']],
        ]);

        $this->actingAs($pemtek)->put(route('dashboard.admin.site-settings.update', $setting), [
            'label' => 'Visi Misi',
            'data_json' => json_encode(['4-mission_text2' => ['content' => '<p>Misi Baru</p><script>alert(9)</script>']]),
        ])->assertRedirect();

        $setting->refresh();
        $this->assertStringNotContainsString('<script', $setting->data['4-mission_text2']['content']);
        $this->assertStringContainsString('Misi Baru', $setting->data['4-mission_text2']['content']);
    }

    public function test_inactive_user_is_blocked_from_gate_protected_and_auth_routes(): void
    {
        $pemtek = $this->createPemtekUser();
        $pemtek->update(['is_active' => false]);

        $this->actingAs($pemtek)
            ->get(route('dashboard.admin.users.index'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_must_change_password_forces_onboarding_redirect(): void
    {
        $pengurus = User::factory()->create([
            'role' => UserRole::Pengurus,
            'is_active' => true,
            'must_change_password' => true,
        ]);

        $this->actingAs($pengurus)
            ->get(route('dashboard.pengurus.index'))
            ->assertRedirect(route('dashboard.onboarding.show'));
    }

    public function test_expired_password_reset_token_is_rejected_and_valid_reset_rotates_remember_token(): void
    {
        $user = User::factory()->create([
            'role' => UserRole::Pengurus,
            'nim' => '242410102050',
            'email' => '242410102050@mail.unej.ac.id',
            'is_active' => true,
            'remember_token' => 'old-remember-token',
        ]);

        // Expired token (90 minutes ago)
        $expiredPlain = str_repeat('a', 64);
        DB::table('password_reset_tokens')->insert([
            'email' => $user->email,
            'token' => Hash::make($expiredPlain),
            'created_at' => now()->subMinutes(90),
        ]);

        $this->post(route('password.update'), [
            'token' => $expiredPlain,
            'email' => $user->email,
            'password' => 'StrongPass123',
            'password_confirmation' => 'StrongPass123',
        ])->assertSessionHasErrors('email');

        // Valid fresh token
        $validPlain = str_repeat('b', 64);
        DB::table('password_reset_tokens')->insert([
            'email' => $user->email,
            'token' => Hash::make($validPlain),
            'created_at' => now()->subMinutes(5),
        ]);

        $this->post(route('password.update'), [
            'token' => $validPlain,
            'email' => $user->email,
            'password' => 'StrongPass123',
            'password_confirmation' => 'StrongPass123',
        ])->assertRedirect(route('login'));

        $user->refresh();
        $this->assertNotSame('old-remember-token', $user->remember_token);
        $this->assertTrue(Hash::check('StrongPass123', $user->password));
    }

    public function test_pemilu_form_blocks_non_pemilu_bph_linking_and_blocks_voter_mode_overwrite(): void
    {
        $election = Election::query()->create([
            'year' => 2027,
            'theme' => 'Pemilu 2027',
            'campaign_start_at' => now()->subDay(),
            'voting_start_at' => now()->addDay(),
            'voting_end_at' => now()->addDays(2),
            'is_active' => true,
        ]);

        $nonPemiluProker = Proker::query()->create([
            'name' => 'Seminar Nasional',
            'slug' => 'seminar-nasional',
            'period_id' => $this->activePeriod->id,
            'division_id' => $this->divPsdm->id,
            'status' => true,
        ]);

        $bphDiv = ProkerDivision::query()->firstOrCreate(
            ['slug' => 'ketua-panitia'],
            [
                'name' => 'Ketua Panitia',
                'is_bph_proker' => true,
                'is_active' => true,
            ]
        );

        $nonPemiluBph = User::factory()->create([
            'role' => UserRole::Pengurus,
            'is_active' => true,
        ]);

        ProkerUser::query()->create([
            'proker_id' => $nonPemiluProker->id,
            'user_id' => $nonPemiluBph->id,
            'proker_division_id' => $bphDiv->id,
            'level' => ProkerMemberLevel::BphProker,
            'status' => ProkerAssignmentStatus::Ditetapkan,
            'name' => $nonPemiluBph->name,
            'nim' => '242410102077',
        ]);

        // 5A: Non-Pemilu BPH Proker cannot link form to election_id
        $this->actingAs($nonPemiluBph)->post(route('dashboard.admin.forms.store'), [
            'proker_id' => $nonPemiluProker->id,
            'election_id' => $election->id,
            'title' => 'Form Ilegal Pemilu',
            'fields_json' => json_encode([
                ['label' => 'NIM', 'type' => 'short_text', 'election_role' => 'nim', 'is_required' => true],
                ['label' => 'Mode', 'type' => 'radio', 'election_role' => 'voting_mode', 'options' => ['Online', 'Offline'], 'is_required' => true],
            ]),
        ])->assertForbidden();

        // 5B: Public form cannot overwrite an already-registered voter's voting_mode
        NimRecord::query()->create([
            'nim' => '242410102088',
            'name' => 'Mahasiswa Asli',
            'angkatan' => '2024',
            'status' => StudentStatus::Aktif,
        ]);

        $form = CustomForm::query()->create([
            'election_id' => $election->id,
            'title' => 'Konfirmasi Mode Pemilu 2027',
            'slug' => 'mode-pemilu-2027',
            'is_active' => true,
        ]);

        $nimField = $form->fields()->create([
            'label' => 'NIM',
            'type' => 'short_text',
            'election_role' => 'nim',
            'is_required' => true,
            'sort_order' => 0,
        ]);
        $modeField = $form->fields()->create([
            'label' => 'Mode',
            'type' => 'radio',
            'election_role' => 'voting_mode',
            'options' => ['Online', 'Offline'],
            'is_required' => true,
            'sort_order' => 1,
        ]);

        // First submission succeeds (Offline)
        $this->post(route('frontpage.forms.submit', $form->slug), [
            'field_'.$nimField->id => '242410102088',
            'field_'.$modeField->id => 'Offline',
        ])->assertSessionHas('submitted', true);

        // Second submission by someone else attempting to flip to Online is rejected
        $this->post(route('frontpage.forms.submit', $form->slug), [
            'field_'.$nimField->id => '242410102088',
            'field_'.$modeField->id => 'Online',
        ])->assertSessionHas('error');

        $this->assertDatabaseHas('election_voters', [
            'election_id' => $election->id,
            'nim' => '242410102088',
            'voting_mode' => VotingMode::Offline->value,
        ]);
    }

    public function test_proker_policy_scopes_division_access_to_same_period(): void
    {
        $oldPeriod = Period::query()->create([
            'name' => 'Periode 2025/2026',
            'slug' => '2025-2026',
            'is_active' => false,
        ]);

        $formerMember = User::factory()->create([
            'role' => UserRole::Pengurus,
            'is_active' => true,
        ]);

        PeriodUser::query()->create([
            'period_id' => $oldPeriod->id,
            'user_id' => $formerMember->id,
            'division_id' => $this->divPsdm->id,
            'position' => DivisionPosition::Anggota,
        ]);

        $newProker = Proker::query()->create([
            'name' => 'Proker Baru PSDM',
            'slug' => 'proker-baru-psdm',
            'period_id' => $this->activePeriod->id,
            'division_id' => $this->divPsdm->id,
            'status' => true,
        ]);

        $this->assertFalse($formerMember->can('view', $newProker));
        $this->assertFalse($formerMember->can('update', $newProker));
    }

    public function test_custom_form_slug_normalizes_before_unique_check_and_destroy_cleans_files(): void
    {
        Storage::fake('public');
        Storage::fake('local');
        $pemtek = $this->createPemtekUser();

        $form = CustomForm::query()->create([
            'title' => 'Form Pendaftaran',
            'slug' => 'daftar-event',
            'is_active' => true,
        ]);
        $fileField = $form->fields()->create([
            'label' => 'Lampiran',
            'type' => 'file',
            'is_required' => true,
            'sort_order' => 0,
        ]);

        // Duplicate slug with uppercase/underscore must fail validation cleanly (302 with error, not 500)
        $this->actingAs($pemtek)->post(route('dashboard.admin.forms.store'), [
            'title' => 'Form Duplikat',
            'slug' => 'Daftar_Event',
            'fields_json' => json_encode([
                ['label' => 'Nama', 'type' => 'short_text', 'is_required' => true],
            ]),
        ])->assertSessionHasErrors('slug');

        // Upload a file via public submit -> stored on private 'local' disk, deleted when form is deleted
        $this->post(route('frontpage.forms.submit', $form->slug), [
            'field_'.$fileField->id => UploadedFile::fake()->create('ktm.pdf', 100, 'application/pdf'),
        ])->assertSessionHas('submitted', true);

        $storedPath = $form->submissions()->firstOrFail()->answers()->firstOrFail()->file_path;
        Storage::disk('local')->assertExists($storedPath);
        Storage::disk('public')->assertMissing($storedPath);

        $this->actingAs($pemtek)
            ->delete(route('dashboard.admin.forms.destroy', $form))
            ->assertRedirect(route('dashboard.admin.forms.index'));

        Storage::disk('local')->assertMissing($storedPath);
        Storage::disk('public')->assertMissing($storedPath);
    }

    public function test_security_headers_are_present_on_web_responses(): void
    {
        $response = $this->get(route('login'));

        $response->assertOk()
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }

    public function test_jobdesk_rejects_division_belonging_to_different_proker(): void
    {
        $pemtek = $this->createPemtekUser();
        $prokerA = Proker::query()->create([
            'name' => 'Proker A',
            'slug' => 'proker-a',
            'period_id' => $this->activePeriod->id,
            'division_id' => $this->divPemtek->id,
            'status' => true,
        ]);
        $prokerB = Proker::query()->create([
            'name' => 'Proker B',
            'slug' => 'proker-b',
            'period_id' => $this->activePeriod->id,
            'division_id' => $this->divPsdm->id,
            'status' => true,
        ]);
        $divOfProkerB = ProkerDivision::query()->create([
            'proker_id' => $prokerB->id,
            'slug' => 'sie-khusus-b',
            'name' => 'SIE Khusus B',
            'is_bph_proker' => false,
            'is_active' => true,
        ]);

        $this->actingAs($pemtek)->post(route('dashboard.pengurus.prokers.jobdesks.store', $prokerA), [
            'proker_division_id' => $divOfProkerB->id,
            'title' => 'Jobdesk Lintas Proker',
        ])->assertSessionHasErrors('proker_division_id');
    }

    public function test_editing_external_user_in_admin_users_preserves_external_role_and_separates_tabs(): void
    {
        $pemtek = $this->createPemtekUser();
        $external = User::factory()->create([
            'role' => UserRole::External,
            'name' => 'Raka Eksternal',
            'nim' => '252410103001',
            'email' => '252410103001@mail.unej.ac.id',
            'is_active' => true,
        ]);

        // Default tab (pengurus) hides external accounts
        $this->actingAs($pemtek)
            ->get(route('dashboard.admin.users.index'))
            ->assertOk()
            ->assertDontSee('Raka Eksternal');

        // External tab displays external accounts
        $this->actingAs($pemtek)
            ->get(route('dashboard.admin.users.index', ['role' => 'external']))
            ->assertOk()
            ->assertSee('Raka Eksternal')
            ->assertSee('Panitia Eksternal');

        // Editing external user preserves External role and ignores period assignment
        $this->actingAs($pemtek)
            ->put(route('dashboard.admin.users.update', $external), [
                'name' => 'Raka Eksternal Updated',
                'nim' => $external->nim,
                'email' => $external->email,
                'phone' => '081234567890',
                'period_id' => $this->activePeriod->id,
                'division_id' => $this->divPsdm->id,
                'position' => DivisionPosition::Anggota->value,
                'is_active' => '1',
            ])
            ->assertRedirect(route('dashboard.admin.users.edit', $external));

        $external->refresh();
        $this->assertSame(UserRole::External, $external->role);
        $this->assertSame('Raka Eksternal Updated', $external->name);
        $this->assertSame('081234567890', $external->phone);
        $this->assertDatabaseMissing('period_user', ['user_id' => $external->id]);
    }

    public function test_regular_non_co_member_cannot_access_or_create_publication_tickets(): void
    {
        $proker = Proker::query()->create([
            'name' => 'Event Publikasi Test',
            'slug' => 'event-publikasi-test',
            'period_id' => $this->activePeriod->id,
            'division_id' => $this->divPsdm->id,
            'status' => true,
        ]);
        $sieHumas = ProkerDivision::query()->firstOrCreate(
            ['slug' => 'humas'],
            ['name' => 'SIE Humas', 'is_bph_proker' => false, 'is_active' => true]
        );
        $sieAcara = ProkerDivision::query()->firstOrCreate(
            ['slug' => 'acara'],
            ['name' => 'SIE Acara', 'is_bph_proker' => false, 'is_active' => true]
        );

        $regularHumas = User::factory()->create(['role' => UserRole::Pengurus, 'is_active' => true]);
        $regularAcara = User::factory()->create(['role' => UserRole::Pengurus, 'is_active' => true]);
        $coHumas = User::factory()->create(['role' => UserRole::Pengurus, 'is_active' => true]);

        foreach ([$regularHumas, $regularAcara, $coHumas] as $member) {
            PeriodUser::query()->create([
                'period_id' => $this->activePeriod->id,
                'user_id' => $member->id,
                'division_id' => $this->divPsdm->id,
                'position' => DivisionPosition::Anggota,
            ]);
        }

        ProkerUser::query()->create([
            'proker_id' => $proker->id,
            'user_id' => $regularHumas->id,
            'name' => $regularHumas->name,
            'nim' => '252410103010',
            'proker_division_id' => $sieHumas->id,
            'level' => ProkerMemberLevel::Anggota,
            'status' => ProkerAssignmentStatus::Ditetapkan,
        ]);
        ProkerUser::query()->create([
            'proker_id' => $proker->id,
            'user_id' => $regularAcara->id,
            'name' => $regularAcara->name,
            'nim' => '252410103011',
            'proker_division_id' => $sieAcara->id,
            'level' => ProkerMemberLevel::Anggota,
            'status' => ProkerAssignmentStatus::Ditetapkan,
        ]);
        ProkerUser::query()->create([
            'proker_id' => $proker->id,
            'user_id' => $coHumas->id,
            'name' => $coHumas->name,
            'nim' => '252410103012',
            'proker_division_id' => $sieHumas->id,
            'level' => ProkerMemberLevel::Co,
            'status' => ProkerAssignmentStatus::Ditetapkan,
        ]);

        $ticket = PublicationTicket::query()->create([
            'proker_id' => $proker->id,
            'created_by' => $coHumas->id,
            'title' => 'Poster Ready',
            'content_type' => 'Feed IG',
            'status' => PublicationTicketStatus::ReadyToPublish,
        ]);

        // Regular non-CO members are blocked from index, store, and publish
        foreach ([$regularHumas, $regularAcara] as $member) {
            $this->actingAs($member)->get(route('dashboard.publications.index'))->assertForbidden();
            $this->actingAs($member)->post(route('dashboard.publications.store'), [
                'proker_id' => $proker->id,
                'title' => 'Unauthorized Ticket',
                'content_type' => 'Feed IG',
                'script_content' => 'Test caption',
                'submit_now' => '1',
            ])->assertForbidden();
            $this->actingAs($member)->post(route('dashboard.publications.publish', $ticket), [
                'published_url' => 'https://instagram.com/p/test',
            ])->assertForbidden();
        }

        // CO Humas can access index and create tickets
        $this->actingAs($coHumas)->get(route('dashboard.publications.index'))->assertOk();
        $this->actingAs($coHumas)->post(route('dashboard.publications.store'), [
            'proker_id' => $proker->id,
            'title' => 'Tiket Sah CO Humas',
            'content_type' => 'Feed IG',
            'script_content' => 'Draft sah',
        ])->assertRedirect();
        $this->assertDatabaseHas('publication_tickets', ['title' => 'Tiket Sah CO Humas']);
    }

    public function test_public_certificate_hides_raw_email_blocks_numeric_id_download_and_validates_recipient_email(): void
    {
        Mail::fake();

        $cert = Certificate::query()->create([
            'title' => 'Webinar Nasional Keamanan',
            'category' => 'Peserta',
            'recipient_name' => 'Peserta Rahasia',
            'recipient_email' => 'rahasia.peserta@gmail.com',
            'institution' => 'Universitas Jember',
        ]);

        // Public search hides raw email and shows masked hint
        $this->get('/sertifikat?q=Peserta+Rahasia')
            ->assertOk()
            ->assertDontSee('rahasia.peserta@gmail.com')
            ->assertSee('ra***@gmail.com');

        // Numeric ID download is blocked (404), public_token works (200)
        $this->get(route('frontpage.certificates.download', (string) $cert->id))->assertNotFound();
        $this->get(route('frontpage.certificates.download', $cert->public_token))->assertOk();

        // Wrong recipient email rejected without sending mail
        $this->post(route('frontpage.certificates.send-email', $cert), [
            'email' => 'spam@attacker.com',
        ])->assertRedirect()
            ->assertSessionHas('error');
        Mail::assertNothingSent();

        // Matching recipient email succeeds
        $this->post(route('frontpage.certificates.send-email', $cert), [
            'email' => 'rahasia.peserta@gmail.com',
        ])->assertRedirect()
            ->assertSessionHas('success');
        Mail::assertSent(CertificateMail::class, fn (CertificateMail $mail) => $mail->hasTo('rahasia.peserta@gmail.com'));
    }

    public function test_external_user_blocked_from_onboarding_bph_proker_and_co_promotion(): void
    {
        $pemtek = $this->createPemtekUser(DivisionPosition::Anggota);
        $admin = User::factory()->create(['role' => UserRole::Admin, 'is_active' => true]);

        $proker = Proker::query()->create([
            'name' => 'Proker Eksternal Guard',
            'slug' => 'proker-eksternal-guard',
            'period_id' => $this->activePeriod->id,
            'division_id' => $this->divPemtek->id,
            'status' => true,
            'allows_external_committee' => true,
        ]);

        $bphDiv = ProkerDivision::query()->firstOrCreate(
            ['slug' => 'ketua-panitia'],
            ['name' => 'Ketua Panitia', 'is_bph_proker' => true, 'is_active' => true]
        );
        $sieDiv = ProkerDivision::query()->firstOrCreate(
            ['slug' => 'perlengkapan'],
            ['name' => 'SIE Perlengkapan', 'is_bph_proker' => false, 'is_active' => true]
        );

        $external = User::factory()->create([
            'role' => UserRole::External,
            'name' => 'Panitia Luar Guard',
            'nim' => '252410103099',
            'email' => '252410103099@mail.unej.ac.id',
            'is_active' => true,
        ]);

        $assignment = ProkerUser::query()->create([
            'proker_id' => $proker->id,
            'user_id' => $external->id,
            'proker_division_id' => $sieDiv->id,
            'name' => $external->name,
            'nim' => $external->nim,
            'level' => ProkerMemberLevel::Anggota,
            'status' => ProkerAssignmentStatus::Ditetapkan,
            'assigned_by' => 'external',
        ]);

        // External blocked from onboarding GET & POST
        $this->actingAs($external)->get(route('dashboard.onboarding.show'))->assertForbidden();
        $this->actingAs($external)->post(route('dashboard.onboarding.complete'), [
            'password' => 'StrongPass123',
            'password_confirmation' => 'StrongPass123',
        ])->assertForbidden();

        // Admin cannot assign external committee member into a BPH Proker division
        $this->actingAs($admin)->post(route('dashboard.admin.prokers.committee.store', $proker), [
            'proker_division_id' => $bphDiv->id,
            'name' => 'Salah Divisi',
            'nim' => '252410103088',
        ])->assertSessionHasErrors('committee');

        // BPH Umum cannot promote an external committee member to CO
        $divBph = Division::query()->firstOrCreate(
            ['slug' => 'badan-pengurus-harian'],
            ['name' => 'Badan Pengurus Harian', 'short_name' => 'BPH', 'sort_order' => 0]
        );
        $bphUmum = User::factory()->create(['role' => UserRole::Pengurus, 'is_active' => true]);
        PeriodUser::query()->create([
            'period_id' => $this->activePeriod->id,
            'user_id' => $bphUmum->id,
            'division_id' => $divBph->id,
            'position' => DivisionPosition::KetuaUmum,
        ]);

        $this->actingAs($bphUmum)->patch(route('dashboard.pengurus.prokers.committee.update', [$proker, $assignment]), [
            'proker_division_id' => $sieDiv->id,
            'level' => ProkerMemberLevel::Co->value,
            'status' => ProkerAssignmentStatus::Ditetapkan->value,
        ])->assertSessionHasErrors('committee');
        $this->assertSame(ProkerMemberLevel::Anggota, $assignment->fresh()->level);

        // Unauthorized pengurus / admin role check on pengurus route
        $this->actingAs($pemtek)->patch(route('dashboard.pengurus.prokers.committee.update', [$proker, $assignment]), [
            'proker_division_id' => $sieDiv->id,
            'level' => ProkerMemberLevel::Co->value,
            'status' => ProkerAssignmentStatus::Ditetapkan->value,
        ])->assertForbidden();
        $this->actingAs($admin)->patch(route('dashboard.pengurus.prokers.committee.update', [$proker, $assignment]), [
            'proker_division_id' => $sieDiv->id,
            'level' => ProkerMemberLevel::Co->value,
            'status' => ProkerAssignmentStatus::Ditetapkan->value,
        ])->assertForbidden();
    }

    public function test_bulk_import_csv_preserves_existing_credentials_and_skips_admin_accounts(): void
    {
        $pemtek = $this->createPemtekUser();
        $admin = User::factory()->create([
            'role' => UserRole::Admin,
            'name' => 'Admin Darurat',
            'nim' => '999999999999',
            'email' => 'admin@himatifunej.my.id',
            'is_active' => true,
        ]);

        $existing = User::factory()->create([
            'role' => UserRole::Pengurus,
            'name' => 'Nama Lama',
            'nim' => '242410102055',
            'email' => '242410102055@mail.unej.ac.id',
            'password' => Hash::make('RahasiaAsli123'),
            'photo' => 'photos/asli.jpg',
            'avatar' => 'avatars/asli.jpg',
            'is_active' => true,
        ]);
        $originalPasswordHash = $existing->password;

        $csvContent = "\xEF\xBB\xBFNama,NIM,Email,Divisi,Jabatan\n"
            ."Admin Palsu,999999999999,admin@himatifunej.my.id,Pengembangan Teknologi,Anggota\n"
            ."Pengurus Lama Updated,242410102055,242410102055@mail.unej.ac.id,Pengembangan Teknologi,Anggota\n"
            ."Pengurus Baru,262410102099,262410102099@mail.unej.ac.id,Pengembangan Teknologi,Anggota\n";

        $file = UploadedFile::fake()->createWithContent('pengurus.csv', $csvContent);

        $this->actingAs($pemtek)->post(route('dashboard.admin.users.bulk-import'), [
            'period_id' => $this->activePeriod->id,
            'csv_file' => $file,
        ])->assertRedirect(route('dashboard.admin.users.index', ['period_id' => $this->activePeriod->id]));

        // Admin untouched
        $this->assertSame('Admin Darurat', $admin->fresh()->name);

        // Existing user keeps password, photo, and avatar intact
        $existing->refresh();
        $this->assertSame('Pengurus Lama Updated', $existing->name);
        $this->assertSame($originalPasswordHash, $existing->password);
        $this->assertSame('photos/asli.jpg', $existing->photo);
        $this->assertSame('avatars/asli.jpg', $existing->avatar);

        // New user created
        $this->assertDatabaseHas('users', [
            'nim' => '262410102099',
            'email' => '262410102099@mail.unej.ac.id',
        ]);
    }

    public function test_private_custom_form_attachments_require_authorized_download_and_support_legacy_fallback(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $pemtek = $this->createPemtekUser();
        $outsider = User::factory()->create([
            'role' => UserRole::Pengurus,
            'nim' => '242410102081',
            'email' => '242410102081@mail.unej.ac.id',
            'is_active' => true,
        ]);
        PeriodUser::query()->create([
            'period_id' => $this->activePeriod->id,
            'user_id' => $outsider->id,
            'division_id' => $this->divPsdm->id,
            'position' => DivisionPosition::Anggota,
        ]);

        $bphOwner = User::factory()->create([
            'role' => UserRole::Pengurus,
            'nim' => '242410102082',
            'email' => '242410102082@mail.unej.ac.id',
            'is_active' => true,
        ]);
        $bphOther = User::factory()->create([
            'role' => UserRole::Pengurus,
            'nim' => '242410102083',
            'email' => '242410102083@mail.unej.ac.id',
            'is_active' => true,
        ]);
        PeriodUser::query()->create([
            'period_id' => $this->activePeriod->id,
            'user_id' => $bphOwner->id,
            'division_id' => $this->divPsdm->id,
            'position' => DivisionPosition::Anggota,
        ]);
        PeriodUser::query()->create([
            'period_id' => $this->activePeriod->id,
            'user_id' => $bphOther->id,
            'division_id' => $this->divPsdm->id,
            'position' => DivisionPosition::Anggota,
        ]);

        $prokerA = Proker::query()->create([
            'period_id' => $this->activePeriod->id,
            'division_id' => $this->divPsdm->id,
            'name' => 'Proker Form A',
            'slug' => 'proker-form-a',
            'status' => true,
        ]);
        $prokerB = Proker::query()->create([
            'period_id' => $this->activePeriod->id,
            'division_id' => $this->divPsdm->id,
            'name' => 'Proker Form B',
            'slug' => 'proker-form-b',
            'status' => true,
        ]);
        $bphDivA = ProkerDivision::query()->create([
            'proker_id' => $prokerA->id,
            'name' => 'Ketua Pelaksana',
            'slug' => 'ketupel-a',
            'is_bph_proker' => true,
            'is_active' => true,
        ]);
        $bphDivB = ProkerDivision::query()->create([
            'proker_id' => $prokerB->id,
            'name' => 'Ketua Pelaksana',
            'slug' => 'ketupel-b',
            'is_bph_proker' => true,
            'is_active' => true,
        ]);
        ProkerUser::query()->create([
            'proker_id' => $prokerA->id,
            'proker_division_id' => $bphDivA->id,
            'user_id' => $bphOwner->id,
            'name' => $bphOwner->name,
            'nim' => $bphOwner->nim,
            'level' => ProkerMemberLevel::BphProker,
            'status' => ProkerAssignmentStatus::Ditetapkan,
        ]);
        ProkerUser::query()->create([
            'proker_id' => $prokerB->id,
            'proker_division_id' => $bphDivB->id,
            'user_id' => $bphOther->id,
            'name' => $bphOther->name,
            'nim' => $bphOther->nim,
            'level' => ProkerMemberLevel::BphProker,
            'status' => ProkerAssignmentStatus::Ditetapkan,
        ]);

        $formA = CustomForm::query()->create([
            'proker_id' => $prokerA->id,
            'title' => 'Form A',
            'slug' => 'form-a',
            'is_active' => true,
        ]);
        $fileFieldA = $formA->fields()->create([
            'label' => 'Berkas',
            'type' => 'file',
            'is_required' => true,
            'sort_order' => 0,
        ]);
        $formB = CustomForm::query()->create([
            'proker_id' => $prokerB->id,
            'title' => 'Form B',
            'slug' => 'form-b',
            'is_active' => true,
        ]);

        $this->post(route('frontpage.forms.submit', $formA->slug), [
            'field_'.$fileFieldA->id => UploadedFile::fake()->create('berkas-a.pdf', 50, 'application/pdf'),
        ])->assertSessionHas('submitted', true);

        $answer = $formA->submissions()->firstOrFail()->answers()->firstOrFail();
        Storage::disk('local')->assertExists($answer->file_path);
        Storage::disk('public')->assertMissing($answer->file_path);

        $url = route('dashboard.admin.forms.answers.file', [$formA, $answer]);

        // Guest redirected to login
        $this->get($url)->assertRedirect(route('login'));

        // Unauthorized pengurus & BPH Proker from another proker forbidden
        $this->actingAs($outsider)->get($url)->assertForbidden();
        $this->actingAs($bphOther)->get($url)->assertForbidden();

        // Mismatched form/answer returns 404
        $this->actingAs($pemtek)
            ->get(route('dashboard.admin.forms.answers.file', [$formB, $answer]))
            ->assertNotFound();

        // Authorized owner BPH Proker & PEMTEK succeed with nosniff header
        $this->actingAs($bphOwner)
            ->get($url)
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->actingAs($pemtek)
            ->get($url)
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        // Legacy file on public disk still downloads & deletes cleanly
        $legacyPath = "forms/{$formA->id}/legacy-berkas.pdf";
        Storage::disk('public')->put($legacyPath, '%PDF-1.4 legacy');
        $legacySubmission = $formA->submissions()->create(['ip_address' => '127.0.0.1', 'submitted_at' => now()]);
        $legacyAnswer = $legacySubmission->answers()->create([
            'field_id' => $fileFieldA->id,
            'file_path' => $legacyPath,
        ]);

        $this->actingAs($pemtek)
            ->get(route('dashboard.admin.forms.answers.file', [$formA, $legacyAnswer]))
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        $this->actingAs($pemtek)
            ->delete(route('dashboard.admin.forms.submissions.destroy', [$formA, $legacySubmission]))
            ->assertRedirect(route('dashboard.admin.forms.responses', $formA));

        Storage::disk('public')->assertMissing($legacyPath);
    }

    public function test_private_jobdesk_submission_files_enforce_strict_authorization_and_cleanup(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $pemtek = $this->createPemtekUser();
        $otherPengurus = User::factory()->create([
            'role' => UserRole::Pengurus,
            'nim' => '242410102091',
            'email' => '242410102091@mail.unej.ac.id',
            'is_active' => true,
        ]);
        $externalMember = User::factory()->create([
            'role' => UserRole::External,
            'nim' => '242410109901',
            'email' => '242410109901@mail.unej.ac.id',
            'is_active' => true,
        ]);

        $proker = Proker::query()->create([
            'period_id' => $this->activePeriod->id,
            'division_id' => $this->divPsdm->id,
            'name' => 'Proker Jobdesk Privat',
            'slug' => 'proker-jobdesk-privat',
            'status' => true,
            'allows_external_committee' => true,
        ]);

        $pddDiv = ProkerDivision::query()->create([
            'proker_id' => $proker->id,
            'name' => 'SIE. PDD',
            'slug' => 'sie-pdd-priv',
            'is_bph_proker' => false,
            'is_active' => true,
        ]);
        $acaraDiv = ProkerDivision::query()->create([
            'proker_id' => $proker->id,
            'name' => 'SIE. Acara',
            'slug' => 'sie-acara-priv',
            'is_bph_proker' => false,
            'is_active' => true,
        ]);

        ProkerUser::query()->create([
            'proker_id' => $proker->id,
            'proker_division_id' => $pddDiv->id,
            'user_id' => $externalMember->id,
            'name' => $externalMember->name,
            'nim' => $externalMember->nim,
            'level' => ProkerMemberLevel::Anggota,
            'status' => ProkerAssignmentStatus::Ditetapkan,
            'assigned_by' => 'external',
        ]);

        $pddJob = ProkerJobdesk::query()->create([
            'proker_id' => $proker->id,
            'proker_division_id' => $pddDiv->id,
            'section' => 'Pra-Acara',
            'title' => 'Poster Privat',
            'status' => JobdeskStatus::Pending,
        ]);
        $acaraJob = ProkerJobdesk::query()->create([
            'proker_id' => $proker->id,
            'proker_division_id' => $acaraDiv->id,
            'section' => 'Hari-H',
            'title' => 'Rundown Rahasia',
            'status' => JobdeskStatus::Pending,
            'submission_file_path' => 'jobdesks/submissions/rundown-rahasia.pdf',
            'submission_file_name' => 'rundown-rahasia.pdf',
        ]);
        Storage::disk('local')->put($acaraJob->submission_file_path, '%PDF-1.4 acara');

        $this->actingAs($externalMember)->post(route('dashboard.external.prokers.jobdesks.submit', [$proker, $pddJob]), [
            'submission_file' => UploadedFile::fake()->create('poster-privat.png', 40, 'image/png'),
        ])->assertRedirect(route('dashboard.external.prokers.show', $proker));

        $pddJob->refresh();
        Storage::disk('local')->assertExists($pddJob->submission_file_path);
        Storage::disk('public')->assertMissing($pddJob->submission_file_path);

        $pddUrl = route('dashboard.prokers.jobdesks.file', [$proker, $pddJob]);
        $acaraUrl = route('dashboard.prokers.jobdesks.file', [$proker, $acaraJob]);

        // Guest redirected to login
        auth()->logout();
        $this->get($pddUrl)->assertRedirect(route('login'));

        // Non-member pengurus forbidden
        $this->actingAs($otherPengurus)->get($pddUrl)->assertForbidden();

        // External member can download own division file, forbidden on other division
        $this->actingAs($externalMember)
            ->get($pddUrl)
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->actingAs($externalMember)->get($acaraUrl)->assertForbidden();

        // PEMTEK can download
        $this->actingAs($pemtek)
            ->get($pddUrl)
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        // External member blocked (logged out & redirected to login) when proker is inactive
        $proker->update(['status' => false]);
        $this->actingAs($externalMember)->get($pddUrl)->assertRedirect(route('login'));
        $this->assertGuest();

        // Deleting proker cleans up jobdesk submission files from private disk
        $pddPath = $pddJob->submission_file_path;
        $acaraPath = $acaraJob->submission_file_path;
        $this->actingAs($pemtek)
            ->delete(route('dashboard.admin.prokers.destroy', $proker))
            ->assertRedirect(route('dashboard.admin.prokers.index'));

        Storage::disk('local')->assertMissing($pddPath);
        Storage::disk('local')->assertMissing($acaraPath);
    }

    public function test_site_settings_blocks_system_vapid_and_ithings_settings_from_publication_role(): void
    {
        $divMedfo = Division::query()->create([
            'name' => 'Media Informasi',
            'short_name' => 'MEDFO',
            'slug' => 'media-informasi',
            'sort_order' => 3,
        ]);

        $medfo = User::factory()->create([
            'role' => UserRole::Pengurus,
            'is_active' => true,
        ]);
        PeriodUser::query()->create([
            'period_id' => $this->activePeriod->id,
            'user_id' => $medfo->id,
            'division_id' => $divMedfo->id,
            'position' => DivisionPosition::Anggota,
        ]);

        $publicSetting = SiteSetting::query()->create([
            'group' => 'beranda',
            'key' => 'home_header',
            'label' => 'Header Beranda',
            'data' => ['title' => 'HIMATIF'],
        ]);
        $vapidSetting = SiteSetting::query()->create([
            'group' => 'system',
            'key' => 'webpush_vapid_keys',
            'label' => 'VAPID Keys PWA Web Push',
            'data' => ['public_key' => 'pub', 'private_key_encrypted' => 'secret-cipher'],
        ]);
        $ithingsSetting = SiteSetting::query()->create([
            'group' => 'ithings',
            'key' => 'ithings_store_settings',
            'label' => 'Pengaturan Toko iThings',
            'data' => ['whatsapp_number' => '6281234567890'],
        ]);

        $this->actingAs($medfo)
            ->get(route('dashboard.admin.site-settings.index'))
            ->assertOk()
            ->assertSee('Header Beranda')
            ->assertDontSee('webpush_vapid_keys')
            ->assertDontSee('secret-cipher')
            ->assertDontSee('ithings_store_settings');

        $this->actingAs($medfo)
            ->put(route('dashboard.admin.site-settings.update', $vapidSetting), [
                'label' => 'Hacked',
                'data_json' => json_encode(['public_key' => 'evil']),
            ])
            ->assertForbidden();

        $this->actingAs($medfo)
            ->put(route('dashboard.admin.site-settings.update', $ithingsSetting), [
                'label' => 'Hacked',
                'data_json' => json_encode(['whatsapp_number' => '6289999999999']),
            ])
            ->assertForbidden();

        $this->actingAs($medfo)
            ->put(route('dashboard.admin.site-settings.update', $publicSetting), [
                'label' => 'Header Beranda Updated',
                'data_json' => json_encode(['title' => 'HIMATIF UNEJ']),
            ])
            ->assertRedirect(route('dashboard.admin.site-settings.index'));
    }

    public function test_web_push_subscribe_blocks_ssrf_endpoints_and_allows_official_push_hosts(): void
    {
        $user = User::factory()->create([
            'role' => UserRole::Pengurus,
            'is_active' => true,
        ]);

        $badEndpoints = [
            'http://127.0.0.1:2082/internal',
            'https://127.0.0.1/secret',
            'https://169.254.169.254/latest/meta-data/',
            'https://evil.example.com/push',
            'https://fcm.googleapis.com:8443/fcm/send/abc',
            'https://fcm.googleapis.com@127.0.0.1/fcm/send/abc',
        ];

        foreach ($badEndpoints as $endpoint) {
            $this->actingAs($user)
                ->postJson(route('dashboard.notifications.push.subscribe'), [
                    'endpoint' => $endpoint,
                    'keys' => ['p256dh' => 'test-pub-key', 'auth' => 'test-auth'],
                ])
                ->assertStatus(422);
        }

        $this->actingAs($user)
            ->postJson(route('dashboard.notifications.push.subscribe'), [
                'endpoint' => 'https://fcm.googleapis.com/fcm/send/valid-token-123',
                'keys' => ['p256dh' => 'test-pub-key', 'auth' => 'test-auth'],
            ])
            ->assertOk()
            ->assertJson(['ok' => true]);
    }

    public function test_non_critical_pemtek_cannot_escalate_divisions_or_leave_orphaned_users(): void
    {
        $anggotaPemtek = $this->createPemtekUser(DivisionPosition::Anggota);
        $targetUser = User::factory()->create([
            'role' => UserRole::Pengurus,
            'nim' => '242410102077',
            'email' => '242410102077@mail.unej.ac.id',
            'is_active' => true,
        ]);
        PeriodUser::query()->create([
            'period_id' => $this->activePeriod->id,
            'user_id' => $targetUser->id,
            'division_id' => $this->divPsdm->id,
            'position' => DivisionPosition::Anggota,
        ]);

        // Attempt to create user with leadership position -> 403 AND no orphaned user in DB
        $this->actingAs($anggotaPemtek)
            ->post(route('dashboard.admin.users.store'), [
                'name' => 'Orphan Candidate',
                'nim' => '242410102088',
                'email' => '242410102088@mail.unej.ac.id',
                'password' => 'StrongPass123',
                'period_id' => $this->activePeriod->id,
                'division_id' => $this->divPsdm->id,
                'position' => DivisionPosition::KepalaDivisi->value,
            ])
            ->assertForbidden();

        $this->assertDatabaseMissing('users', ['email' => '242410102088@mail.unej.ac.id']);

        // Attempt to escalate another user into PEMTEK division -> 403
        $this->actingAs($anggotaPemtek)
            ->put(route('dashboard.admin.users.update', $targetUser), [
                'name' => $targetUser->name,
                'nim' => $targetUser->nim,
                'email' => $targetUser->email,
                'period_id' => $this->activePeriod->id,
                'division_id' => $this->divPemtek->id,
                'position' => DivisionPosition::Anggota->value,
            ])
            ->assertForbidden();

        // Weak password rejected
        $this->actingAs($anggotaPemtek)
            ->post(route('dashboard.admin.users.store'), [
                'name' => 'Weak Pass User',
                'email' => 'weakpass@mail.unej.ac.id',
                'password' => 'weakpass',
            ])
            ->assertSessionHasErrors('password');
    }

    public function test_kiosk_rejects_default_1234_pin_when_unset_and_rejects_disabled_kiosk(): void
    {
        $admin = User::factory()->create([
            'role' => UserRole::Admin,
            'is_active' => true,
        ]);

        $election = Election::query()->create([
            'year' => 2027,
            'theme' => 'Pemilu Aman',
            'campaign_start_at' => now()->subDay(),
            'voting_start_at' => now()->subHour(),
            'voting_end_at' => now()->addHours(3),
            'is_active' => true,
            'kiosk_pin' => '',
        ]);

        $kiosk = ElectionKiosk::query()->create([
            'election_id' => $election->id,
            'name' => 'Bilik Nonaktif',
            'code' => 'BILIK-X',
            'pairing_pin' => '9876',
            'is_enabled' => false,
        ]);

        $this->actingAs($admin)
            ->postJson(route('dashboard.admin.elections.kiosk.verify-pin', $kiosk), ['pin' => '1234'])
            ->assertStatus(422);

        $this->actingAs($admin)
            ->postJson(route('dashboard.admin.elections.kiosk.heartbeat', $kiosk))
            ->assertForbidden();
    }

    public function test_notification_open_blocks_external_open_redirect_and_password_reset_masks_email(): void
    {
        Mail::fake();

        $user = User::factory()->create([
            'role' => UserRole::Pengurus,
            'nim' => '242410102091',
            'email' => '242410102091@mail.unej.ac.id',
            'is_active' => true,
        ]);

        $notif = PortalNotification::query()->create([
            'user_id' => $user->id,
            'type' => 'system',
            'title' => 'External Test',
            'body' => 'Testing redirect safety',
            'action_url' => 'https://evil.example.com/phishing',
        ]);

        $this->actingAs($user)
            ->get(route('dashboard.notifications.open', $notif))
            ->assertRedirect(route('dashboard.notifications.index'));

        // Password reset masks email address in flash message
        auth()->logout();
        $response = $this->post(route('password.email'), [
            'identifier' => '242410102091',
        ]);
        $response->assertRedirect();
        $status = (string) session('status');
        $this->assertStringNotContainsString('242410102091@mail.unej.ac.id', $status);
        $this->assertStringContainsString('***', $status);
    }

    public function test_proker_committee_rejects_cross_proker_division_id(): void
    {
        $pemtek = $this->createPemtekUser();

        $prokerA = Proker::query()->create([
            'name' => 'Proker Alpha',
            'slug' => 'proker-alpha',
            'period_id' => $this->activePeriod->id,
            'division_id' => $this->divPemtek->id,
            'status' => true,
            'allows_external_committee' => true,
        ]);
        $prokerB = Proker::query()->create([
            'name' => 'Proker Beta',
            'slug' => 'proker-beta',
            'period_id' => $this->activePeriod->id,
            'division_id' => $this->divPemtek->id,
            'status' => true,
        ]);

        $foreignDivision = ProkerDivision::query()->create([
            'proker_id' => $prokerB->id,
            'name' => 'SIE Khusus Beta',
            'slug' => 'sie-khusus-beta',
            'is_bph_proker' => false,
            'is_active' => true,
        ]);

        $this->actingAs($pemtek)
            ->post(route('dashboard.admin.prokers.committee.store', $prokerA), [
                'proker_division_id' => $foreignDivision->id,
                'name' => 'Eksternal Uji',
                'nim' => '252410102099',
            ])
            ->assertSessionHasErrors('proker_division_id');
    }

    public function test_ithings_settings_blocked_for_regular_committee_member_and_allowed_for_bph_proker(): void
    {
        $ithingsProker = Proker::query()->create([
            'name' => 'iThings Store',
            'slug' => 'ithings-store',
            'period_id' => $this->activePeriod->id,
            'division_id' => $this->divPemtek->id,
            'status' => true,
        ]);

        $ketuaDiv = ProkerDivision::query()->firstOrCreate(
            ['slug' => 'ketua-panitia'],
            ['name' => 'Ketua Panitia', 'is_bph_proker' => true, 'is_active' => true]
        );
        $marketingDiv = ProkerDivision::query()->firstOrCreate(
            ['slug' => 'sie-marketing-test'],
            ['name' => 'SIE. Marketing', 'is_bph_proker' => false, 'is_active' => true]
        );

        $regularCommittee = User::factory()->create(['role' => UserRole::Pengurus, 'is_active' => true]);
        $bphIthings = User::factory()->create(['role' => UserRole::Pengurus, 'is_active' => true]);

        ProkerUser::query()->create([
            'proker_id' => $ithingsProker->id,
            'proker_division_id' => $marketingDiv->id,
            'user_id' => $regularCommittee->id,
            'level' => ProkerMemberLevel::Anggota,
            'status' => ProkerAssignmentStatus::Ditetapkan,
            'name' => $regularCommittee->name,
            'nim' => $regularCommittee->nim ?: '252410102088',
        ]);
        ProkerUser::query()->create([
            'proker_id' => $ithingsProker->id,
            'proker_division_id' => $ketuaDiv->id,
            'user_id' => $bphIthings->id,
            'level' => ProkerMemberLevel::BphProker,
            'status' => ProkerAssignmentStatus::Ditetapkan,
            'name' => $bphIthings->name,
            'nim' => $bphIthings->nim ?: '252410102089',
        ]);

        // Anggota panitia biasa bisa akses produk/pesanan iThings, tapi dilarang 403 ubah pengaturan toko & QRIS
        $this->actingAs($regularCommittee)
            ->get(route('dashboard.admin.ithings-products.index'))
            ->assertOk();
        $this->actingAs($regularCommittee)
            ->get(route('dashboard.admin.ithings-settings.edit'))
            ->assertForbidden();
        $this->actingAs($regularCommittee)
            ->put(route('dashboard.admin.ithings-settings.update'), [
                'whatsapp_number' => '081234567890',
                'cp_name' => 'Palsu',
                'wa_template_confirm' => 'Halo',
                'wa_template_ready' => 'Siap',
            ])
            ->assertForbidden();

        // BPH Proker iThings diperbolehkan mengakses pengaturan toko
        $this->actingAs($bphIthings)
            ->get(route('dashboard.admin.ithings-settings.edit'))
            ->assertOk();
    }

    public function test_ithings_order_track_lookup_enforces_per_order_rate_limit(): void
    {
        $order = IthingsOrder::query()->create([
            'order_code' => 'ITH-LIMIT-001',
            'buyer_type' => 'ti',
            'buyer_name' => 'Pembeli Uji',
            'buyer_whatsapp' => '6281234567890',
            'buyer_email' => 'pembeli@mail.unej.ac.id',
            'delivery_method' => 'pickup',
            'payment_method' => 'qris',
            'subtotal' => 50000,
            'discount_amount' => 0,
            'total_amount' => 50000,
            'status' => 'pending',
            'payment_status' => 'unpaid',
        ]);

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('frontpage.ithings.track.lookup'), [
                'order_code' => $order->order_code,
                'wa_last4' => '0000',
            ])->assertSessionHasErrors('order_code');
        }

        // Percobaan ke-6 diblokir oleh per-order RateLimiter walau wa_last4 benar
        $this->post(route('frontpage.ithings.track.lookup'), [
            'order_code' => $order->order_code,
            'wa_last4' => '7890',
        ])->assertSessionHasErrors('order_code');
    }
}
