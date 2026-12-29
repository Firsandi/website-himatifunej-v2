<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Konfirmasi Pesanan iThings - {{ $order->order_code }}</title>
</head>
<body style="margin:0; padding:24px 12px; background-color:#FAF5EB; font-family:Nunito, -apple-system, BlinkMacSystemFont, 'Segoe UI', Arial, sans-serif; color:#013049;">
    @php
        $himatifSrc = (! empty($himatifLogoPath) && isset($message))
            ? $message->embed($himatifLogoPath)
            : asset('img/logo.png');
        $ithingsSrc = (! empty($ithingsLogoPath) && isset($message))
            ? $message->embed($ithingsLogoPath)
            : null;
    @endphp

    <table width="100%" cellpadding="0" cellspacing="0" style="max-width:600px; margin:0 auto; background-color:#ffffff; border-radius:20px; overflow:hidden; border:1px solid #DDD4C0;">
        <!-- Header Brand: Logo HIMATIF + Logo iThings -->
        <tr>
            <td style="background-color:#013049; padding:24px 28px;">
                <table width="100%" cellpadding="0" cellspacing="0">
                    <tr>
                        <td style="vertical-align:middle;">
                            <table cellpadding="0" cellspacing="0">
                                <tr>
                                    <td style="vertical-align:middle; padding-right:10px;">
                                        <div style="width:42px; height:42px; border-radius:999px; background-color:#FEF9F1; padding:5px; text-align:center; box-sizing:border-box;">
                                            <img src="{{ $himatifSrc }}" alt="Logo HIMATIF" width="32" height="32" style="display:block; width:32px; height:32px; object-fit:contain; border:0;">
                                        </div>
                                    </td>
                                    @if ($ithingsSrc)
                                        <td style="vertical-align:middle; padding-right:12px;">
                                            <div style="width:42px; height:42px; border-radius:12px; background-color:#FEF9F1; padding:4px; text-align:center; box-sizing:border-box; overflow:hidden;">
                                                <img src="{{ $ithingsSrc }}" alt="Logo iThings" width="34" height="34" style="display:block; width:34px; height:34px; object-fit:cover; border-radius:8px; border:0;">
                                            </div>
                                        </td>
                                    @endif
                                    <td style="vertical-align:middle;">
                                        <div style="font-size:15px; font-weight:800; color:#FEF9F1; letter-spacing:0.3px;">iThings HIMATIF</div>
                                        <div style="font-size:11px; color:#C9D6E2;">Universitas Jember</div>
                                    </td>
                                </tr>
                            </table>
                        </td>
                        <td style="text-align:right; vertical-align:middle;">
                            <span style="display:inline-block; background-color:#910E19; color:#FEF9F1; font-size:11px; font-weight:800; padding:5px 12px; border-radius:999px; letter-spacing:0.4px;">
                                Pesanan Diterima
                            </span>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>

        <!-- Body -->
        <tr>
            <td style="padding:28px;">
                <p style="margin:0 0 10px 0; font-size:15px; font-weight:700; color:#013049;">
                    Halo {{ $order->buyer_name }},
                </p>
                <p style="margin:0 0 20px 0; font-size:14px; line-height:1.6; color:#334155;">
                    Pesanan kamu sudah kami terima. Admin iThings akan segera menghubungi nomor WhatsApp <strong>{{ $order->buyer_whatsapp }}</strong> untuk konfirmasi lebih lanjut.
                </p>

                <!-- Order Code -->
                <table width="100%" cellpadding="0" cellspacing="0" style="background-color:#FAF5EB; border:1px solid #DDD4C0; border-radius:14px; margin-bottom:20px;">
                    <tr>
                        <td style="padding:16px 20px;">
                            <div style="font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:0.8px; color:#5F6368;">Kode Pesanan</div>
                            <div style="font-size:22px; font-weight:900; color:#013049; letter-spacing:1px; margin-top:2px;">{{ $order->order_code }}</div>
                        </td>
                        <td style="padding:16px 20px; text-align:right; vertical-align:middle;">
                            <div style="font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:0.8px; color:#5F6368;">4 Digit Verifikasi</div>
                            <div style="font-size:18px; font-weight:800; color:#910E19; margin-top:2px;">{{ $order->whatsappLast4() }}</div>
                        </td>
                    </tr>
                </table>

                <!-- Delivery Summary -->
                <table width="100%" cellpadding="0" cellspacing="0" style="font-size:13px; margin-bottom:20px; border-collapse:collapse;">
                    <tr>
                        <td style="padding:6px 0; color:#5F6368; width:40%;">Metode Penerimaan</td>
                        <td style="padding:6px 0; font-weight:700; color:#013049;">{{ $order->deliveryMethodLabel() }}</td>
                    </tr>
                    @if ($order->delivery_method === 'pickup' && $order->batch)
                        <tr>
                            <td style="padding:6px 0; color:#5F6368;">Batch</td>
                            <td style="padding:6px 0; font-weight:700; color:#013049;">{{ $order->batch->name }}</td>
                        </tr>
                        @if ($order->batch->pickup_schedule)
                            <tr>
                                <td style="padding:6px 0; color:#5F6368;">Jadwal Pengambilan</td>
                                <td style="padding:6px 0; font-weight:700; color:#013049;">{{ $order->batch->pickup_schedule }}</td>
                            </tr>
                        @endif
                    @elseif ($order->delivery_method === 'shipping')
                        <tr>
                            <td style="padding:6px 0; color:#5F6368;">Alamat Tujuan</td>
                            <td style="padding:6px 0; font-weight:700; color:#013049;">
                                {{ $order->fullShippingAddress() }}
                                @if ($order->shippingMapsUrl())
                                    <br><a href="{{ $order->shippingMapsUrl() }}" style="color:#910E19; font-size:12px;">Lihat Pin Lokasi di Google Maps</a>
                                @endif
                            </td>
                        </tr>
                    @endif
                </table>

                <!-- Items -->
                <h2 style="font-size:13px; font-weight:800; text-transform:uppercase; letter-spacing:0.6px; color:#013049; margin:0 0 8px 0; padding-bottom:8px; border-bottom:2px solid #910E19;">
                    Rincian Pesanan
                </h2>
                <table width="100%" cellpadding="0" cellspacing="0" style="font-size:13px; border-collapse:collapse; margin-bottom:18px;">
                    @foreach ($order->items as $item)
                        <tr style="border-bottom:1px solid #F2ECE0;">
                            <td style="padding:10px 0;">
                                <strong style="color:#013049;">{{ $item->product_name }}</strong>
                                @if ($item->variant)
                                    <div style="font-size:12px; color:#5F6368; margin-top:2px;">{{ $item->variant }}</div>
                                @endif
                                <div style="font-size:12px; color:#5F6368; margin-top:2px;">{{ $item->quantity }} pcs</div>
                            </td>
                            <td style="padding:10px 0; text-align:right; font-weight:800; color:#910E19; white-space:nowrap; vertical-align:top;">
                                {{ $item->formatted_subtotal }}
                            </td>
                        </tr>
                    @endforeach
                    <tr>
                        <td style="padding:8px 0; color:#5F6368;">Subtotal</td>
                        <td style="padding:8px 0; text-align:right; font-weight:700;">{{ $order->formatted_subtotal }}</td>
                    </tr>
                    @if ((float) $order->discount_amount > 0)
                        <tr>
                            <td style="padding:8px 0; color:#047857;">Diskon {{ $order->promo_code ? '(' . $order->promo_code . ')' : '' }}</td>
                            <td style="padding:8px 0; text-align:right; font-weight:700; color:#047857;">- {{ $order->formatted_discount_amount }}</td>
                        </tr>
                    @endif
                    <tr>
                        <td style="padding:10px 0 4px 0; font-size:15px; font-weight:900; color:#013049;">Total</td>
                        <td style="padding:10px 0 4px 0; text-align:right; font-size:16px; font-weight:900; color:#910E19;">{{ $order->formatted_total_amount }}</td>
                    </tr>
                </table>

                @if ($order->delivery_method === 'shipping')
                    <p style="margin:0 0 18px 0; font-size:12px; color:#5F6368;">
                        Ongkos kirim ekspedisi akan diinformasikan admin melalui WhatsApp sebelum pembayaran.
                    </p>
                @endif

                @if (strtolower((string) $order->payment_method) === 'qris' && empty($order->payment_proof_path) && ($autoCancelDays ?? 0) > 0)
                    <table width="100%" cellpadding="0" cellspacing="0" style="background-color:#FFFBEB; border:1px solid #FDE68A; border-radius:12px; margin-bottom:18px;">
                        <tr>
                            <td style="padding:12px 16px; font-size:12px; line-height:1.55; color:#78350F;">
                                <strong>Batas Pembayaran QRIS ({{ $autoCancelDays }} Hari):</strong>
                                Mohon selesaikan pembayaran dan unggah bukti transfer sebelum
                                <strong>{{ $order->created_at?->copy()->addDays($autoCancelDays)->setTimezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB</strong>.
                                Pesanan QRIS tanpa bukti bayar setelah batas waktu tersebut akan dibatalkan dan dihapus otomatis.
                            </td>
                        </tr>
                    </table>
                @endif

                <div style="text-align:center; margin:22px 0 6px 0;">
                    <a href="{{ route('frontpage.ithings.track', ['order_code' => $order->order_code]) }}"
                        style="display:inline-block; background-color:#910E19; color:#FEF9F1; text-decoration:none; font-size:13px; font-weight:800; padding:12px 26px; border-radius:999px;">
                        Cek Status Pesanan
                    </a>
                </div>
            </td>
        </tr>

        <!-- Footer -->
        <tr>
            <td style="background-color:#FAF5EB; padding:16px 28px; border-top:1px solid #F2ECE0;">
                <table width="100%" cellpadding="0" cellspacing="0">
                    <tr>
                        <td style="vertical-align:middle; width:28px; padding-right:10px;">
                            <img src="{{ $himatifSrc }}" alt="HIMATIF" width="24" height="24" style="display:block; width:24px; height:24px; object-fit:contain; border:0;">
                        </td>
                        <td style="font-size:11px; color:#5F6368; line-height:1.5;">
                            <strong style="color:#013049;">HIMATIF Fakultas Ilmu Komputer</strong><br>
                            Universitas Jember - Jalan Kalimantan No. 37
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
