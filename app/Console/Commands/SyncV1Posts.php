<?php

namespace App\Console\Commands;

use App\Enums\PostStatus;
use App\Models\Category;
use App\Models\Post;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class SyncV1Posts extends Command
{
    protected $signature = 'himatif:sync-v1-posts
        {--source=himatif1_himatifunej : Nama database MySQL sumber HIMATIF V1}
        {--v1-path= : Path folder Laravel V1 untuk membaca kredensial DB langsung dari .env V1}
        {--connection= : Nama koneksi database Laravel yang sudah terdaftar (opsional)}
        {--dry-run : Tampilkan daftar berita baru tanpa mengubah database V2}
        {--update-existing : Ikut perbarui berita yang sudah ada di V2 jika updated_at V1 lebih baru}';

    protected $description = 'Sinkronkan delta kategori & berita (posts) dari database HIMATIF V1 ke V2 tanpa menimpa data V2 lainnya';

    public function handle(): int
    {
        $sourceDb = trim((string) $this->option('source'));
        $v1Path = trim((string) $this->option('v1-path'));
        $customConnection = trim((string) $this->option('connection'));
        $dryRun = (bool) $this->option('dry-run');
        $updateExisting = (bool) $this->option('update-existing');

        try {
            $src = $this->resolveSourceConnection($sourceDb, $v1Path, $customConnection);
            $src->getPdo();
        } catch (Throwable $e) {
            $label = $customConnection !== ''
                ? "koneksi '{$customConnection}'"
                : ($v1Path !== '' ? "V1 path '{$v1Path}'" : "database '{$sourceDb}'");
            $this->error("Gagal terhubung ke sumber V1 ({$label}): ".$e->getMessage());

            return self::FAILURE;
        }

        if ($dryRun) {
            $this->warn('[DRY-RUN] Mode simulasi aktif — tidak ada data yang ditulis ke database V2.');
        }

        $sourceLabel = $customConnection !== ''
            ? $customConnection
            : ($v1Path !== '' ? ($src->getDatabaseName() ?: $v1Path) : $sourceDb);
        $this->info("Memeriksa delta kategori & berita dari '{$sourceLabel}'...");

        $categoryMap = $this->syncCategories($src, $dryRun);
        $stats = $this->syncPosts($src, $categoryMap, $dryRun, $updateExisting);

        $this->newLine();
        $this->info(sprintf(
            'Ringkasan (%s): Kategori baru=%d | Berita baru=%d | Berita diperbarui=%d | Dilewati (sudah ada)=%d',
            $dryRun ? 'DRY-RUN' : 'SELESAI',
            $stats['categories_created'],
            $stats['posts_created'],
            $stats['posts_updated'],
            $stats['posts_skipped'],
        ));

        if ($stats['missing_photos'] !== []) {
            $this->newLine();
            $this->warn('Ada '.count($stats['missing_photos']).' file foto berita yang belum ditemukan di storage/app/public/:');
            foreach (array_slice($stats['missing_photos'], 0, 15) as $photo) {
                $this->line('  - '.$photo);
            }
            if (count($stats['missing_photos']) > 15) {
                $this->line('  ... dan '.(count($stats['missing_photos']) - 15).' file lainnya.');
            }
            $this->line('Salin file gambar yang kurang dari V1 tanpa menimpa file V2 dengan:');
            $this->line('  cp -rn /home/himatif1/public_html/storage/. /home/himatif1/repositories/website-himatifunej-v2/storage/app/public/');
        }

        return self::SUCCESS;
    }

    private function resolveSourceConnection(string $sourceDb, string $v1Path, string $customConnection): ConnectionInterface
    {
        if ($customConnection !== '') {
            return DB::connection($customConnection);
        }

        $baseConfig = Config::get('database.connections.mysql');
        $overrides = [
            'database' => $sourceDb,
        ];

        if ($v1Path !== '') {
            $envPath = rtrim($v1Path, '/').'/.env';
            if (! is_file($envPath) || ! is_readable($envPath)) {
                throw new \RuntimeException("File .env V1 tidak ditemukan atau tidak dapat dibaca: {$envPath}");
            }

            $v1Env = $this->parseEnvFile($envPath);
            if (! empty($v1Env['DB_HOST'])) {
                $overrides['host'] = $v1Env['DB_HOST'];
            }
            if (! empty($v1Env['DB_PORT'])) {
                $overrides['port'] = $v1Env['DB_PORT'];
            }
            if (! empty($v1Env['DB_DATABASE'])) {
                $overrides['database'] = $v1Env['DB_DATABASE'];
            }
            if (array_key_exists('DB_USERNAME', $v1Env)) {
                $overrides['username'] = $v1Env['DB_USERNAME'];
            }
            if (array_key_exists('DB_PASSWORD', $v1Env)) {
                $overrides['password'] = $v1Env['DB_PASSWORD'];
            }
        }

        Config::set('database.connections.v1_posts_source', array_merge($baseConfig, $overrides));

        DB::purge('v1_posts_source');

        return DB::connection('v1_posts_source');
    }

    /**
     * @return array<string, string>
     */
    private function parseEnvFile(string $envPath): array
    {
        $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($lines === false) {
            return [];
        }

        $values = [];
        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '' || str_starts_with($trimmed, '#') || ! str_contains($trimmed, '=')) {
                continue;
            }

            [$key, $rawValue] = explode('=', $trimmed, 2);
            $key = trim($key);
            $value = trim($rawValue);

            if ((str_starts_with($value, '"') && str_ends_with($value, '"'))
                || (str_starts_with($value, "'") && str_ends_with($value, "'"))
            ) {
                $value = substr($value, 1, -1);
            }

            $values[$key] = $value;
        }

        return $values;
    }

    /**
     * @return array{map: array<int, int>, created: int}
     */
    private function syncCategories(ConnectionInterface $src, bool $dryRun): array
    {
        $map = [];
        $created = 0;

        $v1Categories = $src->table('categories')->orderBy('id')->get();
        foreach ($v1Categories as $row) {
            $v1Id = (int) $row->id;
            $slug = Str::slug((string) ($row->slug ?: $row->name));
            if ($slug === '') {
                $slug = 'kategori-'.$v1Id;
            }

            $existing = Category::query()->find($v1Id)
                ?? Category::query()->where('slug', $slug)->first();

            if ($existing !== null) {
                $map[$v1Id] = $existing->id;

                continue;
            }

            $created++;
            $this->line("  [KATEGORI BARU] #{$v1Id} {$row->name} ({$slug})");

            if ($dryRun) {
                $map[$v1Id] = $v1Id;

                continue;
            }

            $category = Model::unguarded(function () use ($v1Id, $row, $slug): Category {
                return Category::query()->create([
                    'id' => $v1Id,
                    'name' => $row->name,
                    'slug' => $slug,
                ]);
            });

            $map[$v1Id] = $category->id;
        }

        return [
            'map' => $map,
            'created' => $created,
        ];
    }

    /**
     * @param  array{map: array<int, int>, created: int}  $categorySync
     * @return array{categories_created: int, posts_created: int, posts_updated: int, posts_skipped: int, missing_photos: array<int, string>}
     */
    private function syncPosts(ConnectionInterface $src, array $categorySync, bool $dryRun, bool $updateExisting): array
    {
        $categoryMap = $categorySync['map'];
        $created = 0;
        $updated = 0;
        $skipped = 0;
        $missingPhotos = [];

        $existingUserIds = User::query()->pluck('id')->flip()->all();
        $v1Posts = $src->table('posts')->orderBy('id')->get();

        foreach ($v1Posts as $row) {
            $v1Id = (int) $row->id;
            $rawSlug = trim((string) ($row->slug ?? ''));
            $baseSlug = $rawSlug !== '' ? $rawSlug : Str::slug((string) $row->title);
            if ($baseSlug === '') {
                $baseSlug = 'berita-'.$v1Id;
            }

            $existing = Post::query()->find($v1Id)
                ?? Post::query()->where('slug', $baseSlug)->first();

            $photo = trim((string) ($row->photo ?? ''));
            $photoMissing = $photo !== ''
                && ! str_starts_with($photo, 'http://')
                && ! str_starts_with($photo, 'https://')
                && ! Storage::disk('public')->exists(ltrim($photo, '/'));

            if ($existing !== null) {
                if (! $updateExisting) {
                    $skipped++;

                    continue;
                }

                $v1UpdatedAt = $row->updated_at ? Carbon::parse($row->updated_at) : null;
                $v2UpdatedAt = $existing->updated_at;

                if (! $v1UpdatedAt || ($v2UpdatedAt && ! $v1UpdatedAt->gt($v2UpdatedAt))) {
                    $skipped++;

                    continue;
                }

                $updated++;
                $this->line("  [UPDATE] #{$existing->id} | {$row->updated_at} | {$row->title}");

                if ($photoMissing) {
                    $missingPhotos[] = ltrim($photo, '/');
                }

                if (! $dryRun) {
                    $status = (string) $row->status === '1' ? PostStatus::Published : PostStatus::Draft;
                    $categoryId = $this->resolveCategoryId($row->category_id ?? null, $categoryMap);

                    $existing->fill([
                        'category_id' => $categoryId ?? $existing->category_id,
                        'title' => $row->title,
                        'photo' => $row->photo,
                        'body' => $row->body ?? '',
                        'status' => $status,
                        'is_featured' => (string) ($row->is_featured ?? '0') === '1',
                        'published_at' => $status === PostStatus::Published
                            ? ($existing->published_at ?? $row->created_at ?? now())
                            : null,
                    ]);
                    $existing->updated_at = $v1UpdatedAt;
                    $existing->save();
                }

                continue;
            }

            $created++;
            $dateLabel = (string) ($row->created_at ?? '-');
            $this->line("  [BARU]   #{$v1Id} | {$dateLabel} | {$row->title}");

            if ($photoMissing) {
                $missingPhotos[] = ltrim($photo, '/');
            }

            if ($dryRun) {
                continue;
            }

            $slug = $baseSlug;
            if (Post::query()->where('slug', $slug)->exists()) {
                $slug .= '-'.$v1Id;
            }

            $status = (string) $row->status === '1' ? PostStatus::Published : PostStatus::Draft;
            $userId = ($row->user_id && isset($existingUserIds[(int) $row->user_id])) ? (int) $row->user_id : null;
            $categoryId = $this->resolveCategoryId($row->category_id ?? null, $categoryMap);

            Model::unguarded(function () use ($v1Id, $userId, $categoryId, $row, $slug, $status): void {
                Post::query()->create([
                    'id' => $v1Id,
                    'user_id' => $userId,
                    'category_id' => $categoryId,
                    'title' => $row->title,
                    'slug' => $slug,
                    'photo' => $row->photo,
                    'body' => $row->body ?? '',
                    'status' => $status,
                    'is_featured' => (string) ($row->is_featured ?? '0') === '1',
                    'published_at' => $status === PostStatus::Published ? ($row->created_at ?? now()) : null,
                    'created_at' => $row->created_at ?? now(),
                    'updated_at' => $row->updated_at ?? now(),
                ]);
            });
        }

        return [
            'categories_created' => $categorySync['created'],
            'posts_created' => $created,
            'posts_updated' => $updated,
            'posts_skipped' => $skipped,
            'missing_photos' => array_values(array_unique($missingPhotos)),
        ];
    }

    /**
     * @param  array<int, int>  $categoryMap
     */
    private function resolveCategoryId(mixed $rawCategoryId, array $categoryMap): ?int
    {
        if (! $rawCategoryId) {
            return null;
        }

        $mappedId = $categoryMap[(int) $rawCategoryId] ?? (int) $rawCategoryId;

        return Category::query()->whereKey($mappedId)->exists() ? $mappedId : null;
    }
}
