<?php

namespace App\Services;

use App\Enums\IthingsOrderStatus;
use App\Enums\StudentStatus;
use App\Models\IthingsOrder;
use App\Models\IthingsPromo;
use App\Models\NimRecord;

class IthingsPromoService
{
    public const string GENERIC_INVALID_MESSAGE = 'Kode promo tidak valid atau tidak memenuhi syarat.';

    public function normalizeCode(string $raw): string
    {
        $upper = strtoupper(trim($raw));

        return preg_replace('/[^A-Z0-9_-]+/', '', $upper) ?? '';
    }

    /**
     * Evaluate a promo code securely on the server.
     * Uses generic errors when promo is missing, inactive, expired, or globally exhausted
     * to prevent code enumeration attacks.
     *
     * @return array{valid: bool, promo: ?IthingsPromo, discount: float, message: string}
     */
    public function evaluate(
        string $rawCode,
        float $subtotal,
        string $buyerType = 'ti',
        ?string $normalizedWhatsapp = null,
        ?string $buyerNim = null,
        bool $forUpdate = false,
    ): array {
        $code = $this->normalizeCode($rawCode);
        if ($code === '') {
            return $this->fail(self::GENERIC_INVALID_MESSAGE);
        }

        $query = IthingsPromo::query()->where('code', $code);
        if ($forUpdate) {
            $query->lockForUpdate();
        }

        $promo = $query->first();

        if (! $promo || ! $promo->is_active || ! $promo->isWithinSchedule()) {
            return $this->fail(self::GENERIC_INVALID_MESSAGE);
        }

        if ($promo->max_uses !== null && $promo->used_count >= $promo->max_uses) {
            return $this->fail(self::GENERIC_INVALID_MESSAGE);
        }

        if ((float) $promo->min_subtotal > 0 && $subtotal < (float) $promo->min_subtotal) {
            return $this->fail('Minimum belanja untuk kode promo ini adalah Rp '.number_format((float) $promo->min_subtotal, 0, ',', '.').'.');
        }

        if ($promo->buyer_type_restriction === 'ti') {
            $nim = trim((string) $buyerNim);
            if ($buyerType !== 'ti' || ! preg_match('/^\d{2}24101020\d{2}$/', $nim)) {
                return $this->fail('Kode promo ini khusus Mahasiswa TI UNEJ. Masukkan NIM TI yang valid.');
            }

            if (NimRecord::query()->exists()) {
                $isActiveTi = NimRecord::query()
                    ->where('nim', $nim)
                    ->where('status', StudentStatus::Aktif)
                    ->exists();

                if (! $isActiveTi) {
                    return $this->fail('NIM tidak terdaftar sebagai Mahasiswa TI aktif.');
                }
            }
        } elseif ($promo->buyer_type_restriction === 'umum' && $buyerType !== 'umum') {
            return $this->fail('Kode promo ini khusus pembeli kategori Umum.');
        }

        if ($promo->max_uses_per_buyer > 0 && (filled($normalizedWhatsapp) || filled($buyerNim))) {
            $buyerUsageCount = IthingsOrder::query()
                ->where('promo_id', $promo->id)
                ->where('status', '!=', IthingsOrderStatus::Cancelled->value)
                ->where(function ($q) use ($normalizedWhatsapp, $buyerNim): void {
                    if (filled($normalizedWhatsapp)) {
                        $q->orWhere('buyer_whatsapp', $normalizedWhatsapp);
                    }
                    if (filled($buyerNim)) {
                        $q->orWhere('buyer_nim', trim((string) $buyerNim));
                    }
                })
                ->count();

            if ($buyerUsageCount >= $promo->max_uses_per_buyer) {
                return $this->fail('Batas penggunaan kode promo untuk nomor WhatsApp / NIM ini sudah tercapai.');
            }
        }

        $discount = $promo->calculateDiscount($subtotal);

        return [
            'valid' => true,
            'promo' => $promo,
            'discount' => $discount,
            'message' => "Promo {$promo->name} berhasil diterapkan.",
        ];
    }

    /**
     * @return array{valid: bool, promo: ?IthingsPromo, discount: float, message: string}
     */
    private function fail(string $message): array
    {
        return [
            'valid' => false,
            'promo' => null,
            'discount' => 0.0,
            'message' => $message,
        ];
    }
}
