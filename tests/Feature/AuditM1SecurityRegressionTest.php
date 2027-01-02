<?php

namespace Tests\Feature;

use App\Enums\DivisionPosition;
use App\Enums\ProkerAssignmentStatus;
use App\Enums\ProkerMemberLevel;
use App\Enums\UserRole;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Models\Certificate;
use App\Models\Division;
use App\Models\Period;
use App\Models\Proker;
use App\Models\ProkerDivision;
use App\Models\ProkerUser;
use App\Models\User;
use App\Services\ExternalCommitteeAccountService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Factory as HttpClientFactory;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AuditM1SecurityRegressionTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $nim, UserRole $role = UserRole::Pengurus, array $extra = []): User
    {
        return User::query()->create(array_merge([
            'role' => $role,
            'name' => 'Pengguna Uji',
            'nim' => $nim,
            'email' => "{$nim}@mail.unej.ac.id",
            'password' => 'Password123',
            'is_active' => true,
            'must_change_password' => false,
            'password_set_at' => now(),
            'onboarded_at' => now(),
            'year_entry' => (int) now()->year,
        ], $extra));
    }

    private function baseEnv(): array
    {
        $period = Period::query()->create([
            'name' => 'HIMATIF Uji',
            'slug' => (string) now()->year,
            'is_active' => true,
        ]);

        $bph = Division::query()->create([
            'name' => 'Badan Pengurus Harian',
            'slug' => 'badan-pengurus-harian',
            'short_name' => 'BPH',
            'is_active' => true,
            'sort_order' => 1,
        ]);
        $pemtek = Division::query()->create([
            'name' => 'Pengembangan Teknologi',
            'slug' => 'pengembangan-teknologi',
            'short_name' => 'PEMTEK',
            'is_active' => true,
            'sort_order' => 2,
        ]);
        $psdm = Division::query()->create([
            'name' => 'Pengembangan SDM',
            'slug' => 'psdm',
            'short_name' => 'PSDM',
            'is_active' => true,
            'sort_order' => 3,
        ]);

        $siePdd = ProkerDivision::query()->firstOrCreate(
            ['slug' => 'pdd'],
            ['name' => 'SIE PDD', 'is_bph_proker' => false, 'is_active' => true, 'sort_order' => 2]
        );
        $sieBph = ProkerDivision::query()->firstOrCreate(
            ['slug' => 'ketua-panitia'],
            ['name' => 'Ketua Panitia', 'is_bph_proker' => true, 'is_active' => true, 'sort_order' => 1]
        );

        return compact('period', 'bph', 'pemtek', 'psdm', 'siePdd', 'sieBph');
    }

    public function test_m1_01_external_member_of_ithings_and_pemilu_prokers_is_blocked_from_all_admin_gates(): void
    {
        $env = $this->baseEnv();

        $ithingsProker = Proker::query()->create([
            'period_id' => $env['period']->id,
            'name' => 'iThings Uji',
            'slug' => 'ithings-uji',
            'status' => true,
            'allows_external_committee' => true,
        ]);
        $pemiluProker = Proker::query()->create([
            'period_id' => $env['period']->id,
            'name' => 'Pemilu Uji',
            'slug' => 'pemilu-uji',
            'status' => true,
            'allows_external_committee' => true,
        ]);

        $external = $this->makeUser('990100000011', UserRole::External, ['password_set_at' => null, 'onboarded_at' => null]);
        ProkerUser::query()->create([
            'proker_id' => $ithingsProker->id,
            'proker_division_id' => $env['siePdd']->id,
            'user_id' => $external->id,
            'name' => $external->name,
            'nim' => $external->nim,
            'level' => ProkerMemberLevel::Anggota,
            'status' => ProkerAssignmentStatus::Ditetapkan,
            'assigned_by' => 'external',
        ]);
        // Simulasi baris korup yang mengangkat External menjadi CO/BPH Proker Pemilu
        ProkerUser::query()->create([
            'proker_id' => $pemiluProker->id,
            'proker_division_id' => $env['sieBph']->id,
            'user_id' => $external->id,
            'name' => $external->name,
            'nim' => $external->nim,
            'level' => ProkerMemberLevel::BphProker,
            'status' => ProkerAssignmentStatus::Ditetapkan,
            'assigned_by' => 'external',
        ]);

        foreach ([
            'manage-ithings',
            'manage-pemilu',
            'manage-pemilu-full',
            'manage-certificates',
            'manage-forms',
            'manage-short-urls',
            'manage-publication',
            'manage-system',
            'manage-system-critical',
            'manage-plotting',
        ] as $gate) {
            $this->assertFalse($external->fresh()->can($gate), "External tidak boleh lolos gate {$gate}");
        }
        $this->assertFalse($external->fresh()->canManageIthingsSettings());
        $this->assertSame([], $external->fresh()->managedBphProkerIds());

        $this->actingAs($external)
            ->get(route('dashboard.admin.ithings-orders.index'))
            ->assertForbidden();
        $this->actingAs($external)
            ->get(route('dashboard.admin.ithings-orders.export'))
            ->assertForbidden();
        $this->actingAs($external)
            ->get(route('dashboard.admin.ithings-orders.export-recap'))
            ->assertForbidden();
        $this->actingAs($external)
            ->get(route('dashboard.admin.ithings-products.index'))
            ->assertForbidden();
        $this->actingAs($external)
            ->get(route('dashboard.admin.elections.index'))
            ->assertForbidden();
        $this->actingAs($external)
            ->get(route('dashboard.admin.certificates.index'))
            ->assertForbidden();

        // Positif: pengurus internal resmi di proker iThings tetap bisa mengakses backoffice iThings
        $internal = $this->makeUser('990100000012');
        $internal->periodAssignments()->create([
            'period_id' => $env['period']->id,
            'division_id' => $env['psdm']->id,
            'position' => DivisionPosition::Anggota,
        ]);
        ProkerUser::query()->create([
            'proker_id' => $ithingsProker->id,
            'proker_division_id' => $env['siePdd']->id,
            'user_id' => $internal->id,
            'name' => $internal->name,
            'nim' => $internal->nim,
            'level' => ProkerMemberLevel::Anggota,
            'status' => ProkerAssignmentStatus::Ditetapkan,
            'assigned_by' => 'bph_proker',
        ]);

        $this->assertTrue($internal->fresh()->can('manage-ithings'));
        $this->flushSession();
        $this->actingAs($internal)
            ->get(route('dashboard.admin.ithings-orders.index'))
            ->assertOk();
    }

    public function test_m1_02_external_imported_or_added_as_pengurus_is_converted_and_must_change_password(): void
    {
        $env = $this->baseEnv();

        $kasubdivPemtek = $this->makeUser('990100000020');
        $kasubdivPemtek->periodAssignments()->create([
            'period_id' => $env['period']->id,
            'division_id' => $env['pemtek']->id,
            'position' => DivisionPosition::KepalaSubdivisi,
        ]);

        // 1. Bulk import converts existing External account to Pengurus + must_change_password
        $extBulk = $this->makeUser('990100000021', UserRole::External, [
            'password_set_at' => null,
            'onboarded_at' => null,
        ]);

        $this->actingAs($kasubdivPemtek)->post(route('dashboard.admin.users.bulk-import'), [
            'period_id' => $env['period']->id,
            'raw_lines' => "Eks Eksternal, {$extBulk->nim}, PSDM, Anggota",
        ])->assertRedirect();

        $extBulk->refresh();
        $this->assertSame(UserRole::Pengurus, $extBulk->role);
        $this->assertTrue($extBulk->must_change_password);
        $this->assertNull($extBulk->onboarded_at);
        $this->assertSame(1, $extBulk->periodAssignments()->count());
        // Password lama BPH sudah dirotasi karena password_set_at sebelumnya null
        Auth::forgetGuards();
        $this->flushSession();
        $this->post('/login', ['email' => $extBulk->nim, 'password' => 'Password123'])
            ->assertSessionHasErrors('email');
        // Wajib onboarding saat mengakses dashboard
        $this->flushSession();
        $this->actingAs($extBulk)->get(route('dashboard.pengurus.index'))
            ->assertRedirect(route('dashboard.onboarding.show'));

        // 2. Single-add (store) converts existing External account cleanly
        $extSingle = $this->makeUser('990100000022', UserRole::External, [
            'password_set_at' => null,
            'onboarded_at' => null,
        ]);

        $this->flushSession();
        $this->actingAs($kasubdivPemtek)->post(route('dashboard.admin.users.store'), [
            'name' => 'Eks Eksternal Satuan',
            'nim' => $extSingle->nim,
            'email' => $extSingle->email,
            'password' => 'TempPass123',
            'period_id' => $env['period']->id,
            'division_id' => $env['psdm']->id,
            'position' => DivisionPosition::Anggota->value,
            'is_active' => 1,
        ])->assertRedirect(route('dashboard.admin.users.index'));

        $extSingle->refresh();
        $this->assertSame(UserRole::Pengurus, $extSingle->role);
        $this->assertTrue($extSingle->must_change_password);
        $this->assertSame(1, $extSingle->periodAssignments()->count());

        // 3. Defense-in-depth: stray period_user row on External never grants privileged gates
        $extStray = $this->makeUser('990100000023', UserRole::External, [
            'password_set_at' => null,
            'onboarded_at' => null,
        ]);
        $extStray->periodAssignments()->create([
            'period_id' => $env['period']->id,
            'division_id' => $env['pemtek']->id,
            'position' => DivisionPosition::KepalaSubdivisi,
        ]);
        $this->assertNull($extStray->fresh()->activePeriodAssignment());
        $this->assertFalse($extStray->fresh()->can('manage-system'));
        $this->assertFalse($extStray->fresh()->can('manage-system-critical'));
    }

    public function test_m1_02_non_critical_pemtek_cannot_convert_external_into_privileged_division(): void
    {
        $env = $this->baseEnv();

        $regularPemtek = $this->makeUser('990100000024');
        $regularPemtek->periodAssignments()->create([
            'period_id' => $env['period']->id,
            'division_id' => $env['pemtek']->id,
            'position' => DivisionPosition::Anggota,
        ]);

        $ext = $this->makeUser('990100000025', UserRole::External);

        $this->actingAs($regularPemtek)->post(route('dashboard.admin.users.store'), [
            'name' => 'Coba Eskalasi',
            'nim' => $ext->nim,
            'email' => $ext->email,
            'password' => 'TempPass123',
            'period_id' => $env['period']->id,
            'division_id' => $env['pemtek']->id,
            'position' => DivisionPosition::Anggota->value,
            'is_active' => 1,
        ])->assertForbidden();

        $this->assertSame(UserRole::External, $ext->fresh()->role);
    }

    public function test_m1_02_period_transfer_ignores_external_accounts(): void
    {
        $env = $this->baseEnv();
        $nextPeriod = Period::query()->create([
            'name' => 'HIMATIF Berikutnya',
            'slug' => (string) (now()->year + 1),
            'is_active' => false,
        ]);

        $admin = $this->makeUser('990100000026', UserRole::Admin, ['nim' => null, 'email' => 'admin.m102@audit.test']);
        $pengurus = $this->makeUser('990100000027');
        $pengurus->periodAssignments()->create([
            'period_id' => $env['period']->id,
            'division_id' => $env['psdm']->id,
            'position' => DivisionPosition::Anggota,
        ]);

        $extStray = $this->makeUser('990100000028', UserRole::External);
        $extStray->periodAssignments()->create([
            'period_id' => $env['period']->id,
            'division_id' => $env['psdm']->id,
            'position' => DivisionPosition::Anggota,
        ]);

        $this->actingAs($admin)->post(route('dashboard.admin.users.transfer.store'), [
            'source_period_id' => $env['period']->id,
            'target_period_id' => $nextPeriod->id,
            'user_ids' => [$pengurus->id, $extStray->id],
            'divisions' => [$pengurus->id => $env['psdm']->id, $extStray->id => $env['psdm']->id],
            'positions' => [$pengurus->id => DivisionPosition::Anggota->value, $extStray->id => DivisionPosition::Anggota->value],
        ])->assertRedirect();

        $this->assertSame(UserRole::External, $extStray->fresh()->role);
        $this->assertDatabaseMissing('period_user', ['period_id' => $nextPeriod->id, 'user_id' => $extStray->id]);
        $this->assertDatabaseHas('period_user', ['period_id' => $nextPeriod->id, 'user_id' => $pengurus->id]);
    }

    public function test_m1_03_placeholder_nims_never_merge_accounts_or_leak_certificates(): void
    {
        $env = $this->baseEnv();
        $prokerA = Proker::query()->create([
            'period_id' => $env['period']->id, 'name' => 'Proker A', 'slug' => 'proker-a',
            'status' => true, 'allows_external_committee' => true,
        ]);
        $prokerB = Proker::query()->create([
            'period_id' => $env['period']->id, 'name' => 'Proker B', 'slug' => 'proker-b',
            'status' => true, 'allows_external_committee' => true,
        ]);
        $admin = $this->makeUser('990100000030', UserRole::Admin, ['nim' => null, 'email' => 'admin.m103@audit.test']);
        $svc = app(ExternalCommitteeAccountService::class);

        $r1 = $svc->provisionForProker($prokerA, $env['siePdd'], [
            'name' => 'Tamu Satu', 'nim' => '-', 'email' => 'tamu1@audit.test',
        ], $admin);
        $r2 = $svc->provisionForProker($prokerB, $env['siePdd'], [
            'name' => 'Tamu Dua', 'nim' => '0', 'email' => 'tamu2@audit.test',
        ], $admin);
        $r3 = $svc->provisionForProker($prokerB, $env['siePdd'], [
            'name' => 'Tamu Tiga', 'nim' => '-', 'email' => 'tamu3@audit.test',
        ], $admin);

        // Semuanya harus menjadi akun terpisah dengan users.nim = null
        $this->assertNotSame($r1['user']->id, $r2['user']->id);
        $this->assertNotSame($r1['user']->id, $r3['user']->id);
        $this->assertNull($r1['user']->fresh()->nim);
        $this->assertNull($r2['user']->fresh()->nim);
        $this->assertNull($r3['user']->fresh()->nim);

        // Sertifikat lama dengan nim='-' atau '0' tidak boleh bocor ke akun eksternal ber-nim='-'
        $legacyExt = $this->makeUser('990100000031', UserRole::External, ['nim' => '-', 'email' => 'legacy.ext@audit.test']);
        $prokerA->prokerUsers()->create([
            'proker_division_id' => $env['siePdd']->id,
            'user_id' => $legacyExt->id,
            'name' => $legacyExt->name,
            'nim' => '-',
            'level' => ProkerMemberLevel::Anggota,
            'status' => ProkerAssignmentStatus::Ditetapkan,
            'assigned_by' => 'external',
        ]);
        Certificate::query()->create([
            'title' => 'Sertifikat Asing Strip',
            'category' => 'Peserta',
            'recipient_name' => 'Peserta Asing',
            'nim' => '-',
            'recipient_email' => 'asing@audit.test',
        ]);
        Certificate::query()->create([
            'title' => 'Sertifikat Sah Milik Legacy',
            'category' => 'Kepanitiaan',
            'recipient_name' => 'Pemilik Sah',
            'nim' => null,
            'recipient_email' => 'legacy.ext@audit.test',
        ]);

        $this->actingAs($legacyExt)
            ->get(route('dashboard.external.index'))
            ->assertOk()
            ->assertDontSee('Sertifikat Asing Strip')
            ->assertSee('Sertifikat Sah Milik Legacy');

        // Login & reset password via placeholder NIM tidak boleh mencocokkan akun lama ber-nim='-'
        Auth::forgetGuards();
        $this->flushSession();
        $this->post('/login', ['email' => '-', 'password' => 'Password123'])->assertSessionHasErrors('email');
        $this->post('/forgot-password', ['identifier' => '-'])->assertSessionHasErrors('identifier');

        // Pembuatan sertifikat menyimpan nim=null jika input placeholder '-' atau '0'
        $this->flushSession();
        $this->actingAs($admin)->post(route('dashboard.admin.certificates.store'), [
            'title' => 'Sertifikat Uji Placeholder',
            'category' => 'Peserta',
            'recipient_name' => 'Peserta Tanpa NIM',
            'nim' => '0',
            'file' => UploadedFile::fake()->create('cert.pdf', 10, 'application/pdf'),
        ])->assertRedirect();
        $this->assertDatabaseHas('certificates', [
            'title' => 'Sertifikat Uji Placeholder',
            'nim' => null,
        ]);

        // Helper tetap menerima NIM valid numerik maupun alfanumerik
        $this->assertSame('242410102055', User::normalizeValidNim('242410102055'));
        $this->assertSame('G6401201001', User::normalizeValidNim(' G6401 201001 '));
        $this->assertNull(User::normalizeValidNim('-'));
        $this->assertNull(User::normalizeValidNim('0'));
        $this->assertNull(User::normalizeValidNim('000000000000'));
        $this->assertNull(User::normalizeValidNim('n/a'));
    }

    public function test_m1_04_external_with_student_nim_is_bound_to_campus_email_and_blocks_personal_oauth(): void
    {
        $env = $this->baseEnv();
        $proker = Proker::query()->create([
            'period_id' => $env['period']->id, 'name' => 'Proker M104', 'slug' => 'proker-m104',
            'status' => true, 'allows_external_committee' => true,
        ]);
        $admin = $this->makeUser('990100000040', UserRole::Admin, ['nim' => null, 'email' => 'admin.m104@audit.test']);
        $svc = app(ExternalCommitteeAccountService::class);

        // 1. Pre-hijack attempt: student NIM + attacker personal email -> forced to <nim>@mail.unej.ac.id
        $res = $svc->provisionForProker($proker, $env['siePdd'], [
            'name' => 'Calon Panitia',
            'nim' => '990100000041',
            'email' => 'penyerang@gmail.test',
        ], $admin);

        $this->assertSame('990100000041@mail.unej.ac.id', $res['user']->fresh()->email);
        $this->assertTrue($res['is_unej_email']);

        // 2. Legacy corrupted External row with student NIM + personal email: blocked on Google OAuth & password login
        $legacy = $this->makeUser('990100000042', UserRole::External, ['email' => 'lama.pribadi@gmail.test']);
        $proker->prokerUsers()->create([
            'proker_division_id' => $env['siePdd']->id,
            'user_id' => $legacy->id,
            'name' => $legacy->name,
            'nim' => $legacy->nim,
            'level' => ProkerMemberLevel::Anggota,
            'status' => ProkerAssignmentStatus::Ditetapkan,
            'assigned_by' => 'external',
        ]);

        config(['services.google.client_id' => 'cid', 'services.google.client_secret' => 'sec']);
        Http::swap(new HttpClientFactory);
        Http::fake([
            'oauth2.googleapis.com/*' => Http::response(['access_token' => 'tok'], 200),
            'www.googleapis.com/*' => Http::response(['email' => 'lama.pribadi@gmail.test', 'email_verified' => true], 200),
        ]);
        $this->withSession(['google_oauth_state' => 'ST'])
            ->get('/auth/google/callback?state=ST&code=C')
            ->assertRedirect(route('login'));
        $this->assertGuest();

        $this->post('/login', ['email' => 'lama.pribadi@gmail.test', 'password' => 'Password123'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        // Positif 2a: pemilik NIM asli tetap bisa login lewat Google email kampus
        Http::swap(new HttpClientFactory);
        Http::fake([
            'oauth2.googleapis.com/*' => Http::response(['access_token' => 'tok'], 200),
            'www.googleapis.com/*' => Http::response(['email' => '990100000042@mail.unej.ac.id', 'email_verified' => true], 200),
        ]);
        $this->withSession(['google_oauth_state' => 'ST2'])
            ->get('/auth/google/callback?state=ST2&code=C2')
            ->assertRedirect(route('dashboard.external.index'));
        $this->assertAuthenticatedAs($legacy);

        // Positif 2b: tamu eksternal tanpa NIM mahasiswa tetap bisa memakai email pribadi via Google OAuth
        $guest = $svc->provisionForProker($proker, $env['siePdd'], [
            'name' => 'Tamu Non UNEJ',
            'nim' => '-',
            'email' => 'tamu.luar@gmail.test',
        ], $admin)['user'];
        Auth::forgetGuards();
        $this->flushSession();
        Http::swap(new HttpClientFactory);
        Http::fake([
            'oauth2.googleapis.com/*' => Http::response(['access_token' => 'tok'], 200),
            'www.googleapis.com/*' => Http::response(['email' => 'tamu.luar@gmail.test', 'email_verified' => true], 200),
        ]);
        $this->withSession(['google_oauth_state' => 'ST3'])
            ->get('/auth/google/callback?state=ST3&code=C3')
            ->assertRedirect(route('dashboard.external.index'));
        $this->assertAuthenticatedAs($guest);
    }

    public function test_m1_05_password_reset_url_is_locked_to_app_url_and_fails_closed_when_invalid(): void
    {
        $user = $this->makeUser('990100000051');

        // 1. Valid APP_URL -> ignores forged Host header completely
        config(['app.url' => 'https://v2.himatifunej.my.id']);
        $this->post('http://evil.example/forgot-password', ['identifier' => $user->nim])
            ->assertSessionHas('status');

        $messages = app('mail.manager')->mailer('array')->getSymfonyTransport()->messages()->all();
        $this->assertNotEmpty($messages);
        $html = (string) end($messages)->getOriginalMessage()->getHtmlBody();
        $this->assertStringContainsString('https://v2.himatifunej.my.id/reset-password/', $html);
        $this->assertStringNotContainsString('evil.example', $html);

        // 2. Empty or malformed APP_URL -> fails closed without issuing token
        DB::table('password_reset_tokens')->delete();
        config(['app.url' => '']);
        $this->post('/forgot-password', ['identifier' => $user->nim])
            ->assertSessionHasErrors('identifier');
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $user->email]);

        // 3. In production, localhost / non-dotted host fails closed
        $origEnv = $this->app['env'];
        $this->app['env'] = 'production';
        try {
            config(['app.url' => 'http://localhost']);
            $this->assertNull(PasswordResetController::resolveResetBaseUrl());
            config(['app.url' => 'http://127.0.0.1:8000']);
            $this->assertNull(PasswordResetController::resolveResetBaseUrl());
            config(['app.url' => 'https://user:pass@v2.himatifunej.my.id']);
            $this->assertNull(PasswordResetController::resolveResetBaseUrl());
            config(['app.url' => 'https://v2.himatifunej.my.id']);
            $this->assertSame('https://v2.himatifunej.my.id', PasswordResetController::resolveResetBaseUrl());
        } finally {
            $this->app['env'] = $origEnv;
        }
    }

    public function test_m1_06_current_password_required_onboarding_cannot_be_bypassed_and_google_only_has_safe_setup(): void
    {
        $env = $this->baseEnv();
        $admin = $this->makeUser('990100000060', UserRole::Admin, ['nim' => null, 'email' => 'admin.m106@audit.test', 'password_set_at' => null]);

        // 1. UserController@store sets must_change_password = true for new pengurus
        $this->actingAs($admin)->post(route('dashboard.admin.users.store'), [
            'name' => 'Pengurus Baru Admin',
            'nim' => '990100000061',
            'email' => '990100000061@mail.unej.ac.id',
            'password' => 'AwalAdmin123',
            'period_id' => $env['period']->id,
            'division_id' => $env['psdm']->id,
            'position' => DivisionPosition::Anggota->value,
            'is_active' => 1,
        ])->assertRedirect();

        $newPengurus = User::query()->where('nim', '990100000061')->firstOrFail();
        $this->assertTrue($newPengurus->must_change_password);

        // 2. must_change_password pengurus CANNOT bypass onboarding via PUT /dashboard/akun/password
        $this->flushSession();
        $this->actingAs($newPengurus)->put(route('dashboard.account.password.update'), [
            'password' => 'BypassPass123',
            'password_confirmation' => 'BypassPass123',
        ])->assertRedirect(route('dashboard.onboarding.show'));
        $this->assertTrue($newPengurus->fresh()->must_change_password);
        $this->assertNull($newPengurus->fresh()->onboarded_at);

        // 3. Google-only / password_set_at=null user MUST provide current_password & session_password
        $googleOnly = $this->makeUser('990100000062', UserRole::Pengurus, [
            'password_set_at' => null,
            'onboarded_at' => now(),
            'must_change_password' => false,
        ]);
        $this->flushSession();
        $this->actingAs($googleOnly)->put(route('dashboard.account.password.update'), [
            'password' => 'TanpaLama123',
            'password_confirmation' => 'TanpaLama123',
        ])->assertSessionHasErrors('current_password');
        $this->assertTrue(Hash::check('Password123', $googleOnly->fresh()->password));

        $this->actingAs($googleOnly)->post(route('dashboard.account.logout-other-devices'), [])
            ->assertSessionHasErrors('session_password');

        // 4. Already-onboarded pengurus CANNOT replay POST /dashboard/onboarding to overwrite password
        $this->actingAs($googleOnly)->post(route('dashboard.onboarding.complete'), [
            'password' => 'ReplayOnboard123',
            'password_confirmation' => 'ReplayOnboard123',
        ])->assertForbidden();
        $this->assertTrue(Hash::check('Password123', $googleOnly->fresh()->password));

        // 5. Admin with password_set_at=null ALSO must supply current_password
        $this->flushSession();
        $this->actingAs($admin)->put(route('dashboard.account.password.update'), [
            'password' => 'AmbilAdmin123',
            'password_confirmation' => 'AmbilAdmin123',
        ])->assertSessionHasErrors('current_password');

        // 6. Safe path for Google-only user: sendPasswordSetupLink sends locked APP_URL token to email
        config(['app.url' => 'https://v2.himatifunej.my.id']);
        $this->flushSession();
        $this->actingAs($googleOnly)
            ->get(route('dashboard.account.show'))
            ->assertOk()
            ->assertSee('Kirim Tautan Atur Password ke Email');

        $this->actingAs($googleOnly)
            ->post(route('dashboard.account.password-setup-link'))
            ->assertRedirect(route('dashboard.account.show'))
            ->assertSessionHas('type', 'success');

        $messages = app('mail.manager')->mailer('array')->getSymfonyTransport()->messages()->all();
        $this->assertNotEmpty($messages);
        $html = (string) end($messages)->getOriginalMessage()->getHtmlBody();
        $this->assertSame(1, preg_match('#https://v2\.himatifunej\.my\.id/reset-password/([A-Za-z0-9]+)#', $html, $m));

        Auth::forgetGuards();
        $this->flushSession();
        $this->post(route('password.update'), [
            'token' => $m[1],
            'email' => $googleOnly->email,
            'password' => 'GoogleBaru123',
            'password_confirmation' => 'GoogleBaru123',
        ])->assertRedirect(route('login'));

        $googleOnly->refresh();
        $this->assertNotNull($googleOnly->password_set_at);
        $this->assertTrue(Hash::check('GoogleBaru123', $googleOnly->password));

        // 7. Legitimate user with current_password can still change password normally
        $this->flushSession();
        $this->actingAs($googleOnly)->put(route('dashboard.account.password.update'), [
            'current_password' => 'GoogleBaru123',
            'password' => 'GoogleBaru456',
            'password_confirmation' => 'GoogleBaru456',
        ])->assertRedirect(route('dashboard.account.show'));
        $this->assertTrue(Hash::check('GoogleBaru456', $googleOnly->fresh()->password));
    }
}
