<?php

namespace App\Http\Controllers\Dashboard\Admin;

use App\Http\Controllers\Controller;
use App\Models\SiteSetting;
use App\Services\ActivityLogger;
use App\Services\HtmlSanitizer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class SiteSettingController extends Controller
{
    /**
     * Internal/module settings that must never be exposed or edited via Konten Website.
     *
     * @var array<int, string>
     */
    private const RESTRICTED_GROUPS = ['system', 'ithings'];

    /**
     * @var array<int, string>
     */
    private const RESTRICTED_KEYS = ['webpush_vapid_keys', 'ithings_store_settings'];

    public function index(): View
    {
        SiteSetting::ensureHomeBphPhotosSetting();
        $homeBphPhotos = SiteSetting::homeBphPhotos();

        $settings = SiteSetting::query()
            ->whereNotIn('group', self::RESTRICTED_GROUPS)
            ->whereNotIn('key', array_merge(self::RESTRICTED_KEYS, [SiteSetting::HOME_BPH_PHOTOS_KEY]))
            ->orderBy('group')
            ->orderBy('key')
            ->get();

        return view('dashboard.admin.site-settings.index', compact('settings', 'homeBphPhotos'));
    }

    public function updateHomeBphPhotos(Request $request): RedirectResponse|JsonResponse
    {
        $rules = [];
        $messages = [];
        foreach (SiteSetting::HOME_BPH_SLOTS as $slot => $meta) {
            $rules["{$slot}_photo"] = ['nullable', 'image', 'mimes:png,webp,jpg,jpeg', 'max:10240'];
            $rules["{$slot}_alt"] = ['nullable', 'string', 'max:160'];
            $rules["reset_{$slot}"] = ['nullable', 'boolean'];
            $messages["{$slot}_photo.max"] = 'Ukuran foto maksimal 10 MB.';
            $messages["{$slot}_photo.mimes"] = 'Format foto harus PNG, WebP, atau JPG.';
            $messages["{$slot}_photo.image"] = 'File yang diunggah harus berupa gambar yang valid.';
        }

        $validated = $request->validate($rules, $messages);

        $setting = SiteSetting::ensureHomeBphPhotosSetting();
        $data = is_array($setting->data) ? $setting->data : [];

        foreach (SiteSetting::HOME_BPH_SLOTS as $slot => $meta) {
            $current = is_array($data[$slot] ?? null) ? $data[$slot] : [];
            $oldPath = is_string($current['path'] ?? null) && trim($current['path']) !== ''
                ? ltrim(trim($current['path']), '/')
                : null;

            $newPath = $oldPath;

            if ($request->boolean("reset_{$slot}")) {
                if ($oldPath !== null) {
                    Storage::disk('public')->delete($oldPath);
                }
                $newPath = null;
            }

            if ($request->hasFile("{$slot}_photo")) {
                if ($oldPath !== null) {
                    Storage::disk('public')->delete($oldPath);
                }
                // Simpan file asli (PNG/WebP transparan tetap terjaga 100%)
                $newPath = $request->file("{$slot}_photo")->store('site-settings/home-bph', 'public');
            }

            $altText = trim((string) ($validated["{$slot}_alt"] ?? ($current['alt'] ?? $meta['default_alt'])));
            if ($altText === '') {
                $altText = $meta['default_alt'];
            }

            $data[$slot] = [
                'path' => $newPath,
                'alt' => $altText,
            ];
        }

        $setting->update(['data' => $data]);

        ActivityLogger::record(
            'site_setting.home_bph_photos',
            'Memperbarui foto BPH halaman beranda.',
            $setting
        );

        $freshPhotos = SiteSetting::homeBphPhotos();

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => 'Foto BPH halaman beranda berhasil diperbarui.',
                'photos' => $freshPhotos,
            ]);
        }

        return redirect()->route('dashboard.admin.site-settings.index')->with([
            'type' => 'success',
            'message' => 'Foto BPH halaman beranda berhasil diperbarui.',
        ]);
    }

    public function update(Request $request, SiteSetting $siteSetting, HtmlSanitizer $sanitizer): RedirectResponse
    {
        abort_if(
            in_array($siteSetting->group, self::RESTRICTED_GROUPS, true)
                || in_array($siteSetting->key, self::RESTRICTED_KEYS, true),
            403,
            'Pengaturan sistem dan toko iThings tidak dapat diubah melalui halaman Konten Website.'
        );

        $editorMode = (string) $request->input('editor_mode', 'json');

        if ($editorMode === 'visual' && is_array($request->input('fields'))) {
            $validated = $request->validate([
                'label' => ['required', 'string', 'max:255'],
                'fields' => ['required', 'array'],
            ]);

            $existing = is_array($siteSetting->data) ? $siteSetting->data : [];
            $merged = $existing;

            foreach ($validated['fields'] as $fieldKey => $fieldValue) {
                if (! array_key_exists($fieldKey, $existing)) {
                    continue;
                }

                $stringVal = is_string($fieldValue) ? $fieldValue : (string) ($fieldValue ?? '');
                if (is_array($existing[$fieldKey]) && array_key_exists('content', $existing[$fieldKey])) {
                    $merged[$fieldKey]['content'] = $stringVal;
                } elseif (! is_array($existing[$fieldKey])) {
                    $merged[$fieldKey] = $stringVal;
                }
            }

            $sanitized = $this->sanitizeSettingData($merged, $sanitizer);

            $siteSetting->update([
                'label' => $validated['label'],
                'data' => $sanitized,
            ]);

            ActivityLogger::record('site_setting.update', "Memperbarui pengaturan situs \"{$siteSetting->label}\" ({$siteSetting->key}).", $siteSetting);

            return redirect()->route('dashboard.admin.site-settings.index')->with([
                'type' => 'success',
                'message' => "Pengaturan \"{$siteSetting->label}\" berhasil disimpan.",
            ]);
        }

        $validated = $request->validate([
            'label' => ['required', 'string', 'max:255'],
            'data_json' => ['required', 'string'],
        ]);

        $decoded = json_decode($validated['data_json'], true);
        if (json_last_error() !== JSON_ERROR_NONE || ! is_array($decoded)) {
            return redirect()->back()->withInput()->with([
                'type' => 'error',
                'message' => 'Format JSON tidak valid pada '.$siteSetting->key.': '.json_last_error_msg(),
            ]);
        }

        $sanitized = $this->sanitizeSettingData($decoded, $sanitizer);

        $siteSetting->update([
            'label' => $validated['label'],
            'data' => $sanitized,
        ]);

        return redirect()->route('dashboard.admin.site-settings.index')->with([
            'type' => 'success',
            'message' => "Pengaturan \"{$siteSetting->label}\" berhasil disimpan.",
        ]);
    }

    /**
     * @param  array<mixed>  $data
     * @return array<mixed>
     */
    private function sanitizeSettingData(array $data, HtmlSanitizer $sanitizer): array
    {
        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $data[$key] = $this->sanitizeSettingData($value, $sanitizer);
            } elseif (is_string($value) && str_contains($value, '<')) {
                $data[$key] = $sanitizer->sanitize($value);
            }
        }

        return $data;
    }
}
