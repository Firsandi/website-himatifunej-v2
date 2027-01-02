<?php

namespace Tests\Feature;

use App\Enums\DivisionPosition;
use App\Enums\IthingsOrderStatus;
use App\Enums\IthingsPaymentStatus;
use App\Enums\JobdeskStatus;
use App\Enums\UserRole;
use App\Models\Division;
use App\Models\IthingsCategory;
use App\Models\IthingsOrder;
use App\Models\Period;
use App\Models\PeriodUser;
use App\Models\Proker;
use App\Models\ProkerDivision;
use App\Models\ProkerJobdesk;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AuditM3SecurityRegressionTest extends TestCase
{
    use RefreshDatabase;

    private Period $period;

    private Division $divPemtek;

    private User $admin;

    private User $kasubdivPemtek;

    private Proker $proker;

    private ProkerDivision $pdSieA;

    protected function setUp(): void
    {
        parent::setUp();

        $this->period = Period::query()->create(['name' => 'HIMATIF PERIODE 2026 / 2027', 'slug' => '2026', 'is_active' => true]);
        $this->divPemtek = Division::query()->create(['name' => 'Pengembangan Teknologi', 'slug' => 'pengembangan-teknologi', 'short_name' => 'PEMTEK']);
        $this->admin = User::query()->create([
            'role' => UserRole::Admin,
            'name' => 'Admin M3',
            'nim' => '242410102001',
            'email' => 'admin-m3-reg@example.test',
            'password' => 'Password123',
            'is_active' => true,
            'onboarded_at' => now(),
            'password_set_at' => now(),
        ]);
        $this->kasubdivPemtek = User::query()->create([
            'role' => UserRole::Pengurus,
            'name' => 'Kasubdiv M3',
            'nim' => '242410102002',
            'email' => '242410102002@mail.unej.ac.id',
            'password' => 'Password123',
            'is_active' => true,
            'onboarded_at' => now(),
            'password_set_at' => now(),
        ]);
        PeriodUser::query()->create([
            'period_id' => $this->period->id,
            'user_id' => $this->kasubdivPemtek->id,
            'division_id' => $this->divPemtek->id,
            'position' => DivisionPosition::KepalaSubdivisi,
        ]);

        $this->proker = Proker::query()->create([
            'period_id' => $this->period->id,
            'division_id' => $this->divPemtek->id,
            'name' => 'Proker Regresi M3',
            'slug' => 'proker-regresi-m3',
            'status' => true,
        ]);
        $this->pdSieA = ProkerDivision::query()->updateOrCreate(['slug' => 'sie-acara'], ['name' => 'SIE Acara', 'is_bph_proker' => false]);
    }

    private function asActor(User $user): static
    {
        Auth::forgetGuards();
        $this->flushSession();

        return $this->actingAs($user);
    }

    public function test_m3_01_jobdesk_download_uses_stored_extension_and_csp_sandbox(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('jobdesks/submissions/real.zip', 'PKfakezip');
        Storage::disk('local')->put('jobdesks/submissions/real.pdf', '%PDF-1.4');

        $zipJob = ProkerJobdesk::query()->create([
            'proker_id' => $this->proker->id,
            'proker_division_id' => $this->pdSieA->id,
            'title' => 'ZIP Spoofed',
            'status' => JobdeskStatus::InProgress,
            'submission_file_path' => 'jobdesks/submissions/real.zip',
            'submission_file_name' => 'dokumen.pdf',
        ]);

        $zipRes = $this->asActor($this->kasubdivPemtek)
            ->get(route('dashboard.prokers.jobdesks.file', [$this->proker, $zipJob]));
        $zipRes->assertOk();
        $zipRes->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringStartsWith('attachment;', strtolower((string) $zipRes->headers->get('Content-Disposition')));

        $pdfJob = ProkerJobdesk::query()->create([
            'proker_id' => $this->proker->id,
            'proker_division_id' => $this->pdSieA->id,
            'title' => 'PDF Legit',
            'status' => JobdeskStatus::InProgress,
            'submission_file_path' => 'jobdesks/submissions/real.pdf',
            'submission_file_name' => 'laporan.pdf',
        ]);

        $pdfRes = $this->asActor($this->kasubdivPemtek)
            ->get(route('dashboard.prokers.jobdesks.file', [$this->proker, $pdfJob]));
        $pdfRes->assertOk();
        $pdfRes->assertHeader('Content-Security-Policy', "default-src 'none'; sandbox");
        $this->assertStringStartsWith('inline;', strtolower((string) $pdfRes->headers->get('Content-Disposition')));
    }

    public function test_m3_02_ithings_payment_proof_blocks_inline_html_and_sandboxes_images(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('ithings/payment-proofs/legacy.html', '<script>alert(1)</script>');
        Storage::disk('local')->put('ithings/payment-proofs/proof.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='));

        $htmlOrder = IthingsOrder::query()->create([
            'order_code' => 'ITH-270102-HTM1',
            'buyer_name' => 'Buyer 1',
            'buyer_whatsapp' => '081234567890',
            'buyer_email' => 'b1@example.test',
            'delivery_method' => 'pickup',
            'subtotal' => 10000,
            'discount_amount' => 0,
            'shipping_cost' => 0,
            'total_amount' => 10000,
            'status' => IthingsOrderStatus::Pending,
            'payment_status' => IthingsPaymentStatus::Unpaid,
            'payment_method' => 'qris',
            'payment_proof_path' => 'ithings/payment-proofs/legacy.html',
        ]);

        $htmlRes = $this->asActor($this->admin)
            ->get(route('dashboard.admin.ithings-orders.payment-proof', $htmlOrder));
        $htmlRes->assertOk();
        $htmlRes->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringStartsWith('attachment;', strtolower((string) $htmlRes->headers->get('Content-Disposition')));

        $pngOrder = IthingsOrder::query()->create([
            'order_code' => 'ITH-270102-PNG1',
            'buyer_name' => 'Buyer 2',
            'buyer_whatsapp' => '081234567891',
            'buyer_email' => 'b2@example.test',
            'delivery_method' => 'pickup',
            'subtotal' => 10000,
            'discount_amount' => 0,
            'shipping_cost' => 0,
            'total_amount' => 10000,
            'status' => IthingsOrderStatus::Pending,
            'payment_status' => IthingsPaymentStatus::Unpaid,
            'payment_method' => 'qris',
            'payment_proof_path' => 'ithings/payment-proofs/proof.png',
        ]);

        $pngRes = $this->asActor($this->admin)
            ->get(route('dashboard.admin.ithings-orders.payment-proof', $pngOrder));
        $pngRes->assertOk();
        $pngRes->assertHeader('Content-Security-Policy', "default-src 'none'; sandbox");
        $this->assertStringStartsWith('inline;', strtolower((string) $pngRes->headers->get('Content-Disposition')));
    }

    public function test_m3_03_m3_04_m3_05_m3_06_m3_07_m3_10_hardening_checks(): void
    {
        // M3-05: local disk serve is disabled
        $this->assertFalse((bool) config('filesystems.disks.local.serve'));

        // M3-03 & M3-04: backup hardening in BackupToBackblaze & RestoreFromBackblaze
        $backupSrc = (string) file_get_contents(app_path('Console/Commands/BackupToBackblaze.php'));
        $restoreSrc = (string) file_get_contents(app_path('Console/Commands/RestoreFromBackblaze.php'));
        $this->assertStringContainsString('0700', $backupSrc);
        $this->assertStringContainsString('0600', $backupSrc);
        $this->assertStringContainsString('Require all denied', $backupSrc);
        $this->assertStringContainsString('$remoteSize !== $size', $backupSrc);
        $this->assertStringContainsString('0700', $restoreSrc);
        $this->assertStringContainsString('0600', $restoreSrc);

        // M3-06: uploadPaymentProof stores new file BEFORE deleting old proof
        $ithingsSrc = (string) file_get_contents(app_path('Http/Controllers/Frontpage/IthingsController.php'));
        $this->assertStringContainsString('DB::afterCommit(static function () use ($oldProofPath)', $ithingsSrc);

        // M3-07: PublicFormController tracks & cleans up storedFiles on exception
        $formSrc = (string) file_get_contents(app_path('Http/Controllers/Frontpage/PublicFormController.php'));
        $this->assertStringContainsString('$storedFiles[] = $filePath;', $formSrc);
        $this->assertStringContainsString('Storage::disk($privateDisk)->delete($storedPath);', $formSrc);

        // M3-10: public storage .htaccess denies active content
        $htaccess = (string) file_get_contents(storage_path('app/public/.htaccess'));
        $this->assertStringContainsString('Options -ExecCGI -Indexes', $htaccess);
        $this->assertStringContainsString('svgz?', $htaccess);
        $this->assertStringContainsString('html?', $htaccess);
        $this->assertStringContainsString('pht', $htaccess);
    }

    public function test_m3_08_m3_09_upload_validation_and_proker_file_cleanup(): void
    {
        Storage::fake('public');

        // M3-08: GLB with mismatched declared length is rejected; valid length GLB accepted
        $category = IthingsCategory::query()->create(['name' => 'Merch M3', 'slug' => 'merch-m3']);
        $badGlbBytes = 'glTF'.pack('V', 2).pack('V', 9999).'bad';
        $badGlb = UploadedFile::fake()->createWithContent('bad.glb', $badGlbBytes);

        $this->asActor($this->kasubdivPemtek)
            ->post(route('dashboard.admin.ithings-products.store'), [
                'category_id' => $category->id,
                'name' => 'Bad GLB',
                'price' => 10000,
                'model_3d' => $badGlb,
            ])
            ->assertSessionHasErrors('model_3d');

        $goodBody = '{"asset":{"version":"2.0"}}';
        $goodGlbBytes = 'glTF'.pack('V', 2).pack('V', 12 + strlen($goodBody)).$goodBody;
        $goodGlb = UploadedFile::fake()->createWithContent('good.glb', $goodGlbBytes);

        $this->asActor($this->kasubdivPemtek)
            ->post(route('dashboard.admin.ithings-products.store'), [
                'category_id' => $category->id,
                'name' => 'Good GLB',
                'price' => 10000,
                'model_3d' => $goodGlb,
            ])
            ->assertRedirect(route('dashboard.admin.ithings-products.index'));

        // M3-08: GIF rejected by mimes:jpg,jpeg,png,webp on post photo
        $gifTmp = tempnam(sys_get_temp_dir(), 'm3_gif_');
        file_put_contents($gifTmp, (string) base64_decode('R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7'));
        $gif = new UploadedFile($gifTmp, 'anim.gif', 'image/gif', null, true);
        try {
            $this->asActor($this->admin)
                ->post(route('dashboard.admin.posts.store'), [
                    'title' => 'Gif Test',
                    'body' => '<p>Body</p>',
                    'category_id' => 9999,
                    'status' => 1,
                    'photo' => $gif,
                ])
                ->assertSessionHasErrors('photo');
        } finally {
            @unlink($gifTmp);
        }

        // M3-09: deleting proker removes logo and gallery files from public disk
        Storage::disk('public')->put('prokers/reg-logo.png', 'png');
        Storage::disk('public')->put('prokers/gallery/reg-foto.png', 'png');
        $p = Proker::query()->create([
            'period_id' => $this->period->id,
            'division_id' => $this->divPemtek->id,
            'name' => 'Proker Cleanup M3',
            'slug' => 'proker-cleanup-m3',
            'logo' => 'prokers/reg-logo.png',
            'dokumentasi' => ['prokers/gallery/reg-foto.png'],
            'status' => true,
        ]);

        $this->asActor($this->kasubdivPemtek)
            ->delete(route('dashboard.admin.prokers.destroy', $p))
            ->assertRedirect(route('dashboard.admin.prokers.index'));

        Storage::disk('public')->assertMissing('prokers/reg-logo.png');
        Storage::disk('public')->assertMissing('prokers/gallery/reg-foto.png');
    }
}
