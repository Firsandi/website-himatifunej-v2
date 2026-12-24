<?php

namespace Tests\Feature;

use App\Enums\DivisionPosition;
use App\Enums\ProkerAssignmentStatus;
use App\Enums\ProkerMemberLevel;
use App\Enums\UserRole;
use App\Mail\WelcomePengurusMail;
use App\Models\Division;
use App\Models\Period;
use App\Models\PeriodUser;
use App\Models\Proker;
use App\Models\ProkerDivision;
use App\Models\ProkerUser;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AccountAndOnboardingTest extends TestCase
{
    use RefreshDatabase;

    private Period $period;

    private Division $divBph;

    private Division $divPsdm;

    private Division $divPemtek;

    protected function setUp(): void
    {
        parent::setUp();

        $this->period = Period::query()->create([
            'name' => '2026/2027',
            'slug' => '2026-2027',
            'is_active' => true,
        ]);

        $this->divBph = Division::query()->create(['name' => 'Badan Pengurus Harian', 'slug' => 'bph', 'short_name' => 'BPH']);
        $this->divPsdm = Division::query()->create(['name' => 'PSDM', 'slug' => 'psdm', 'short_name' => 'PSDM']);
        $this->divPemtek = Division::query()->create(['name' => 'Pengembangan Teknologi', 'slug' => 'pengembangan-teknologi', 'short_name' => 'PEMTEK']);
    }

    public function test_pengurus_can_login_using_nim_and_password(): void
    {
        $pengurus = User::factory()->create([
            'role' => UserRole::Pengurus,
            'nim' => '242410102055',
            'email' => '242410102055@mail.unej.ac.id',
            'password' => Hash::make('rahasia123'),
            'is_active' => true,
            'must_change_password' => false,
        ]);

        $this->post(route('login.attempt'), [
            'email' => '242410102055',
            'password' => 'rahasia123',
        ])->assertRedirect(route('dashboard.pengurus.index'));

        $this->assertAuthenticatedAs($pengurus);
        $this->assertNotNull($pengurus->fresh()->last_login_at);
    }

    public function test_first_login_with_must_change_password_redirects_to_onboarding_and_sends_welcome_mail(): void
    {
        Mail::fake();

        $pengurus = User::factory()->create([
            'role' => UserRole::Pengurus,
            'nim' => '252410102011',
            'email' => '252410102011@mail.unej.ac.id',
            'password' => Hash::make('252410102011'),
            'is_active' => true,
            'must_change_password' => true,
        ]);

        PeriodUser::query()->create([
            'period_id' => $this->period->id,
            'user_id' => $pengurus->id,
            'division_id' => $this->divPsdm->id,
            'position' => DivisionPosition::Anggota,
        ]);

        // Login with NIM -> redirected to Onboarding wizard
        $this->post(route('login.attempt'), [
            'email' => '252410102011',
            'password' => '252410102011',
        ])->assertRedirect(route('dashboard.onboarding.show'));

        // Complete Onboarding wizard
        $this->actingAs($pengurus)
            ->post(route('dashboard.onboarding.complete'), [
                'password' => 'passwordBaru99',
                'password_confirmation' => 'passwordBaru99',
                'phone' => '081234567890',
                'instagram' => 'https://instagram.com/pengurusbaru',
            ])
            ->assertRedirect(route('dashboard.pengurus.index'));

        $pengurus->refresh();
        $this->assertNotNull($pengurus->onboarded_at);
        $this->assertNotNull($pengurus->password_set_at);
        $this->assertFalse($pengurus->must_change_password);
        $this->assertTrue(Hash::check('passwordBaru99', $pengurus->password));

        Mail::assertSent(WelcomePengurusMail::class, fn (WelcomePengurusMail $mail): bool => $mail->hasTo($pengurus->email));
    }

    public function test_personal_avatar_upload_does_not_overwrite_public_website_photo(): void
    {
        Storage::fake('public');

        $pengurus = User::factory()->create([
            'role' => UserRole::Pengurus,
            'photo' => 'photo/pengurus/official-pdh.png',
            'is_active' => true,
        ]);

        $tinyPng = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');

        $this->actingAs($pengurus)
            ->put(route('dashboard.account.profile.update'), [
                'phone' => '081299998888',
                'instagram' => 'https://instagram.com/himatif_user',
                'avatar' => UploadedFile::fake()->createWithContent('my-avatar.png', $tinyPng),
            ])
            ->assertRedirect(route('dashboard.account.show'));

        $pengurus->refresh();
        $this->assertSame('photo/pengurus/official-pdh.png', $pengurus->photo);
        $this->assertNotNull($pengurus->avatar);
        $this->assertSame('081299998888', $pengurus->phone);
    }

    public function test_bph_umum_can_view_other_member_profile_but_regular_anggota_cannot(): void
    {
        $bph = User::factory()->create(['role' => UserRole::Pengurus, 'is_active' => true]);
        $anggota1 = User::factory()->create(['role' => UserRole::Pengurus, 'is_active' => true]);
        $anggota2 = User::factory()->create(['role' => UserRole::Pengurus, 'is_active' => true]);

        PeriodUser::query()->create([
            'period_id' => $this->period->id,
            'user_id' => $bph->id,
            'division_id' => $this->divBph->id,
            'position' => DivisionPosition::KetuaUmum,
        ]);

        PeriodUser::query()->create([
            'period_id' => $this->period->id,
            'user_id' => $anggota1->id,
            'division_id' => $this->divPsdm->id,
            'position' => DivisionPosition::Anggota,
        ]);

        // BPH Umum can view anggota2's read-only profile
        $this->actingAs($bph)
            ->get(route('dashboard.account.member', $anggota2))
            ->assertOk()
            ->assertSee($anggota2->name);

        // Regular anggota1 cannot view anggota2's profile
        $this->actingAs($anggota1)
            ->get(route('dashboard.account.member', $anggota2))
            ->assertForbidden();
    }

    public function test_admin_bulk_import_and_adoption_monitor_access(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin, 'is_active' => true]);
        $pemtek = User::factory()->create(['role' => UserRole::Pengurus, 'is_active' => true]);
        $anggota = User::factory()->create(['role' => UserRole::Pengurus, 'is_active' => true]);

        PeriodUser::query()->create([
            'period_id' => $this->period->id,
            'user_id' => $pemtek->id,
            'division_id' => $this->divPemtek->id,
            'position' => DivisionPosition::Anggota,
        ]);

        PeriodUser::query()->create([
            'period_id' => $this->period->id,
            'user_id' => $anggota->id,
            'division_id' => $this->divPsdm->id,
            'position' => DivisionPosition::Anggota,
        ]);

        // Bulk import 2 new pengurus
        $this->actingAs($admin)
            ->post(route('dashboard.admin.users.bulk-import'), [
                'period_id' => $this->period->id,
                'raw_lines' => "Nama, NIM, Email, Divisi, Jabatan\nRizky Pratama, 252410102091, 252410102091@mail.unej.ac.id, PEMTEK, Anggota\nNadia Putri, 252410102092, 252410102092@mail.unej.ac.id, PSDM, Kepala Divisi",
            ])
            ->assertRedirect();

        $rizky = User::query()->where('nim', '252410102091')->firstOrFail();
        $this->assertTrue($rizky->must_change_password);
        $this->assertFalse(Hash::check('252410102091', $rizky->password));

        // PEMTEK can access Pantauan Adopsi
        $this->actingAs($pemtek)
            ->get(route('dashboard.adoption.index'))
            ->assertOk()
            ->assertSee('Rizky Pratama')
            ->assertSee('Nadia Putri');

        // Regular non-PEMTEK anggota cannot access Pantauan Adopsi
        $this->actingAs($anggota)
            ->get(route('dashboard.adoption.index'))
            ->assertForbidden();

        // Any authenticated user can view Panduan & complete interactive tour
        $this->actingAs($anggota)
            ->get(route('dashboard.guide.index'))
            ->assertOk()
            ->assertSee('Buku Saku Pengurus HIMATIF');

        $this->actingAs($anggota)
            ->postJson(route('dashboard.onboarding.tour-complete'))
            ->assertOk();

        $this->assertNotNull($anggota->fresh()->tour_completed_at);
    }

    public function test_pemtek_kadiv_and_anggota_get_full_system_access_and_bph_hides_self_plotting_menus(): void
    {
        $kadivPemtek = User::factory()->create(['role' => UserRole::Pengurus, 'is_active' => true, 'nim' => '242410102056']);
        $anggotaPemtek = User::factory()->create(['role' => UserRole::Pengurus, 'is_active' => true, 'nim' => '252410102099']);
        $anggotaPsdm = User::factory()->create(['role' => UserRole::Pengurus, 'is_active' => true, 'nim' => '252410102098']);

        PeriodUser::query()->create([
            'period_id' => $this->period->id,
            'user_id' => $kadivPemtek->id,
            'division_id' => $this->divPemtek->id,
            'position' => DivisionPosition::KepalaDivisi,
        ]);

        PeriodUser::query()->create([
            'period_id' => $this->period->id,
            'user_id' => $anggotaPemtek->id,
            'division_id' => $this->divPemtek->id,
            'position' => DivisionPosition::Anggota,
        ]);

        PeriodUser::query()->create([
            'period_id' => $this->period->id,
            'user_id' => $anggotaPsdm->id,
            'division_id' => $this->divPsdm->id,
            'position' => DivisionPosition::Anggota,
        ]);

        // Both Kadiv PEMTEK and Anggota PEMTEK can access core system management routes
        foreach ([$kadivPemtek, $anggotaPemtek] as $pemtekUser) {
            $this->actingAs($pemtekUser)->get(route('dashboard.admin.users.index'))->assertOk();
            $this->actingAs($pemtekUser)->get(route('dashboard.admin.periods.index'))->assertOk();
            $this->actingAs($pemtekUser)->get(route('dashboard.admin.prokers.index'))->assertOk();
            $this->actingAs($pemtekUser)->get(route('dashboard.admin.site-settings.index'))->assertOk();
        }

        // Non-PEMTEK regular Anggota is still blocked (403)
        $this->actingAs($anggotaPsdm)->get(route('dashboard.admin.users.index'))->assertForbidden();
        $this->actingAs($anggotaPsdm)->get(route('dashboard.admin.periods.index'))->assertForbidden();

        // Kadiv PEMTEK (BPH Umum) does NOT see self-plotting menu, sees Organisasi & Plotting Proker (BPH)
        $this->actingAs($kadivPemtek)
            ->get(route('dashboard.pengurus.index'))
            ->assertOk()
            ->assertDontSee(route('dashboard.pengurus.plotting.index'))
            ->assertSee('Organisasi')
            ->assertSee(route('dashboard.plotting.index'));

        // Anggota PEMTEK (1st/2nd period) sees both Organisasi AND self-plotting
        $this->actingAs($anggotaPemtek)
            ->get(route('dashboard.pengurus.index'))
            ->assertOk()
            ->assertSee(route('dashboard.pengurus.plotting.index'))
            ->assertSee('Organisasi');
    }

    public function test_forgot_password_with_nim_and_subdivision_position_constraints(): void
    {
        // Login page includes PWA manifest & forgot password link
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('manifest.webmanifest')
            ->assertSee('Lupa password?');

        // Subdivision only allows Kepala Subdivisi & Anggota
        $mediatek = Division::query()->create(['name' => 'Media & Teknologi', 'slug' => 'media-teknologi', 'short_name' => 'MEDIATEK']);
        $subPemtek = Division::query()->create([
            'parent_id' => $mediatek->id,
            'name' => 'Pengembangan Teknologi',
            'slug' => 'sub-pemtek',
            'short_name' => 'PEMTEK',
        ]);

        $this->assertSame(
            [DivisionPosition::KetuaUmum, DivisionPosition::Sekretaris, DivisionPosition::Bendahara],
            $this->divBph->allowedPositions()
        );
        $this->assertSame(
            [DivisionPosition::KepalaSubdivisi, DivisionPosition::Anggota],
            $subPemtek->allowedPositions()
        );
        $this->assertSame(
            [DivisionPosition::KepalaDivisi, DivisionPosition::Anggota],
            $mediatek->allowedPositions()
        );

        // Forgot password flow via NIM
        Mail::fake();
        $user = User::factory()->create([
            'role' => UserRole::Pengurus,
            'nim' => '242410102077',
            'email' => '242410102077@mail.unej.ac.id',
            'is_active' => true,
        ]);

        $this->post(route('password.email'), ['identifier' => '242410102077'])
            ->assertSessionHas('status')
            ->assertSessionHas('cooldown', 60);

        $this->assertDatabaseHas('password_reset_tokens', ['email' => $user->email]);

        // Immediate second request hits 60s cooldown (does not send duplicate email)
        $this->post(route('password.email'), ['identifier' => '242410102077'])
            ->assertSessionHas('cooldown');

        // Personal Gmail login is rejected for Pengurus with campus email
        $personalPengurus = User::factory()->create([
            'role' => UserRole::Pengurus,
            'nim' => '242410102088',
            'email' => 'firsandian@gmail.com',
            'password' => Hash::make('Password123'),
            'is_active' => true,
        ]);

        $this->post(route('login.attempt'), [
            'email' => 'firsandian@gmail.com',
            'password' => 'Password123',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();

        // Weak password (< 8 chars or missing uppercase/number) is rejected on password update
        $this->actingAs($user)
            ->put(route('dashboard.account.password.update'), [
                'password' => 'weakpw',
                'password_confirmation' => 'weakpw',
            ])
            ->assertSessionHasErrors('password');
    }

    public function test_role_aware_guide_deep_links_and_system_tab_visibility(): void
    {
        $divMedsos = Division::query()->create(['name' => 'Media Sosial', 'slug' => 'media-sosial', 'short_name' => 'Medsos']);

        $anggota = User::factory()->create(['role' => UserRole::Pengurus, 'nim' => '262410102001', 'email' => '262410102001@mail.unej.ac.id', 'is_active' => true]);
        $medsos = User::factory()->create(['role' => UserRole::Pengurus, 'nim' => '252410102002', 'email' => '252410102002@mail.unej.ac.id', 'is_active' => true]);
        $bph = User::factory()->create(['role' => UserRole::Pengurus, 'nim' => '242410102003', 'email' => '242410102003@mail.unej.ac.id', 'is_active' => true]);
        $pemtek = User::factory()->create(['role' => UserRole::Pengurus, 'nim' => '242410102004', 'email' => '242410102004@mail.unej.ac.id', 'is_active' => true]);

        PeriodUser::query()->create(['period_id' => $this->period->id, 'user_id' => $anggota->id, 'division_id' => $this->divPsdm->id, 'position' => DivisionPosition::Anggota]);
        PeriodUser::query()->create(['period_id' => $this->period->id, 'user_id' => $medsos->id, 'division_id' => $divMedsos->id, 'position' => DivisionPosition::Anggota]);
        PeriodUser::query()->create(['period_id' => $this->period->id, 'user_id' => $bph->id, 'division_id' => $this->divBph->id, 'position' => DivisionPosition::KetuaUmum]);
        PeriodUser::query()->create(['period_id' => $this->period->id, 'user_id' => $pemtek->id, 'division_id' => $this->divPemtek->id, 'position' => DivisionPosition::Anggota]);

        // Regular anggota sees Mulai dari Tugas Anda but NOT Sistem & PEMTEK tab
        $this->actingAs($anggota)
            ->get(route('dashboard.guide.index'))
            ->assertOk()
            ->assertSee('Buku Saku Pengurus HIMATIF')
            ->assertSee('Mulai dari Tugas Anda')
            ->assertSee('Anggota - PSDM')
            ->assertDontSee('6. Sistem &amp; PEMTEK', false);

        // Deep-link tabs & sections return 200 OK
        $this->actingAs($medsos)
            ->get(route('dashboard.guide.index', ['tab' => 'publikasi']))
            ->assertOk()
            ->assertSee('Review Skrip &amp; Timeline Share', false)
            ->assertSee('Salin Ringkasan SOP ke WA');

        $this->actingAs($pemtek)
            ->get(route('dashboard.guide.index', ['tab' => 'layanan', 'section' => 'sertifikat']))
            ->assertOk()
            ->assertSee('6. Sistem &amp; PEMTEK', false)
            ->assertSee('E-Sertifikat Dinamis (HTML5 Canvas)');

        $this->actingAs($bph)
            ->get(route('dashboard.guide.index', ['tab' => 'sistem']))
            ->assertOk()
            ->assertSee('6. Sistem &amp; PEMTEK', false)
            ->assertSee('Panel Plotting &amp; ACC Final', false);
    }

    public function test_interactive_tour_adapts_steps_by_role_and_tenure(): void
    {
        $divMedsos = Division::query()->create(['name' => 'Media Sosial', 'slug' => 'media-sosial', 'short_name' => 'Medsos']);

        $newMember = User::factory()->create([
            'role' => UserRole::Pengurus,
            'nim' => '262410102010',
            'email' => '262410102010@mail.unej.ac.id',
            'year_entry' => 2026,
            'is_active' => true,
            'onboarded_at' => now(),
            'tour_completed_at' => null,
        ]);
        $bph = User::factory()->create([
            'role' => UserRole::Pengurus,
            'nim' => '242410102011',
            'email' => '242410102011@mail.unej.ac.id',
            'year_entry' => 2024,
            'is_active' => true,
            'onboarded_at' => now(),
            'tour_completed_at' => null,
        ]);
        $medsos = User::factory()->create([
            'role' => UserRole::Pengurus,
            'nim' => '252410102012',
            'email' => '252410102012@mail.unej.ac.id',
            'year_entry' => 2025,
            'is_active' => true,
            'onboarded_at' => now(),
            'tour_completed_at' => null,
        ]);
        $senior = User::factory()->create([
            'role' => UserRole::Pengurus,
            'nim' => '242410102013',
            'email' => '242410102013@mail.unej.ac.id',
            'year_entry' => 2024,
            'is_active' => true,
            'onboarded_at' => now(),
            'tour_completed_at' => null,
        ]);

        PeriodUser::query()->create(['period_id' => $this->period->id, 'user_id' => $newMember->id, 'division_id' => $this->divPsdm->id, 'position' => DivisionPosition::Anggota]);
        PeriodUser::query()->create(['period_id' => $this->period->id, 'user_id' => $bph->id, 'division_id' => $this->divBph->id, 'position' => DivisionPosition::KetuaUmum]);
        PeriodUser::query()->create(['period_id' => $this->period->id, 'user_id' => $medsos->id, 'division_id' => $divMedsos->id, 'position' => DivisionPosition::Anggota]);
        PeriodUser::query()->create(['period_id' => $this->period->id, 'user_id' => $senior->id, 'division_id' => $this->divPsdm->id, 'position' => DivisionPosition::Anggota]);

        // Period 1 member sees self-plotting tour step
        $this->actingAs($newMember)
            ->get(route('dashboard.pengurus.index'))
            ->assertOk()
            ->assertSee('Plotting Kepanitiaan Proker');

        // BPH Umum sees Panel Plotting step instead of self-plotting
        $this->actingAs($bph)
            ->get(route('dashboard.pengurus.index'))
            ->assertOk()
            ->assertSee('Monitoring BPH', false)
            ->assertDontSee('Plotting Kepanitiaan Proker');

        // Medsos sees Timeline Share step
        $this->actingAs($medsos)
            ->get(route('dashboard.pengurus.index'))
            ->assertOk()
            ->assertSee('Timeline Share (IG', false);

        // 3rd-period member does NOT see self-plotting tour step
        $this->actingAs($senior)
            ->get(route('dashboard.pengurus.index'))
            ->assertOk()
            ->assertDontSee('Plotting Kepanitiaan Proker');
    }

    public function test_adoption_monitor_tracks_web_push_subscriptions_and_filters_no_push(): void
    {
        $pemtek = User::factory()->create(['role' => UserRole::Pengurus, 'name' => 'Viewer PEMTEK', 'nim' => '242410102020', 'email' => '242410102020@mail.unej.ac.id', 'is_active' => true]);
        $pushActive = User::factory()->create(['role' => UserRole::Pengurus, 'name' => 'Pengurus Push Aktif', 'nim' => '242410102021', 'email' => '242410102021@mail.unej.ac.id', 'is_active' => true]);
        $noPush = User::factory()->create(['role' => UserRole::Pengurus, 'name' => 'Pengurus Belum Push', 'nim' => '252410102022', 'email' => '252410102022@mail.unej.ac.id', 'is_active' => true]);

        PeriodUser::query()->create(['period_id' => $this->period->id, 'user_id' => $pemtek->id, 'division_id' => $this->divPemtek->id, 'position' => DivisionPosition::Anggota]);
        PeriodUser::query()->create(['period_id' => $this->period->id, 'user_id' => $pushActive->id, 'division_id' => $this->divPsdm->id, 'position' => DivisionPosition::Anggota]);
        PeriodUser::query()->create(['period_id' => $this->period->id, 'user_id' => $noPush->id, 'division_id' => $this->divPsdm->id, 'position' => DivisionPosition::Anggota]);

        $pushActive->pushSubscriptions()->create([
            'endpoint' => 'https://fcm.googleapis.com/fcm/send/test-endpoint-1',
            'endpoint_hash' => hash('sha256', 'https://fcm.googleapis.com/fcm/send/test-endpoint-1'),
            'public_key' => 'test-public-key',
            'auth_token' => 'test-auth-token',
        ]);

        $this->actingAs($pemtek)
            ->get(route('dashboard.adoption.index'))
            ->assertOk()
            ->assertSee('Notif Push HP')
            ->assertSee('Kelola &amp; Import Anggota', false)
            ->assertSee('Pengurus Push Aktif')
            ->assertSee('Pengurus Belum Push');

        $this->actingAs($pemtek)
            ->get(route('dashboard.adoption.index', ['filter' => 'no_push']))
            ->assertOk()
            ->assertSee('Pengurus Belum Push')
            ->assertDontSee('Pengurus Push Aktif');
    }

    public function test_external_committee_dashboard_displays_help_button(): void
    {
        $proker = Proker::query()->create([
            'period_id' => $this->period->id,
            'division_id' => $this->divPsdm->id,
            'name' => 'TIC 2026',
            'slug' => 'tic-2026',
            'status' => true,
            'allows_external_committee' => true,
        ]);
        $pddDiv = ProkerDivision::query()->create([
            'proker_id' => $proker->id,
            'name' => 'SIE. PDD',
            'slug' => 'sie-pdd-help-test',
            'is_bph_proker' => false,
            'is_active' => true,
        ]);
        $external = User::factory()->create([
            'role' => UserRole::External,
            'nim' => '242410109911',
            'email' => '242410109911@mail.unej.ac.id',
            'is_active' => true,
        ]);
        ProkerUser::query()->create([
            'proker_id' => $proker->id,
            'proker_division_id' => $pddDiv->id,
            'user_id' => $external->id,
            'name' => $external->name,
            'nim' => $external->nim,
            'level' => ProkerMemberLevel::Anggota,
            'status' => ProkerAssignmentStatus::Ditetapkan,
            'assigned_by' => 'external',
        ]);

        $this->actingAs($external)
            ->get(route('dashboard.external.index'))
            ->assertOk()
            ->assertSee('Cara Pakai Portal');
    }

    public function test_keanggotaan_shows_active_inactive_stats_filters_and_excludes_admin(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin, 'name' => 'BreakGlass Admin', 'is_active' => true]);
        $pemtek = User::factory()->create(['role' => UserRole::Pengurus, 'name' => 'Operator PEMTEK', 'nim' => '242410102030', 'email' => '242410102030@mail.unej.ac.id', 'is_active' => true]);
        $inactive = User::factory()->create(['role' => UserRole::Pengurus, 'name' => 'Pengurus Nonaktif Test', 'nim' => '242410102031', 'email' => '242410102031@mail.unej.ac.id', 'is_active' => false]);

        $divMediatek = Division::query()->create(['name' => 'Media dan Teknologi', 'slug' => 'media-teknologi', 'short_name' => 'MEDIATEK', 'sort_order' => 3]);
        $subMedfo = Division::query()->create(['name' => 'Media Informasi', 'slug' => 'media-informasi', 'short_name' => 'Medfo', 'parent_id' => $divMediatek->id, 'sort_order' => 1]);
        $medfoMember = User::factory()->create(['role' => UserRole::Pengurus, 'name' => 'Anggota Subdiv Medfo', 'nim' => '252410102032', 'email' => '252410102032@mail.unej.ac.id', 'is_active' => true]);

        PeriodUser::query()->create(['period_id' => $this->period->id, 'user_id' => $pemtek->id, 'division_id' => $this->divPemtek->id, 'position' => DivisionPosition::Anggota]);
        PeriodUser::query()->create(['period_id' => $this->period->id, 'user_id' => $inactive->id, 'division_id' => $this->divPsdm->id, 'position' => DivisionPosition::Anggota]);
        PeriodUser::query()->create(['period_id' => $this->period->id, 'user_id' => $medfoMember->id, 'division_id' => $subMedfo->id, 'position' => DivisionPosition::Anggota]);

        $this->actingAs($pemtek)
            ->get(route('dashboard.admin.users.index'))
            ->assertOk()
            ->assertSee('Total Pengurus')
            ->assertSee('2 aktif | 1 nonaktif')
            ->assertSee('Status Aktif')
            ->assertSee('Status Nonaktif')
            ->assertDontSee($admin->name);

        $this->actingAs($pemtek)
            ->get(route('dashboard.admin.users.index', ['status' => 'active']))
            ->assertOk()
            ->assertSee('Anggota Subdiv Medfo')
            ->assertDontSee('Pengurus Nonaktif Test');

        $this->actingAs($pemtek)
            ->get(route('dashboard.admin.users.index', ['status' => 'inactive']))
            ->assertOk()
            ->assertSee('Pengurus Nonaktif Test')
            ->assertDontSee('Anggota Subdiv Medfo');

        // Filtering by parent division includes child subdivision members
        $this->actingAs($pemtek)
            ->get(route('dashboard.admin.users.index', ['division_id' => $divMediatek->id]))
            ->assertOk()
            ->assertSee('Anggota Subdiv Medfo')
            ->assertDontSee('Pengurus Nonaktif Test');
    }

    public function test_keanggotaan_org_chart_renders_hierarchy_and_respects_status_filter(): void
    {
        $pemtek = User::factory()->create(['role' => UserRole::Pengurus, 'name' => 'Viewer Org Chart', 'nim' => '242410102040', 'email' => '242410102040@mail.unej.ac.id', 'is_active' => true]);
        $ketum = User::factory()->create(['role' => UserRole::Pengurus, 'name' => 'Budi Ketum', 'nim' => '242410102041', 'email' => '242410102041@mail.unej.ac.id', 'is_active' => true]);
        $sekre = User::factory()->create(['role' => UserRole::Pengurus, 'name' => 'Siti Sekre', 'nim' => '242410102042', 'email' => '242410102042@mail.unej.ac.id', 'is_active' => true]);
        $bendahara = User::factory()->create(['role' => UserRole::Pengurus, 'name' => 'Dewi Bendahara', 'nim' => '242410102043', 'email' => '242410102043@mail.unej.ac.id', 'is_active' => true]);
        $divMediatek = Division::query()->create(['name' => 'Media dan Teknologi', 'slug' => 'media-teknologi', 'short_name' => 'MEDIATEK', 'sort_order' => 3]);
        $subMedfo = Division::query()->create(['name' => 'Media Informasi', 'slug' => 'media-informasi', 'short_name' => 'Medfo', 'parent_id' => $divMediatek->id, 'sort_order' => 1]);
        $kadiv = User::factory()->create(['role' => UserRole::Pengurus, 'name' => 'Andi Kadiv Mediatek', 'nim' => '242410102044', 'email' => '242410102044@mail.unej.ac.id', 'is_active' => true]);
        $kasubdiv = User::factory()->create(['role' => UserRole::Pengurus, 'name' => 'Rina Kasubdiv Medfo', 'nim' => '252410102045', 'email' => '252410102045@mail.unej.ac.id', 'is_active' => true]);
        $anggotaNonaktif = User::factory()->create(['role' => UserRole::Pengurus, 'name' => 'Fajar Nonaktif Medfo', 'nim' => '242410102046', 'email' => '242410102046@mail.unej.ac.id', 'is_active' => false]);

        PeriodUser::query()->create(['period_id' => $this->period->id, 'user_id' => $pemtek->id, 'division_id' => $this->divPemtek->id, 'position' => DivisionPosition::Anggota]);
        PeriodUser::query()->create(['period_id' => $this->period->id, 'user_id' => $ketum->id, 'division_id' => $this->divBph->id, 'position' => DivisionPosition::KetuaUmum]);
        PeriodUser::query()->create(['period_id' => $this->period->id, 'user_id' => $sekre->id, 'division_id' => $this->divBph->id, 'position' => DivisionPosition::Sekretaris]);
        PeriodUser::query()->create(['period_id' => $this->period->id, 'user_id' => $bendahara->id, 'division_id' => $this->divBph->id, 'position' => DivisionPosition::Bendahara]);
        PeriodUser::query()->create(['period_id' => $this->period->id, 'user_id' => $kadiv->id, 'division_id' => $divMediatek->id, 'position' => DivisionPosition::KepalaDivisi]);
        PeriodUser::query()->create(['period_id' => $this->period->id, 'user_id' => $kasubdiv->id, 'division_id' => $subMedfo->id, 'position' => DivisionPosition::KepalaSubdivisi]);
        PeriodUser::query()->create(['period_id' => $this->period->id, 'user_id' => $anggotaNonaktif->id, 'division_id' => $subMedfo->id, 'position' => DivisionPosition::Anggota]);

        $this->actingAs($pemtek)
            ->get(route('dashboard.admin.users.index', ['view' => 'org']))
            ->assertOk()
            ->assertSee('Ketua Umum')
            ->assertSee('Budi Ketum')
            ->assertSee('Siti Sekre')
            ->assertSee('Dewi Bendahara')
            ->assertSee('Andi Kadiv Mediatek')
            ->assertSee('Rina Kasubdiv Medfo')
            ->assertSee('Fajar Nonaktif Medfo');

        $this->actingAs($pemtek)
            ->get(route('dashboard.admin.users.index', ['view' => 'org', 'status' => 'active']))
            ->assertOk()
            ->assertSee('Andi Kadiv Mediatek')
            ->assertSee('Rina Kasubdiv Medfo')
            ->assertDontSee('Fajar Nonaktif Medfo');
    }

    public function test_bulk_import_handles_exported_csv_with_or_without_id_column_and_export_includes_period_division_position(): void
    {
        $pemtek = User::factory()->create(['role' => UserRole::Pengurus, 'is_active' => true, 'nim' => '242410102056']);
        PeriodUser::query()->create(['period_id' => $this->period->id, 'user_id' => $pemtek->id, 'division_id' => $this->divPemtek->id, 'position' => DivisionPosition::KepalaSubdivisi]);

        // 1. Legacy exported CSV format (starts with ID column) must import with 0 skipped
        $legacyCsv = implode("\n", [
            'ID,Nama,NIM,Email,Role,Status',
            '107,Budi Santoso,262410102001,262410102001@mail.unej.ac.id,pengurus,Aktif',
            '108,Siti Rahma,262410102002,262410102002@mail.unej.ac.id,pengurus,Aktif',
        ]);

        $this->actingAs($pemtek)
            ->post(route('dashboard.admin.users.bulk-import'), [
                'period_id' => $this->period->id,
                'default_division_id' => $this->divPsdm->id,
                'raw_lines' => $legacyCsv,
            ])
            ->assertRedirect()
            ->assertSessionHas('type', 'success');

        $this->assertDatabaseHas('users', ['nim' => '262410102001', 'name' => 'Budi Santoso']);
        $this->assertDatabaseHas('users', ['nim' => '262410102002', 'name' => 'Siti Rahma']);

        // 2. Export XLSX per period for Pengurus includes Nama, NIM, Email, Divisi, Jabatan, Peran, Status, Periode
        $response = $this->actingAs($pemtek)
            ->get(route('dashboard.admin.users.export', ['period_id' => $this->period->id, 'role' => 'pengurus']));

        $response->assertOk();
        $this->assertStringContainsString('pengurus-himatif-2026-2027.xlsx', (string) $response->headers->get('content-disposition'));
        $xlsxXml = $this->extractXlsxXml($response->streamedContent());
        $this->assertStringContainsString('Nama Lengkap', $xlsxXml);
        $this->assertStringContainsString('Divisi / Proker', $xlsxXml);
        $this->assertStringContainsString('Jabatan', $xlsxXml);
        $this->assertStringContainsString('Periode', $xlsxXml);
        $this->assertStringContainsString('Budi Santoso', $xlsxXml);
        $this->assertStringContainsString('PSDM', $xlsxXml);
        $this->assertStringContainsString('Kepala Subdivisi', $xlsxXml);

        // 3. Export XLSX for Panitia Eksternal uses tailored filename and columns
        User::factory()->create([
            'role' => UserRole::External,
            'name' => 'Raka Panitia Luar',
            'nim' => '252410109999',
            'email' => '252410109999@mail.unej.ac.id',
            'is_active' => true,
        ]);

        $extResponse = $this->actingAs($pemtek)
            ->get(route('dashboard.admin.users.export', ['role' => 'external']));

        $extResponse->assertOk();
        $this->assertStringContainsString('panitia-eksternal-himatif.xlsx', (string) $extResponse->headers->get('content-disposition'));
        $extXlsxXml = $this->extractXlsxXml($extResponse->streamedContent());
        $this->assertStringContainsString('Proker Diikuti', $extXlsxXml);
        $this->assertStringContainsString('Divisi / Sie', $extXlsxXml);
        $this->assertStringContainsString('Raka Panitia Luar', $extXlsxXml);
        $this->assertStringNotContainsString('Budi Santoso', $extXlsxXml);
    }

    private function extractXlsxXml(string $binary): string
    {
        $tmpPath = tempnam(sys_get_temp_dir(), 'xlsx_test_');
        file_put_contents($tmpPath, $binary);

        $zip = new \ZipArchive;
        $opened = $zip->open($tmpPath);
        $this->assertTrue($opened === true, 'Expected valid XLSX zip archive.');

        $xml = (string) $zip->getFromName('xl/worksheets/sheet1.xml')
            .(string) $zip->getFromName('xl/sharedStrings.xml');

        $zip->close();
        @unlink($tmpPath);

        return $xml;
    }
}
