<?php

namespace App\Http\Controllers\Dashboard\Admin;

use App\Http\Controllers\Controller;
use App\Services\IthingsSettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class IthingsSettingsController extends Controller
{
    public function edit(IthingsSettingsService $settingsService): View
    {
        return view('dashboard.admin.ithings.settings', [
            'settings' => $settingsService->get(),
        ]);
    }

    public function update(Request $request, IthingsSettingsService $settingsService): RedirectResponse
    {
        $validated = $request->validate([
            'is_open' => ['nullable', 'boolean'],
            'whatsapp_number' => ['required', 'string', 'max:30'],
            'cp_name' => ['required', 'string', 'max:100'],
            'store_notice' => ['nullable', 'string', 'max:1000'],
            'wa_template_confirm' => ['required', 'string', 'max:2000'],
            'wa_template_ready' => ['required', 'string', 'max:2000'],
        ]);

        $normalized = $settingsService->normalizeWhatsapp($validated['whatsapp_number']);
        if (strlen($normalized) < 9 || strlen($normalized) > 16) {
            return back()->withInput()->withErrors([
                'whatsapp_number' => 'Format nomor WhatsApp tidak valid.',
            ]);
        }

        $settingsService->update([
            'is_open' => $request->boolean('is_open'),
            'whatsapp_number' => $normalized,
            'cp_name' => $validated['cp_name'],
            'store_notice' => $validated['store_notice'] ?? '',
            'wa_template_confirm' => $validated['wa_template_confirm'],
            'wa_template_ready' => $validated['wa_template_ready'],
        ]);

        return back()->with([
            'type' => 'success',
            'message' => 'Pengaturan toko iThings berhasil disimpan.',
        ]);
    }
}
