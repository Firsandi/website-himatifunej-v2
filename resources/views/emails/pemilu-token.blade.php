<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Token Voting PEMILU HIMATIF {{ $election->year }}</title>
</head>
<body style="font-family: Arial, sans-serif; background-color: #FEF9F1; color: #002F49; padding: 24px;">
    <div style="max-width: 560px; margin: 0 auto; background: #ffffff; border-radius: 12px; padding: 28px; border: 1px solid #e2e8f0;">
        <h2 style="margin-top: 0; color: #002F49;">PEMILU HIMATIF {{ $election->year }}</h2>
        @if ($election->theme)
            <p style="margin: 4px 0 16px; color: #64748b; font-size: 14px;">Tema: <strong>{{ $election->theme }}</strong></p>
        @endif

        <p>Halo Mahasiswa Teknologi Informasi (NIM: <strong>{{ $voter->nim }}</strong>),</p>
        <p>Berikut adalah token unik Anda untuk berpartisipasi dalam pemilihan Ketua &amp; Wakil Ketua HIMATIF UNEJ:</p>

        <div style="background: #002F49; color: #ffffff; text-align: center; padding: 16px; border-radius: 10px; margin: 20px 0; font-size: 24px; font-weight: bold; letter-spacing: 4px;">
            {{ $voter->token }}
        </div>

        <p style="font-size: 14px; color: #475569;">
            Jadwal Voting:
            <strong>{{ $election->voting_start_at?->format('d M Y H:i') }}</strong>
            s/d
            <strong>{{ $election->voting_end_at?->format('d M Y H:i') }}</strong>
        </p>

        <p style="margin: 24px 0;">
            <a href="{{ route('frontpage.pemilu.vote') }}"
                style="display: inline-block; background: #910E19; color: #ffffff; text-decoration: none; padding: 12px 24px; border-radius: 999px; font-weight: bold;">
                Buka Halaman Voting
            </a>
        </p>

        <p style="font-size: 12px; color: #94a3b8; margin-bottom: 0;">
            Token ini bersifat rahasia dan hanya dapat digunakan satu kali.
        </p>
    </div>
</body>
</html>
