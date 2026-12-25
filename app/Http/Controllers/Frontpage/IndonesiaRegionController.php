<?php

namespace App\Http\Controllers\Frontpage;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class IndonesiaRegionController extends Controller
{
    private const BASE_URL = 'https://www.emsifa.com/api-wilayah-indonesia/api';

    private const POSTAL_SEARCH_URL = 'https://alamat.thecloudalert.com/api/cari/index/';

    public function provinces(): JsonResponse
    {
        $data = $this->fetchCached('provinces', self::BASE_URL.'/provinces.json');

        return response()->json($data);
    }

    public function regencies(string $provinceId): JsonResponse
    {
        if (! ctype_digit($provinceId) || strlen($provinceId) > 12) {
            return response()->json([], 422);
        }

        $data = $this->fetchCached("regencies:{$provinceId}", self::BASE_URL."/regencies/{$provinceId}.json");

        return response()->json($data);
    }

    public function districts(string $regencyId): JsonResponse
    {
        if (! ctype_digit($regencyId) || strlen($regencyId) > 12) {
            return response()->json([], 422);
        }

        $data = $this->fetchCached("districts:{$regencyId}", self::BASE_URL."/districts/{$regencyId}.json");

        return response()->json($data);
    }

    public function villages(string $districtId): JsonResponse
    {
        if (! ctype_digit($districtId) || strlen($districtId) > 12) {
            return response()->json([], 422);
        }

        $data = $this->fetchCached("villages:{$districtId}", self::BASE_URL."/villages/{$districtId}.json");

        return response()->json($data);
    }

    public function postalCodes(Request $request): JsonResponse
    {
        $province = trim((string) $request->query('province', ''));
        $city = trim((string) $request->query('city', ''));
        $district = trim((string) $request->query('district', ''));
        $village = trim((string) $request->query('village', ''));

        $keyword = $village !== '' ? $village : ($district !== '' ? $district : $city);
        if ($keyword === '') {
            return response()->json([]);
        }

        $cacheKey = 'id_wilayah:postal:'.md5(implode('|', [$province, $city, $district, $village]));
        if (Cache::has($cacheKey)) {
            $cached = Cache::get($cacheKey);
            if (is_array($cached)) {
                return response()->json($cached);
            }
        }

        try {
            $response = Http::timeout(8)->acceptJson()->get(self::POSTAL_SEARCH_URL, [
                'keyword' => $keyword,
            ]);

            if (! $response->successful()) {
                return response()->json([]);
            }

            $rows = $response->json('result');
            if (! is_array($rows)) {
                return response()->json([]);
            }

            $norm = static fn (string $v): string => Str::of($v)
                ->lower()
                ->replace(['kabupaten ', 'kota ', 'kecamatan ', 'kelurahan ', 'desa '], '')
                ->squish()
                ->toString();

            $targetProv = $norm($province);
            $targetCity = $norm($city);
            $targetDist = $norm($district);
            $targetVil = $norm($village);

            $filtered = collect($rows)->filter(function ($row) use ($norm, $targetProv, $targetCity, $targetDist, $targetVil): bool {
                if (! is_array($row) || empty($row['kodepos'])) {
                    return false;
                }
                if ($targetProv !== '' && ! str_contains($norm((string) ($row['provinsi'] ?? '')), $targetProv) && ! str_contains($targetProv, $norm((string) ($row['provinsi'] ?? '')))) {
                    return false;
                }
                if ($targetCity !== '' && ! str_contains($norm((string) ($row['kabkota'] ?? '')), $targetCity) && ! str_contains($targetCity, $norm((string) ($row['kabkota'] ?? '')))) {
                    return false;
                }
                if ($targetDist !== '' && ! str_contains($norm((string) ($row['kecamatan'] ?? '')), $targetDist) && ! str_contains($targetDist, $norm((string) ($row['kecamatan'] ?? '')))) {
                    return false;
                }
                if ($targetVil !== '' && ! str_contains($norm((string) ($row['desakel'] ?? '')), $targetVil) && ! str_contains($targetVil, $norm((string) ($row['desakel'] ?? '')))) {
                    return false;
                }

                return true;
            });

            // Fallback: if strict village match yielded empty, relax to district + city match
            if ($filtered->isEmpty() && $targetDist !== '') {
                $filtered = collect($rows)->filter(function ($row) use ($norm, $targetCity, $targetDist): bool {
                    if (! is_array($row) || empty($row['kodepos'])) {
                        return false;
                    }
                    $cityOk = $targetCity === '' || str_contains($norm((string) ($row['kabkota'] ?? '')), $targetCity);
                    $distOk = str_contains($norm((string) ($row['kecamatan'] ?? '')), $targetDist);

                    return $cityOk && $distOk;
                });
            }

            $results = $filtered
                ->unique('kodepos')
                ->take(30)
                ->map(fn ($row): array => [
                    'kodepos' => (string) $row['kodepos'],
                    'desakel' => (string) ($row['desakel'] ?? ''),
                    'kecamatan' => (string) ($row['kecamatan'] ?? ''),
                    'kabkota' => (string) ($row['kabkota'] ?? ''),
                ])
                ->values()
                ->all();

            Cache::put($cacheKey, $results, $results !== [] ? now()->addDays(30) : now()->addMinutes(5));

            return response()->json($results);
        } catch (\Throwable) {
            return response()->json([]);
        }
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function fetchCached(string $cacheKey, string $url): array
    {
        $fullKey = "id_wilayah:{$cacheKey}";
        if (Cache::has($fullKey)) {
            $cached = Cache::get($fullKey);
            if (is_array($cached)) {
                return $cached;
            }
        }

        try {
            $response = Http::timeout(8)->acceptJson()->get($url);
            if ($response->successful()) {
                $json = $response->json();
                if (is_array($json) && $json !== []) {
                    Cache::put($fullKey, $json, now()->addDays(30));

                    return $json;
                }
            }
        } catch (\Throwable) {
            // Return empty list cleanly so UI can inform user without 500 error
        }

        Cache::put($fullKey, [], now()->addMinutes(5));

        return [];
    }
}
