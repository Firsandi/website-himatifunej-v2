<?php

namespace Tests\Feature;

use App\Enums\EmailStatus;
use App\Enums\StudentStatus;
use App\Enums\UserRole;
use App\Mail\PemiluTokenMail;
use App\Models\AlumniReview;
use App\Models\Election;
use App\Models\IthingsCategory;
use App\Models\NimRecord;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class Fase6AdminModulesTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): User
    {
        return User::query()->create([
            'name' => 'Admin Fase 6',
            'email' => 'admin6@himatif.test',
            'nim' => '232410102090',
            'password' => Hash::make('secret123'),
            'role' => UserRole::Admin,
            'is_active' => true,
        ]);
    }

    public function test_admin_can_manage_pemilu_candidates_voters_and_send_token_emails(): void
    {
        $admin = $this->createAdmin();
        $this->actingAs($admin);

        // Create election
        $this->post(route('dashboard.admin.elections.store'), [
            'year' => 2027,
            'theme' => 'Demokrasi Digital',
            'campaign_start_at' => '2027-01-01T08:00',
            'voting_start_at' => '2027-01-05T08:00',
            'voting_end_at' => '2027-01-06T17:00',
            'is_active' => 1,
        ])->assertRedirect();

        $election = Election::query()->where('year', 2027)->firstOrFail();
        $this->assertTrue($election->is_active);
        $this->get(route('dashboard.admin.elections.show', $election))->assertOk();

        // Add candidate
        $this->post(route('dashboard.admin.elections.candidates.store', $election), [
            'nomor_urut' => 1,
            'nama' => 'Budi & Sari',
            'nim' => '232410102001',
            'visi' => 'HIMATIF Berkemajuan',
            'misi_text' => "Misi Satu\nMisi Dua",
        ])->assertRedirect(route('dashboard.admin.elections.candidates.index', $election));

        $this->assertDatabaseHas('election_candidates', [
            'election_id' => $election->id,
            'nama' => 'Budi & Sari',
        ]);

        // Seed eligible active TI records & ineligible records in nim_records
        NimRecord::query()->create(['nim' => '242410102011', 'name' => 'TI Aktif 1', 'angkatan' => '2024', 'status' => StudentStatus::Aktif]);
        NimRecord::query()->create(['nim' => '242410102022', 'name' => 'TI Aktif 2', 'angkatan' => '2024', 'status' => StudentStatus::Aktif]);
        NimRecord::query()->create(['nim' => '242410102033', 'name' => 'TI Aktif 3', 'angkatan' => '2024', 'status' => StudentStatus::Aktif]);
        NimRecord::query()->create(['nim' => '242410102044', 'name' => 'TI Aktif 4', 'angkatan' => '2024', 'status' => StudentStatus::Aktif]);
        NimRecord::query()->create(['nim' => '222410102099', 'name' => 'TI Lulus', 'angkatan' => '2022', 'status' => StudentStatus::Lulus]);
        NimRecord::query()->create(['nim' => '242410101055', 'name' => 'SI Aktif', 'angkatan' => '2024', 'status' => StudentStatus::Aktif]);

        // Non-TI & Lulus voters must be rejected
        $this->from(route('dashboard.admin.elections.voters.index', $election))
            ->post(route('dashboard.admin.elections.voters.store', $election), ['nim' => '242410101055'])
            ->assertRedirect(route('dashboard.admin.elections.voters.index', $election))
            ->assertSessionHas('type', 'error');

        $this->from(route('dashboard.admin.elections.voters.index', $election))
            ->post(route('dashboard.admin.elections.voters.store', $election), ['nim' => '222410102099'])
            ->assertRedirect(route('dashboard.admin.elections.voters.index', $election))
            ->assertSessionHas('type', 'error');

        // Add single active TI voter (with custom token) & import CSV (mixed valid + invalid)
        $this->post(route('dashboard.admin.elections.voters.store', $election), [
            'nim' => '242410102011',
            'token' => 'TI2027AB',
        ])->assertRedirect(route('dashboard.admin.elections.voters.index', $election));

        $csv = UploadedFile::fake()->createWithContent('dpt.csv', "nim\n242410102022\n242410102033\n242410101055\n222410102099\n");
        $this->post(route('dashboard.admin.elections.voters.import', $election), [
            'file' => $csv,
        ])->assertRedirect(route('dashboard.admin.elections.voters.index', $election));

        $this->assertSame(3, $election->voters()->count());

        // Sync remaining active TI records from NIM Checker
        $this->post(route('dashboard.admin.elections.voters.sync-nim', $election))
            ->assertRedirect(route('dashboard.admin.elections.voters.index', $election));

        $this->assertSame(4, $election->voters()->count());

        // Regenerate token for unvoted voter
        $firstVoter = $election->voters()->where('nim', '242410102011')->firstOrFail();
        $oldToken = $firstVoter->token;
        $this->post(route('dashboard.admin.elections.voters.regenerate-token', [$election, $firstVoter]))
            ->assertRedirect();
        $this->assertNotSame($oldToken, $firstVoter->fresh()->token);

        // Send all pending token emails
        Mail::fake();
        $this->post(route('dashboard.admin.elections.voters.send-all', $election))
            ->assertRedirect();

        Mail::assertSent(PemiluTokenMail::class, 4);
        $this->assertSame(4, $election->voters()->where('email_status', EmailStatus::Sent)->count());

        // Export CSV works
        $this->get(route('dashboard.admin.elections.voters.export', $election))
            ->assertOk();
    }

    public function test_admin_can_manage_ithings_nim_checker_alumni_and_site_settings(): void
    {
        $admin = $this->createAdmin();
        $this->actingAs($admin);

        // iThings Category & Product
        $this->post(route('dashboard.admin.ithings-categories.store'), [
            'name' => 'Hoodie',
        ])->assertRedirect(route('dashboard.admin.ithings-categories.index'));

        $category = IthingsCategory::query()->where('name', 'Hoodie')->firstOrFail();

        $this->post(route('dashboard.admin.ithings-products.store'), [
            'category_id' => $category->id,
            'name' => 'Hoodie HIMATIF Navy',
            'price' => 150000,
            'size' => 'M, L, XL',
            'status' => 1,
        ])->assertRedirect(route('dashboard.admin.ithings-products.index'));

        $this->assertDatabaseHas('ithings_products', ['name' => 'Hoodie HIMATIF Navy']);

        // NIM Checker single + CSV import (; and ,)
        $this->post(route('dashboard.admin.nim-records.store'), [
            'nim' => '232410102001',
            'name' => 'Mahasiswa Satu',
            'angkatan' => '2023',
            'status' => StudentStatus::Aktif->value,
        ])->assertRedirect(route('dashboard.admin.nim-records.index'));

        $nimCsv = UploadedFile::fake()->createWithContent(
            'nim.csv',
            "nim;name;angkatan;status\n232410102002;Mahasiswa Dua;2023;Aktif\n222410102003,Alumni Tiga,2022,Lulus\n"
        );
        $this->post(route('dashboard.admin.nim-records.import'), [
            'file' => $nimCsv,
        ])->assertRedirect(route('dashboard.admin.nim-records.index'));

        $this->assertSame(3, NimRecord::query()->count());
        $this->assertDatabaseHas('nim_records', ['nim' => '222410102003', 'status' => StudentStatus::Lulus->value]);

        // Review Alumni
        $this->post(route('dashboard.admin.review-alumni.store'), [
            'name' => 'Senior Developer',
            'angkatan' => '2019',
            'tempat_kerja' => 'Tech Corp',
            'experience' => 'Pengalaman luar biasa di HIMATIF.',
            'is_active' => 1,
        ])->assertRedirect(route('dashboard.admin.review-alumni.index'));

        $this->assertSame(1, AlumniReview::query()->count());

        // Site Settings
        $setting = SiteSetting::query()->create([
            'key' => 'footer_about',
            'group' => 'footer',
            'label' => 'Tentang Footer',
            'data' => ['text' => 'Lama'],
        ]);

        $this->put(route('dashboard.admin.site-settings.update', $setting), [
            'label' => 'Tentang Footer Baru',
            'data_json' => json_encode(['text' => 'Baru']),
        ])->assertRedirect(route('dashboard.admin.site-settings.index'));

        $this->assertSame('Baru', $setting->fresh()->data['text']);
    }
}
