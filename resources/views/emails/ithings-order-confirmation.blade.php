<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Konfirmasi Pesanan iThings - {{ $order->order_code }}</title>
</head>
<body style="margin:0; padding:24px; background-color:#FEF9F1; font-family:Nunito, Arial, Helvetica, sans-serif; color:#013049;">
    <table width="100%" cellpadding="0" cellspacing="0" style="max-width:600px; margin:0 auto; background-color:#ffffff; border-radius:18px; overflow:hidden; border:1px solid #DDD4C0;">
        <tr>
            <td style="background-color:#013049; padding:24px 28px; text-align:center;">
                <div style="display:inline-block; background-color:#910E19; color:#FEF9F1; font-size:12px; font-weight:800; letter-spacing:1.5px; text-transform:uppercase; padding:6px 14px; border-radius:999px;">
                    iThings HIMATIF UNEJ
                </div>
                <h1 style="margin:14px 0 0 0; font-size:22px; font-weight:900; color:#FEF9F1;">
                    Terima Kasih atas Pesanan Anda!
                </h1>
            </td>
        </tr>
        <tr>
            <td style="padding:28px;">
                <p style="margin:0 0 14px 0; font-size:14px; line-height:1.6;">
                    Halo <strong>{{ $order->buyer_name }}</strong>,
                </p>
                <p style="margin:0 0 20px 0; font-size:14px; line-height:1.6; color:#334155;">
                    Pesanan Anda telah berhasil tercatat di sistem iThings HIMATIF. Tim kami akan segera menghubungi Anda melalui WhatsApp (<strong>{{ $order->buyer_whatsapp }}</strong>) untuk konfirmasi dan instruksi pembayaran.
                </p>

                <div style="background-color:#013049; color:#FEF9F1; border-radius:14px; padding:18px; text-align:center; margin-bottom:22px;">
                    <div style="font-size:11px; text-transform:uppercase; letter-spacing:1.2px; opacity:0.8;">Kode Pesanan Anda</div>
                    <div style="font-size:26px; font-weight:900; letter-spacing:1.5px; margin-top:4px;">{{ $order->order_code }}</div>
                </div>

                <table width="100%" cellpadding="0" cellspacing="0" style="font-size:13px; margin-bottom:20px; border-collapse:collapse;">
                    <tr>
                        <td style="padding:6px 0; color:#64748b; width:40%;">Metode Penerimaan</td>
                        <td style="padding:6px 0; font-weight:700; color:#013049;">{{ $order->deliveryMethodLabel() }}</td>
                    </tr>
                    @if ($order->delivery_method === 'pickup' && $order->batch)
                        <tr>
                            <td style="padding:6px 0; color:#64748b;">Batch PO</td>
                            <td style="padding:6px 0; font-weight:700; color:#013049;">{{ $order->batch->name }}</td>
                        </tr>
                        @if ($order->batch->pickup_schedule)
                            <tr>
                                <td style="padding:6px 0; color:#64748b;">Jadwal Pengambilan</td>
                                <td style="padding:6px 0; font-weight:700; color:#013049;">{{ $order->batch->pickup_schedule }}</td>
                            </tr>
                        @endif
                    @elseif ($order->delivery_method === 'shipping')
                        <tr>
                            <td style="padding:6px 0; color:#64748b;">Alamat Tujuan</td>
                            <td style="padding:6px 0; font-weight:700; color:#013049;">
                                {{ $order->shipping_address }}{{ $order->shipping_city ? ' - ' . $order->shipping_city : '' }}
                            </td>
                        </tr>
                    @endif
                </table>

                <h2 style="font-size:14px; font-weight:800; color:#013049; margin:0 0 10px 0; padding-bottom:8px; border-bottom:2px solid #910E19;">
                    Rincian Produk
                </h2>
                <table width="100%" cellpadding="0" cellspacing="0" style="font-size:13px; border-collapse:collapse; margin-bottom:18px;">
                    @foreach ($order->items as $item)
                        <tr style="border-bottom:1px solid #F2ECE0;">
                            <td style="padding:10px 0;">
                                <strong style="color:#013049;">{{ $item->product_name }}</strong>
                                @if ($item->variant)
                                    <span style="color:#64748b;"> ({{ $item->variant }})</span>
                                @endif
                                <div style="font-size:12px; color:#64748b;">{{ $item->quantity }} pcs</div>
                            </td>
                            <td style="padding:10px 0; text-align:right; font-weight:800; color:#910E19; white-space:nowrap;">
                                {{ $item->formatted_subtotal }}
                            </td>
                        </tr>
                    @endforeach
                    <tr>
                        <td style="padding:8px 0; color:#64748b;">Subtotal Produk</td>
                        <td style="padding:8px 0; text-align:right; font-weight:700;">{{ $order->formatted_subtotal }}</td>
                    </tr>
                    @if ((float) $order->discount_amount > 0)
                        <tr>
                            <td style="padding:8px 0; color:#047857;">Diskon Promo {{ $order->promo_code ? '(' . $order->promo_code . ')' : '' }}</td>
                            <td style="padding:8px 0; text-align:right; font-weight:700; color:#047857;">- {{ $order->formatted_discount_amount }}</td>
                        </tr>
                    @endif
                    <tr>
                        <td style="padding:10px 0; font-size:15px; font-weight:900; color:#013049;">Estimasi Total</td>
                        <td style="padding:10px 0; text-align:right; font-size:16px; font-weight:900; color:#910E19;">{{ $order->formatted_total_amount }}</td>
                    </tr>
                </table>

                @if ($order->delivery_method === 'shipping')
                    <p style="margin:0 0 18px 0; font-size:12px; color:#64748b;">
                        Ongkos kirim ekspedisi akan dikonfirmasi oleh tim iThings melalui WhatsApp bersama total akhir.
                    </p>
                @endif

                <div style="text-align:center; margin:24px 0 8px 0;">
                    <a href="{{ route('frontpage.ithings.track', ['order_code' => $order->order_code]) }}"
                        style="display:inline-block; background-color:#910E19; color:#FEF9F1; text-decoration:none; font-size:14px; font-weight:800; padding:12px 28px; border-radius:999px;">
                        Lacak Pesanan Saya
                    </a>
                </div>
                <p style="margin:12px 0 0 0; font-size:11px; color:#64748b; text-align:center;">
                    Gunakan kode pesanan di atas beserta 4 digit terakhir nomor WhatsApp Anda (<strong>{{ $order->whatsappLast4() }}</strong>) untuk mengecek status pesanan.
                </p>
            </td>
        </tr>
        <tr>
            <td style="background-color:#FAF5EB; padding:16px 28px; text-align:center; font-size:11px; color:#64748b;">
                Email ini dikirim otomatis oleh sistem iThings HIMATIF UNEJ. Mohon simpan sebagai bukti pemesanan.
            </td>
        </tr>
    </table>
</body>
</html>
