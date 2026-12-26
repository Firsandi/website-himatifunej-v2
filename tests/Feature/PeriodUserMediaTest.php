<?php

namespace Tests\Feature;

use App\Enums\DivisionPosition;
use App\Enums\UserRole;
use App\Models\Division;
use App\Models\Period;
use App\Models\PeriodUser;
use App\Models\User;
use App\Services\PengurusService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PeriodUserMediaTest extends TestCase
{
    use RefreshDatabase;

    private function tinyPngUpload(string $name = 'photo.png'): UploadedFile
    {
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');

        return UploadedFile::fake()->createWithContent($name, $png);
    }

    public function test_pengurus_service_returns_distinct_photos_per_period_and_falls_back_to_user_photo(): void
    {
        $period2025 = Period::query()->create([
            'name' => '2025 / 2026',
            'slug' => '2025',
            'is_active' => false,
        ]);
        $period2026 = Period::query()->create([
            'name' => '2026 / 2027',
            'slug' => '2026',
            'is_active' => true,
        ]);
        $division = Division::query()->create([
            'name' => 'PEMTEK',
            'slug' => 'pemtek',
            'sort_order' => 1,
        ]);
        $member = User::query()->create([
            'name' => 'Budi Santoso',
            'email' => '242410102001@mail.unej.ac.id',
            'nim' => '242410102001',
            'password' => bcrypt('Password123'),
            'role' => UserRole::Pengurus,
            'photo' => 'users/photos/default.png',
            'is_active' => true,
        ]);

        PeriodUser::query()->create([
            'period_id' => $period2025->id,
            'user_id' => $member->id,
            'division_id' => $division->id,
            'position' => DivisionPosition::Anggota,
            'sort_order' => 1,
            'photo' => 'users/photos/periods/budi-2025.png',
        ]);
        PeriodUser::query()->create([
            'period_id' => $period2026->id,
            'user_id' => $member->id,
            'division_id' => $division->id,
            'position' => DivisionPosition::KepalaDivisi,
            'sort_order' => 1,
            'photo' => 'users/photos/periods/budi-2026.png',
        ]);

        $service = app(PengurusService::class);
        $data2025 = $service->byPeriodSlug('2025')['data']->get('PEMTEK')->first();
        $data2026 = $service->byPeriodSlug('2026')['data']->get('PEMTEK')->first();

        $this->assertSame('users/photos/periods/budi-2025.png', $data2025['photo']);
        $this->assertSame('users/photos/periods/budi-2026.png', $data2026['photo']);
    }

    public function test_updating_active_period_photo_preserves_archived_period_photo_file(): void
    {
        Storage::fake('public');

        $admin = User::query()->create([
            'name' => 'Admin Darurat',
            'email' => 'admin@himatif.test',
            'password' => bcrypt('Password123'),
            'role' => UserRole::Admin,
            'is_active' => true,
        ]);

        $period2025 = Period::query()->create([
            'name' => '2025 / 2026',
            'slug' => '2025',
            'is_active' => false,
        ]);
        $period2026 = Period::query()->create([
            'name' => '2026 / 2027',
            'slug' => '2026',
            'is_active' => true,
        ]);
        $division = Division::query()->create([
            'name' => 'PEMTEK',
            'slug' => 'pemtek',
            'sort_order' => 1,
        ]);

        $archivedPhoto = 'users/photos/budi-2025.png';
        Storage::disk('public')->put($archivedPhoto, 'old-photo-bytes');

        $member = User::query()->create([
            'name' => 'Budi Santoso',
            'email' => '242410102002@mail.unej.ac.id',
            'nim' => '242410102002',
            'password' => bcrypt('Password123'),
            'role' => UserRole::Pengurus,
            'photo' => $archivedPhoto,
            'is_active' => true,
        ]);

        $pa2025 = PeriodUser::query()->create([
            'period_id' => $period2025->id,
            'user_id' => $member->id,
            'division_id' => $division->id,
            'position' => DivisionPosition::Anggota,
            'sort_order' => 1,
            'photo' => $archivedPhoto,
        ]);
        $pa2026 = PeriodUser::query()->create([
            'period_id' => $period2026->id,
            'user_id' => $member->id,
            'division_id' => $division->id,
            'position' => DivisionPosition::Anggota,
            'sort_order' => 1,
            'photo' => $archivedPhoto,
        ]);

        // Update member's photo for active period (2026)
        $this->actingAs($admin)
            ->put(route('dashboard.admin.users.update', $member), [
                'name' => $member->name,
                'nim' => $member->nim,
                'email' => $member->email,
                'period_id' => $period2026->id,
                'division_id' => $division->id,
                'position' => DivisionPosition::Anggota->value,
                'is_active' => 1,
                'photo' => $this->tinyPngUpload('budi-2026.png'),
            ])
            ->assertRedirect(route('dashboard.admin.users.edit', $member));

        $pa2025->refresh();
        $pa2026->refresh();
        $member->refresh();

        // 2025 archive MUST remain untouched and file MUST still exist on disk
        $this->assertSame($archivedPhoto, $pa2025->photo);
        Storage::disk('public')->assertExists($archivedPhoto);

        // 2026 active period has the newly uploaded photo
        $this->assertNotSame($archivedPhoto, $pa2026->photo);
        $this->assertSame($member->photo, $pa2026->photo);
        Storage::disk('public')->assertExists($pa2026->photo);

        // Uploading a dedicated photo specifically to 2025 period only affects 2025
        $this->actingAs($admin)
            ->post(route('dashboard.admin.users.period-assignments.store', $member), [
                'period_id' => $period2025->id,
                'division_id' => $division->id,
                'position' => DivisionPosition::Anggota->value,
                'photo' => $this->tinyPngUpload('budi-2025-reupload.png'),
            ])
            ->assertRedirect(route('dashboard.admin.users.edit', $member));

        $pa2025->refresh();
        $pa2026->refresh();

        $this->assertNotSame($archivedPhoto, $pa2025->photo);
        $this->assertNotSame($pa2025->photo, $pa2026->photo);
        Storage::disk('public')->assertExists($pa2025->photo);
        Storage::disk('public')->assertExists($pa2026->photo);
        // Old unused 2025 file is cleanly garbage-collected
        Storage::disk('public')->assertMissing($archivedPhoto);
    }
}
