@php
    $start = $election->voting_start_at?->copy()->locale('id');
    $end = $election->voting_end_at?->copy()->locale('id');
    $isSameDay = $start && $end && $start->isSameDay($end);
    $scheduleText = $start && $end
        ? ($isSameDay
            ? $start->translatedFormat('l, d F Y').' • Pukul '.$start->format('H.i').' – '.$end->format('H.i').' WIB'
            : $start->translatedFormat('d F Y H.i').' WIB s/d '.$end->translatedFormat('d F Y H.i').' WIB')
        : 'Segera Diumumkan';
@endphp
Halo, Mahasiswa TI!
Pemilihan Ketua Umum HIMATIF {{ $election->year }} segera dimulai.
@if ($election->theme)
Tema: {{ $election->theme }}
@endif

Berikut token pribadi yang kamu perlukan untuk masuk ke bilik suara.

TOKEN VOTING: {{ $voter->token }}
NIM: {{ $voter->nim }}

Waktu Pemilihan:
{{ $scheduleText }}

Cara Memilih:
1. Buka Bilik Suara (NIM & Token otomatis terisi): {{ route('frontpage.pemilu.vote', ['nim' => $voter->nim, 'token' => $voter->token]) }}
2. Pastikan NIM dan token kamu sudah benar.
3. Pilih paslon, lalu konfirmasi suaramu.

Catatan Penting:
- Token ini rahasia, jangan dibagikan kepada siapa pun.
- Token hanya dapat digunakan satu kali saat pemungutan suara.
- Panitia tidak pernah meminta token lewat pesan pribadi.

Kenali paslon, lihat visi & misinya di:
{{ route('frontpage.pemilu') }}

HIMATIF, Muda Tidak Menyerah!
Panitia Pemilu HIMATIF UNEJ
Instagram: @himatifunej
{{ route('frontpage.homepage') }}
