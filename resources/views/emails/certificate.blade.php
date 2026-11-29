<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>E-Sertifikat HIMATIF</title>
</head>
<body style="margin:0;padding:24px;background:#f1f5f9;font-family:Arial,Helvetica,sans-serif;color:#0f172a;">
    <div style="max-width:560px;margin:0 auto;background:#ffffff;border-radius:16px;overflow:hidden;border:1px solid #e2e8f0;">
        <div style="background:#002F49;padding:20px 24px;color:#ffffff;">
            <div style="font-size:12px;font-weight:700;letter-spacing:1px;text-transform:uppercase;color:#fde68a;">HIMATIF FASILKOM UNEJ</div>
            <h1 style="margin:6px 0 0;font-size:20px;">E-Sertifikat Anda Siap</h1>
        </div>
        <div style="padding:24px;line-height:1.6;font-size:14px;">
            <p style="margin-top:0;">Halo <strong>{{ $certificate->recipient_name }}</strong> ({{ $certificate->nim }}),</p>
            <p>Berikut kami kirimkan file E-Sertifikat Anda sebagai lampiran email ini:</p>
            <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;padding:14px 16px;margin:16px 0;">
                <div><strong>Kegiatan:</strong> {{ $certificate->title }}</div>
                <div><strong>Kategori:</strong> {{ $certificate->category }}</div>
                @if ($certificate->certificate_number)
                    <div><strong>Nomor Sertifikat:</strong> {{ $certificate->certificate_number }}</div>
                @endif
                @if ($certificate->issued_at)
                    <div><strong>Tanggal Terbit:</strong> {{ $certificate->issued_at->format('d M Y') }}</div>
                @endif
            </div>
            <p style="margin-bottom:0;color:#475569;font-size:12px;">
                Email ini dikirim otomatis oleh sistem E-Sertifikat HIMATIF UNEJ.
            </p>
        </div>
    </div>
</body>
</html>
