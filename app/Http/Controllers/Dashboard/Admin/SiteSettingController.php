<?php

namespace App\Http\Controllers\Dashboard\Admin;

use App\Http\Controllers\Controller;
use App\Models\SiteSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SiteSettingController extends Controller
{
    public function index(): View
    {
        $settings = SiteSetting::query()
            ->orderBy('group')
            ->orderBy('key')
            ->get();

        return view('dashboard.admin.site-settings.index', compact('settings'));
    }

    public function update(Request $request, SiteSetting $siteSetting): RedirectResponse
    {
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

        $siteSetting->update([
            'label' => $validated['label'],
            'data' => $decoded,
        ]);

        return redirect()->route('dashboard.admin.site-settings.index')->with([
            'type' => 'success',
            'message' => "Pengaturan \"{$siteSetting->label}\" berhasil disimpan.",
        ]);
    }
}
