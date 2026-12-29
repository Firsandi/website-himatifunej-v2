<?php

namespace App\Services;

use App\Models\IthingsOrder;
use App\Models\SiteSetting;

class IthingsSettingsService
{
    public const string SETTING_KEY = 'ithings_store_settings';

    /**
     * @return array{
     *     is_open: bool,
     *     whatsapp_number: string,
     *     cp_name: string,
     *     store_notice: string,
     *     wa_template_confirm: string,
     *     wa_template_ready: string
     * }
     */
    public function defaults(): array
    {
        return [
            'is_open' => true,
            'whatsapp_number' => '6289503739107',
            'cp_name' => 'Admin iThings HIMATIF',
            'store_notice' => 'Tersedia opsi Ambil Sendiri (COD / area kampus UNEJ) maupun kirim ekspedisi ke seluruh Indonesia.',
            'qris_image' => null,
            'payment_instruction' => 'Pindai atau unduh kode QRIS resmi iThings HIMATIF di samping, bayar sesuai nominal total pesanan, lalu unggah bukti transfer pada kolom di bawah ini sebelum menekan tombol Pesan agar pembayaran dapat segera kami verifikasi.',
            'auto_cancel_unpaid_days' => 3,
            'wa_template_confirm' => "Halo {nama},\nTerima kasih sudah memesan di iThings HIMATIF.\n\nKode Pesanan: {kode}\nRincian:\n{rincian}\n\nSubtotal: {subtotal}\nOngkir: {ongkir}\nTotal: {total}\n\nMetode: {info_pengiriman}\n\nMohon konfirmasi pesanan di atas agar kami dapat mengirimkan detail pembayaran. Terima kasih!",
            'wa_template_ready' => "Halo {nama},\nUpdate pesanan iThings HIMATIF Anda:\n\nKode Pesanan: {kode}\n{info_ambil_atau_resi}\n\nRincian:\n{rincian}\n\nTerima kasih telah berbelanja di iThings HIMATIF!",
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function get(): array
    {
        $defaults = $this->defaults();

        $setting = SiteSetting::query()->firstOrCreate(
            ['key' => self::SETTING_KEY],
            [
                'group' => 'ithings',
                'label' => 'Pengaturan Toko iThings',
                'data' => $defaults,
            ]
        );

        $data = is_array($setting->data) ? $setting->data : [];
        $merged = array_merge($defaults, $data);
        $merged['is_open'] = (bool) ($merged['is_open'] ?? true);
        $merged['auto_cancel_unpaid_days'] = max(0, min(30, (int) ($merged['auto_cancel_unpaid_days'] ?? $defaults['auto_cancel_unpaid_days'])));
        $merged['whatsapp_number'] = $this->normalizeWhatsapp((string) ($merged['whatsapp_number'] ?? $defaults['whatsapp_number']));

        return $merged;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function update(array $data): array
    {
        $defaults = $this->defaults();

        $payload = [
            'is_open' => (bool) ($data['is_open'] ?? false),
            'whatsapp_number' => $this->normalizeWhatsapp((string) ($data['whatsapp_number'] ?? $defaults['whatsapp_number'])),
            'cp_name' => trim((string) ($data['cp_name'] ?? $defaults['cp_name'])) ?: $defaults['cp_name'],
            'store_notice' => trim((string) ($data['store_notice'] ?? $defaults['store_notice'])),
            'qris_image' => array_key_exists('qris_image', $data) ? $data['qris_image'] : ($this->get()['qris_image'] ?? null),
            'payment_instruction' => trim((string) ($data['payment_instruction'] ?? $defaults['payment_instruction'])) ?: $defaults['payment_instruction'],
            'auto_cancel_unpaid_days' => max(0, min(30, (int) ($data['auto_cancel_unpaid_days'] ?? $defaults['auto_cancel_unpaid_days']))),
            'wa_template_confirm' => trim((string) ($data['wa_template_confirm'] ?? $defaults['wa_template_confirm'])) ?: $defaults['wa_template_confirm'],
            'wa_template_ready' => trim((string) ($data['wa_template_ready'] ?? $defaults['wa_template_ready'])) ?: $defaults['wa_template_ready'],
        ];

        SiteSetting::query()->updateOrCreate(
            ['key' => self::SETTING_KEY],
            [
                'group' => 'ithings',
                'label' => 'Pengaturan Toko iThings',
                'data' => $payload,
            ]
        );

        return $payload;
    }

    public function normalizeWhatsapp(string $raw): string
    {
        $digits = preg_replace('/\D+/', '', $raw) ?? '';

        if ($digits === '') {
            return '';
        }

        if (str_starts_with($digits, '0')) {
            return '62'.substr($digits, 1);
        }

        if (str_starts_with($digits, '8')) {
            return '62'.$digits;
        }

        return $digits;
    }

    public function buildAdminWhatsappUrl(?string $message = null): string
    {
        $settings = $this->get();
        $number = $settings['whatsapp_number'] ?: '6289503739107';
        $url = 'https://wa.me/'.$number;

        if (filled($message)) {
            $url .= '?text='.rawurlencode((string) $message);
        }

        return $url;
    }

    public function buildOrderFollowUpText(IthingsOrder $order, string $templateKey = 'confirm'): string
    {
        $settings = $this->get();
        $key = $templateKey === 'ready' ? 'wa_template_ready' : 'wa_template_confirm';
        $template = (string) ($settings[$key] ?? $this->defaults()[$key]);

        return $this->interpolateOrderTemplate($template, $order);
    }

    public function buildOrderFollowUpUrl(IthingsOrder $order, string $templateKey = 'confirm'): string
    {
        $message = $this->buildOrderFollowUpText($order, $templateKey);
        $buyerNumber = $this->normalizeWhatsapp($order->buyer_whatsapp);

        return 'https://wa.me/'.$buyerNumber.'?text='.rawurlencode($message);
    }

    public function buildBuyerToAdminOrderUrl(IthingsOrder $order): string
    {
        $order->loadMissing(['items', 'batch']);

        $itemsText = $this->formatItemsList($order);
        $lines = [
            'Halo Admin iThings HIMATIF,',
            'Saya baru saja membuat pesanan melalui website:',
            '',
            "Kode Pesanan: {$order->order_code}",
            "Nama: {$order->buyer_name}",
        ];

        if ($order->buyer_type === 'ti' && filled($order->buyer_angkatan)) {
            $lines[] = "Angkatan: {$order->buyer_angkatan}".(filled($order->buyer_nim) ? " (NIM: {$order->buyer_nim})" : '');
        } elseif ($order->buyer_type === 'umum' && filled($order->buyer_affiliation)) {
            $lines[] = "Instansi: {$order->buyer_affiliation}";
        }

        $lines[] = "Metode: {$order->deliveryMethodLabel()}";
        if ($order->delivery_method === 'shipping') {
            $fullAddr = $order->fullShippingAddress();
            if ($fullAddr !== '') {
                $lines[] = "Alamat Pengiriman: {$fullAddr}";
            }
        }
        $lines[] = '';
        $lines[] = "Rincian:\n{$itemsText}";
        $lines[] = '';
        $lines[] = "Subtotal: {$order->formatted_subtotal}";

        if ((float) $order->discount_amount > 0) {
            $promoLabel = filled($order->promo_code) ? " ({$order->promo_code})" : '';
            $lines[] = "Diskon Promo{$promoLabel}: -{$order->formatted_discount_amount}";
        }

        $lines[] = ($order->delivery_method === 'shipping' ? 'Total Produk' : 'Total Akhir').": {$order->formatted_total_amount}"
            .($order->delivery_method === 'shipping' && (float) $order->shipping_cost <= 0 ? ' (belum termasuk ongkir - mohon info ongkos kirimnya ya Admin)' : '');
        $lines[] = "Metode Bayar: {$order->paymentMethodLabel()}";

        if (filled($order->payment_proof_path)) {
            $lines[] = 'Status Bukti Bayar: Sudah diunggah di website.';
        }

        $lines[] = '';
        $lines[] = 'Mohon bantuannya untuk konfirmasi pesanan. Terima kasih!';

        return $this->buildAdminWhatsappUrl(implode("\n", $lines));
    }

    private function interpolateOrderTemplate(string $template, IthingsOrder $order): string
    {
        $order->loadMissing(['items', 'batch']);

        $shippingInfo = $order->delivery_method === 'shipping'
            ? 'Kirim Ekspedisi ke '.trim(implode(', ', array_filter([$order->shipping_city, $order->courier_preference])))
            : 'Ambil Sendiri'
                .($order->batch?->pickup_schedule ? ' ('.$order->batch->pickup_schedule.')' : '');

        if ($order->delivery_method === 'shipping') {
            $readyInfo = filled($order->tracking_number)
                ? "Pesanan Anda telah dikirim.\nNo. Resi: {$order->tracking_number}"
                    .($order->courier_preference ? " ({$order->courier_preference})" : '')
                : 'Pesanan Anda sedang dipersiapkan untuk pengiriman ekspedisi.';
        } else {
            $schedule = $order->batch?->pickup_schedule ?: 'sesuai jadwal pengambilan dari penjual';
            $location = $order->batch?->pickup_location ?: 'Sekretariat HIMATIF UNEJ';
            $readyInfo = "Pesanan Anda siap diambil!\nJadwal: {$schedule}\nLokasi: {$location}";
        }

        $replacements = [
            '{nama}' => $order->buyer_name,
            '{kode}' => $order->order_code,
            '{rincian}' => $this->formatItemsList($order),
            '{subtotal}' => $order->formatted_subtotal,
            '{ongkir}' => $order->formatted_shipping_cost,
            '{total}' => $order->formatted_total_amount,
            '{info_pengiriman}' => $shippingInfo,
            '{info_ambil_atau_resi}' => $readyInfo,
        ];

        return strtr($template, $replacements);
    }

    private function formatItemsList(IthingsOrder $order): string
    {
        return $order->items
            ->map(function ($item): string {
                $variant = filled($item->variant) ? " ({$item->variant})" : '';
                $notes = filled($item->item_notes) ? " [Catatan: {$item->item_notes}]" : '';

                return "- {$item->product_name}{$variant} x{$item->quantity} = {$item->formatted_subtotal}{$notes}";
            })
            ->implode("\n");
    }
}
