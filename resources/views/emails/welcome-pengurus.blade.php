<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Selamat Datang di Portal HIMATIF</title>
</head>
<body style="font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; background:#FAF5EB; color:#102332; margin:0; padding:24px;">
    <div style="max-width:560px; margin:0 auto; background:#ffffff; border-radius:24px; border:1px solid #DDD4C0; overflow:hidden;">
        <div style="background:#0B2538; color:#ffffff; padding:28px 32px;">
            <div style="font-size:11px; font-weight:700; letter-spacing:0.14em; text-transform:uppercase; color:#E6DEC8;">Portal Internal HIMATIF UNEJ</div>
            <h1 style="margin:8px 0 0; font-size:22px; line-height:1.25;">Selamat Datang, {{ $user->name }}!</h1>
        </div>
        <div style="padding:28px 32px; font-size:14px; line-height:1.65;">
            <p style="margin-top:0;">Akun pengurus Anda telah berhasil diaktifkan di <strong>Portal HIMATIF Universitas Jember</strong>.</p>
            <div style="background:#FAF8F4; border:1px solid #DDD4C0; border-radius:16px; padding:16px 20px; margin:20px 0;">
                <div style="font-size:12px; font-weight:700; color:#8C2518; text-transform:uppercase; margin-bottom:8px;">Informasi Login Alternatif</div>
                <div><strong>Email Kampus (UNEJ):</strong> {{ $user->campusEmail() ?? $user->email }}</div>
                @if ($user->personalEmail())
                    <div><strong>Email Pribadi:</strong> {{ $user->personalEmail() }}</div>
                @endif
                @if ($user->nim)
                    <div><strong>NIM (Username):</strong> {{ $user->nim }}</div>
                @endif
                @if ($divisionName)
                    <div><strong>Divisi / Jabatan:</strong> {{ $positionName ? $positionName . ' — ' : '' }}{{ $divisionName }}</div>
                @endif
                <div style="margin-top:8px; font-size:12px; color:#5F6368;">
                    Anda dapat masuk kapan saja menggunakan <strong>Masuk dengan Google</strong> (email kampus) atau menggunakan <strong>NIM + Password</strong> yang baru saja Anda buat.
                </div>
            </div>
            <p style="margin:24px 0;">
                <a href="{{ route('login') }}" style="display:inline-block; background:#8C2518; color:#ffffff; text-decoration:none; font-weight:700; padding:12px 24px; border-radius:999px;">
                    Buka Portal HIMATIF &rarr;
                </a>
            </p>
            <p style="font-size:12px; color:#5F6368; margin-bottom:0;">
                Jika mengalami kendala akses atau ingin mengganti data resmi, silakan hubungi Divisi Pengembangan Teknologi (PEMTEK).
            </p>
        </div>
    </div>
</body>
</html>
