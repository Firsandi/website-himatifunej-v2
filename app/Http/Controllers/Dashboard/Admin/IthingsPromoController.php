<?php

namespace App\Http\Controllers\Dashboard\Admin;

use App\Http\Controllers\Controller;
use App\Models\IthingsPromo;
use App\Services\IthingsPromoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class IthingsPromoController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()?->canManageIthingsPromos(), 403, 'Hanya Admin, PEMTEK, atau BPH Umum yang dapat mengelola kode promo.');

        $promos = IthingsPromo::query()
            ->with('creator:id,name')
            ->withCount('orders')
            ->orderByDesc('is_active')
            ->orderByDesc('id')
            ->get();

        return view('dashboard.admin.ithings.promos', compact('promos'));
    }

    public function store(Request $request, IthingsPromoService $promoService): RedirectResponse
    {
        abort_unless($request->user()?->canManageIthingsPromos(), 403);

        $validated = $this->validatePromo($request, $promoService);

        IthingsPromo::query()->create([
            ...$validated,
            'used_count' => 0,
            'is_active' => $request->boolean('is_active', true),
            'created_by' => $request->user()?->id,
        ]);

        return back()->with([
            'type' => 'success',
            'message' => "Kode promo {$validated['code']} berhasil dibuat.",
        ]);
    }

    public function update(Request $request, IthingsPromo $ithingsPromo, IthingsPromoService $promoService): RedirectResponse
    {
        abort_unless($request->user()?->canManageIthingsPromos(), 403);

        $validated = $this->validatePromo($request, $promoService, $ithingsPromo);

        $ithingsPromo->update($validated);

        return back()->with([
            'type' => 'success',
            'message' => "Kode promo {$ithingsPromo->code} berhasil diperbarui.",
        ]);
    }

    public function toggle(Request $request, IthingsPromo $ithingsPromo): RedirectResponse
    {
        abort_unless($request->user()?->canManageIthingsPromos(), 403);

        $ithingsPromo->update(['is_active' => ! $ithingsPromo->is_active]);

        return back()->with([
            'type' => 'success',
            'message' => "Status promo {$ithingsPromo->code} diubah menjadi ".($ithingsPromo->is_active ? 'Aktif' : 'Nonaktif').'.',
        ]);
    }

    public function destroy(Request $request, IthingsPromo $ithingsPromo): RedirectResponse
    {
        abort_unless($request->user()?->canManageIthingsPromos(), 403);

        $code = $ithingsPromo->code;
        $ithingsPromo->delete();

        return back()->with([
            'type' => 'success',
            'message' => "Kode promo {$code} berhasil dihapus.",
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validatePromo(Request $request, IthingsPromoService $promoService, ?IthingsPromo $existing = null): array
    {
        $normalizedCode = $promoService->normalizeCode((string) $request->input('code', ''));
        $request->merge(['code' => $normalizedCode]);

        $validated = $request->validate([
            'code' => [
                'required',
                'string',
                'regex:/^[A-Z0-9_-]{3,40}$/',
                Rule::unique('ithings_promos', 'code')->ignore($existing?->id),
            ],
            'name' => ['required', 'string', 'max:120'],
            'discount_type' => ['required', 'in:percent,fixed'],
            'discount_value' => ['required', 'numeric', 'min:1'],
            'max_discount' => ['nullable', 'numeric', 'min:0'],
            'min_subtotal' => ['nullable', 'numeric', 'min:0'],
            'max_uses' => ['nullable', 'integer', 'min:1'],
            'max_uses_per_buyer' => ['required', 'integer', 'min:1', 'max:50'],
            'buyer_type_restriction' => ['required', 'in:all,ti,umum'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
        ]);

        if ($validated['discount_type'] === 'percent' && (float) $validated['discount_value'] > 90) {
            throw ValidationException::withMessages([
                'discount_value' => 'Diskon persentase maksimal 90% untuk keamanan margin.',
            ]);
        }

        return [
            'code' => $validated['code'],
            'name' => trim($validated['name']),
            'discount_type' => $validated['discount_type'],
            'discount_value' => $validated['discount_value'],
            'max_discount' => filled($validated['max_discount'] ?? null) ? $validated['max_discount'] : null,
            'min_subtotal' => $validated['min_subtotal'] ?? 0,
            'max_uses' => filled($validated['max_uses'] ?? null) ? (int) $validated['max_uses'] : null,
            'max_uses_per_buyer' => (int) $validated['max_uses_per_buyer'],
            'buyer_type_restriction' => $validated['buyer_type_restriction'],
            'starts_at' => $validated['starts_at'] ?? null,
            'ends_at' => $validated['ends_at'] ?? null,
        ];
    }
}
