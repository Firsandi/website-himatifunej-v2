<?php

namespace Tests\Feature;

use App\Enums\DivisionPosition;
use App\Enums\UserRole;
use App\Mail\WelcomePengurusMail;
use App\Models\Division;
use App\Models\Period;
use App\Models\PeriodUser;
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
            ->assertSee('Panduan Portal Internal');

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

        // Kadiv PEMTEK (BPH Umum) does NOT see self-plotting menu, sees Organisasi (PEMTEK) & Panel Plotting BPH
        $this->actingAs($kadivPemtek)
            ->get(route('dashboard.pengurus.index'))
            ->assertOk()
            ->assertDontSee('Plotting Proker')
            ->assertSee('Organisasi (PEMTEK)')
            ->assertSee('Panel Plotting BPH');

        // Anggota PEMTEK (1st/2nd period) sees both Organisasi (PEMTEK) AND self-plotting
        $this->actingAs($anggotaPemtek)
            ->get(route('dashboard.pengurus.index'))
            ->assertOk()
            ->assertSee('Plotting Proker')
            ->assertSee('Organisasi (PEMTEK)');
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
}
