<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $heading }}</title>
</head>
<body style="font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; background:#FAF5EB; color:#102332; margin:0; padding:24px;">
    <div style="max-width:560px; margin:0 auto; background:#ffffff; border-radius:24px; border:1px solid #DDD4C0; overflow:hidden;">
        <div style="background:#0B2538; color:#ffffff; padding:24px 28px;">
            <div style="font-size:11px; font-weight:700; letter-spacing:0.14em; text-transform:uppercase; color:#E6DEC8;">Pengingat Approval Publikasi HIMATIF</div>
            <h1 style="margin:8px 0 0; font-size:19px;">{{ $heading }}</h1>
        </div>
        <div style="padding:24px 28px; font-size:14px; line-height:1.65;">
            <p style="margin-top:0;">Halo <strong>{{ $user->name }}</strong>,</p>
            <p>{{ $bodyText }}</p>
            <p style="margin:22px 0;">
                <a href="{{ $actionUrl }}" style="display:inline-block; background:#8C2518; color:#ffffff; text-decoration:none; font-weight:700; padding:11px 22px; border-radius:999px;">
                    Buka Tiket Publikasi &rarr;
                </a>
            </p>
            <p style="font-size:12px; color:#5F6368; margin-bottom:0;">Pengingat ini akan berhenti otomatis setelah tiket di-ACC atau dikembalikan untuk revisi.</p>
        </div>
    </div>
</body>
</html>
