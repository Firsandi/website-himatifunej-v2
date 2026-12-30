<?php

namespace App\Http\Controllers\Dashboard\Admin;

use App\Http\Controllers\Controller;
use App\Services\ImageOptimizerService;
use App\Services\IthingsSettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class IthingsSettingsController extends Controller
{
    public function edit(Request $request, IthingsSettingsService $settingsService): View
    {
        abort_unless(
            $request->user()?->canManageIthingsSettings(),
            403,
            'Hanya Admin, PEMTEK, BPH Umum, atau BPH Proker iThings yang dapat mengubah pengaturan toko & QRIS.'
        );

        return view('dashboard.admin.ithings.settings', [
            'settings' => $settingsService->get(),
        ]);
    }

    public function update(Request $request, IthingsSettingsService $settingsService): RedirectResponse
    {
        abort_unless(
            $request->user()?->canManageIthingsSettings(),
            403,
            'Hanya Admin, PEMTEK, BPH Umum, atau BPH Proker iThings yang dapat mengubah pengaturan toko & QRIS.'
        );
        $validated = $request->validate([
            'is_open' => ['nullable', 'boolean'],
            'whatsapp_number' => ['required', 'string', 'max:30'],
            'cp_name' => ['required', 'string', 'max:100'],
            'store_notice' => ['nullable', 'string', 'max:1000'],
            'payment_instruction' => ['nullable', 'string', 'max:1000'],
            'auto_cancel_unpaid_days' => ['nullable', 'integer', 'min:0', 'max:30'],
            'qris_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'remove_qris_image' => ['nullable', 'boolean'],
            'wa_template_confirm' => ['required', 'string', 'max:2000'],
            'wa_template_ready' => ['required', 'string', 'max:2000'],
        ]);

        $normalized = $settingsService->normalizeWhatsapp($validated['whatsapp_number']);
        if (strlen($normalized) < 9 || strlen($normalized) > 16) {
            return back()->withInput()->withErrors([
                'whatsapp_number' => 'Format nomor WhatsApp tidak valid.',
            ]);
        }

        $current = $settingsService->get();
        $qrisPath = $current['qris_image'] ?? null;

        if ($request->boolean('remove_qris_image') && $qrisPath) {
            Storage::disk('public')->delete($qrisPath);
            $qrisPath = null;
        }

        if ($request->hasFile('qris_image')) {
            if ($qrisPath) {
                Storage::disk('public')->delete($qrisPath);
            }
            $qrisPath = app(ImageOptimizerService::class)->storeOptimized($request->file('qris_image'), 'ithings/qris', 1400, 90);
        }

        $settingsService->update([
            'is_open' => $request->boolean('is_open'),
            'whatsapp_number' => $normalized,
            'cp_name' => $validated['cp_name'],
            'store_notice' => $validated['store_notice'] ?? '',
            'qris_image' => $qrisPath,
            'payment_instruction' => $validated['payment_instruction'] ?? '',
            'auto_cancel_unpaid_days' => isset($validated['auto_cancel_unpaid_days']) ? (int) $validated['auto_cancel_unpaid_days'] : 3,
            'wa_template_confirm' => $validated['wa_template_confirm'],
            'wa_template_ready' => $validated['wa_template_ready'],
        ]);

        return back()->with([
            'type' => 'success',
            'message' => 'Pengaturan toko iThings berhasil disimpan.',
        ]);
    }
}
