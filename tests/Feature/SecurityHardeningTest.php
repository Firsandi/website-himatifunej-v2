<?php

namespace Tests\Feature;

use App\Enums\DivisionPosition;
use App\Enums\ProkerAssignmentStatus;
use App\Enums\ProkerMemberLevel;
use App\Enums\StudentStatus;
use App\Enums\UserRole;
use App\Enums\VotingMode;
use App\Models\Category;
use App\Models\CustomForm;
use App\Models\Division;
use App\Models\Election;
use App\Models\NimRecord;
use App\Models\Period;
use App\Models\PeriodUser;
use App\Models\Post;
use App\Models\Proker;
use App\Models\ProkerDivision;
use App\Models\ProkerUser;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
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

    private function createPemtekUser(): User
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
            'position' => DivisionPosition::Anggota,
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

        // Upload a file via public submit, then delete form -> uploaded file must be removed
        $this->post(route('frontpage.forms.submit', $form->slug), [
            'field_'.$fileField->id => UploadedFile::fake()->create('ktm.pdf', 100, 'application/pdf'),
        ])->assertSessionHas('submitted', true);

        $storedPath = $form->submissions()->firstOrFail()->answers()->firstOrFail()->file_path;
        Storage::disk('public')->assertExists($storedPath);

        $this->actingAs($pemtek)
            ->delete(route('dashboard.admin.forms.destroy', $form))
            ->assertRedirect(route('dashboard.admin.forms.index'));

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
}
