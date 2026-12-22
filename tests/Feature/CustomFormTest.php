<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\CustomForm;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CustomFormTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): User
    {
        return User::query()->create([
            'name' => 'Admin Forms',
            'email' => 'admin.forms@example.com',
            'password' => Hash::make('password'),
            'role' => UserRole::Admin,
            'is_active' => true,
        ]);
    }

    public function test_admin_can_build_form_and_public_can_submit_with_file(): void
    {
        Storage::fake('public');
        Storage::fake('local');
        $admin = $this->createAdmin();

        $fieldsPayload = [
            ['label' => 'Nama Lengkap', 'type' => 'short_text', 'is_required' => true],
            ['label' => 'Divisi Pilihan', 'type' => 'radio', 'options' => ['MEDIATEK', 'LITBANG'], 'is_required' => true],
            ['label' => 'Keahlian', 'type' => 'checkbox', 'options' => ['Web', 'Desain', 'Mobile'], 'is_required' => false],
            ['label' => 'Upload CV', 'type' => 'file', 'is_required' => true],
        ];

        $this->actingAs($admin)
            ->post(route('dashboard.admin.forms.store'), [
                'title' => 'Oprek HIMATIF 2026',
                'slug' => 'oprek-2026',
                'description' => 'Formulir pendaftaran pengurus.',
                'is_active' => '1',
                'fields_json' => json_encode($fieldsPayload),
            ])
            ->assertRedirect();

        $form = CustomForm::query()->where('slug', 'oprek-2026')->with('fields')->firstOrFail();
        $this->assertCount(4, $form->fields);

        $this->get('/f/oprek-2026')
            ->assertOk()
            ->assertSee('Oprek HIMATIF 2026')
            ->assertSee('Upload CV');

        [$nameField, $radioField, $checkboxField, $fileField] = $form->fields->all();

        $this->post('/f/oprek-2026', [
            'field_'.$nameField->id => 'Budi Santoso',
            'field_'.$radioField->id => 'MEDIATEK',
            'field_'.$checkboxField->id => ['Web', 'Desain'],
            'field_'.$fileField->id => UploadedFile::fake()->create('cv.pdf', 100, 'application/pdf'),
        ])->assertRedirect('/f/oprek-2026');

        $this->assertSame(1, $form->submissions()->count());

        $answer = $form->submissions()->firstOrFail()->answers()->whereNotNull('file_path')->firstOrFail();
        $expectedDownloadUrl = route('dashboard.admin.forms.answers.file', [$form, $answer]);
        Storage::disk('local')->assertExists($answer->file_path);
        Storage::disk('public')->assertMissing($answer->file_path);

        $this->actingAs($admin)
            ->get(route('dashboard.admin.forms.responses', $form))
            ->assertOk()
            ->assertSee('Budi Santoso')
            ->assertSee('MEDIATEK')
            ->assertSee('Lihat File')
            ->assertSee($expectedDownloadUrl);

        $this->actingAs($admin)
            ->get($expectedDownloadUrl)
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        $this->actingAs($admin)
            ->get(route('dashboard.admin.forms.export', $form))
            ->assertOk();
    }

    public function test_closed_form_rejects_submissions(): void
    {
        $form = CustomForm::query()->create([
            'title' => 'Form Ditutup',
            'slug' => 'form-tutup',
            'is_active' => false,
        ]);

        $this->get('/f/form-tutup')
            ->assertOk()
            ->assertSee('Formulir Ditutup');

        $this->post('/f/form-tutup', [])
            ->assertRedirect('/f/form-tutup');

        $this->assertSame(0, $form->submissions()->count());
    }

    public function test_quota_enforces_max_responses_and_templates_load(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin)
            ->get(route('dashboard.admin.forms.create', ['template' => 'oprek']))
            ->assertOk()
            ->assertSee('Open Recruitment Pengurus HIMATIF');

        $form = CustomForm::query()->create([
            'title' => 'Form Kuota 1',
            'slug' => 'kuota-1',
            'accent_color' => '#002F49',
            'is_active' => true,
            'max_responses' => 1,
        ]);

        $field = $form->fields()->create([
            'label' => 'Nama',
            'type' => 'short_text',
            'is_required' => true,
            'sort_order' => 0,
        ]);

        $this->post('/f/kuota-1', ['field_'.$field->id => 'Peserta 1'])
            ->assertRedirect('/f/kuota-1');

        $this->assertSame('Kuota Penuh', $form->fresh()->statusLabel());

        $this->post('/f/kuota-1', ['field_'.$field->id => 'Peserta 2'])
            ->assertRedirect('/f/kuota-1');

        $this->assertSame(1, $form->submissions()->count());
    }

    public function test_security_hardening_blocks_honeypot_ssrf_html_upload_and_csv_formula(): void
    {
        Storage::fake('public');
        Storage::fake('local');
        $admin = $this->createAdmin();

        // 1. SSRF webhook URL must be rejected
        $this->actingAs($admin)
            ->post(route('dashboard.admin.forms.store'), [
                'title' => 'SSRF Test',
                'google_sheet_webhook_url' => 'http://127.0.0.1/internal',
                'fields_json' => json_encode([['label' => 'Nama', 'type' => 'short_text', 'is_required' => true]]),
            ])
            ->assertSessionHasErrors('google_sheet_webhook_url');

        $form = CustomForm::query()->create([
            'title' => 'Form Security',
            'slug' => 'form-sec',
            'is_active' => true,
        ]);
        $textField = $form->fields()->create(['label' => 'Nama', 'type' => 'short_text', 'is_required' => true, 'sort_order' => 0]);
        $fileField = $form->fields()->create(['label' => 'Dokumen', 'type' => 'file', 'is_required' => false, 'sort_order' => 1]);

        // 2. Honeypot blocks bots
        $this->post('/f/form-sec', [
            'website_hp' => 'https://spam-bot.example',
            'field_'.$textField->id => 'Bot User',
        ])->assertRedirect('/f/form-sec');
        $this->assertSame(0, $form->submissions()->count());

        // 3. Dangerous .html upload rejected
        $this->post('/f/form-sec', [
            'field_'.$textField->id => 'Attacker',
            'field_'.$fileField->id => UploadedFile::fake()->create('xss.html', 10, 'text/html'),
        ])->assertSessionHasErrors('field_'.$fileField->id);

        // 4. CSV formula injection escaped with leading single quote
        $this->post('/f/form-sec', [
            'field_'.$textField->id => '=SUM(A1:A2)',
        ])->assertRedirect('/f/form-sec');

        $exportResponse = $this->actingAs($admin)
            ->get(route('dashboard.admin.forms.export', ['customForm' => $form, 'format' => 'csv']))
            ->assertOk();

        $this->assertStringContainsString("'=SUM(A1:A2)", $exportResponse->streamedContent());
    }
}
