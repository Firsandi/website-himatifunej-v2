@php
    $logoUrl = asset('img/logo.png');
    $portalUrl = route('frontpage.certificates.index');
    $downloadUrl = $certificate->downloadPageUrl();
    $homeUrl = route('frontpage.homepage');
    $hasAttachment = filled($certificate->file_path) && ! $certificate->usesTemplate();
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="color-scheme" content="light">
<title>E-Sertifikat HIMATIF — {{ $certificate->title }}</title>
<link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700;800;900&display=swap" rel="stylesheet">
<style>
  body, table, td, p, a { -webkit-text-size-adjust: 100%; -ms-text-size-adjust: 100%; }
  img { max-width: 100%; }
  @media only screen and (max-width: 600px) {
    .outer-wrapper { padding: 16px 8px !important; }
    .main-card { width: 100% !important; border-radius: 20px !important; }
    .card-padding { padding-left: 16px !important; padding-right: 16px !important; }
  }
</style>
</head>
<body style="margin:0;padding:0;background-color:#00304B;font-family:'Nunito','Segoe UI',Arial,Helvetica,sans-serif;">

<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" bgcolor="#00304B" style="background-color:#00304B;">
<tr><td align="center" class="outer-wrapper" style="padding:28px 12px;">

  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" bgcolor="#FFF9F1" class="main-card" style="width:100%;max-width:600px;background-color:#FFF9F1;border-radius:28px;overflow:hidden;">

    <!-- Header -->
    <tr>
      <td align="center" style="padding:30px 32px 0 32px;">
        <table role="presentation" cellpadding="0" cellspacing="0" border="0">
          <tr>
            <td valign="middle" style="padding-right:12px;">
              <img src="{{ $logoUrl }}" alt="Logo HIMATIF" width="44" height="44" style="display:block;border:0;outline:none;">
            </td>
            <td valign="middle" style="font-size:26px;font-weight:800;color:#111111;letter-spacing:0.5px;">HIMATIF</td>
          </tr>
        </table>
      </td>
    </tr>

    <!-- Badge + Judul -->
    <tr>
      <td align="center" style="padding:22px 32px 0 32px;">
        <div style="display:inline-block;background-color:#9A0E1A;color:#FFFFFF;font-size:13px;font-weight:800;letter-spacing:1px;padding:9px 24px;border-radius:999px;text-transform:uppercase;">E-Sertifikat Resmi</div>
        <h1 style="margin:16px 0 0 0;font-size:24px;line-height:1.3;color:#111111;font-weight:900;">E-Sertifikat Anda Siap Diunduh</h1>
      </td>
    </tr>

    <!-- Sapaan -->
    <tr>
      <td style="padding:16px 36px 8px 36px;font-size:15px;line-height:1.7;color:#2B3A47;text-align:center;">
        Halo <strong style="color:#00304B;">{{ $certificate->recipient_name }}</strong>
        @if ($certificate->nim)
          ({{ $certificate->nim }})
        @endif
        ,<br>
        Terima kasih atas partisipasi dan kontribusi Anda.
        @if ($hasAttachment)
          File E-Sertifikat terlampir pada email ini.
        @else
          Klik tombol di bawah ini untuk langsung membuka dan mengunduh E-Sertifikat Anda dalam format PNG atau PDF.
        @endif
      </td>
    </tr>

    <!-- Detail Sertifikat -->
    <tr>
      <td class="card-padding" style="padding:16px 28px 8px 28px;">
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" bgcolor="#FFFFFF" style="background-color:#FFFFFF;border-left:6px solid #9A0E1A;border-radius:14px;">
          <tr>
            <td style="padding:20px 22px;font-size:14px;line-height:1.8;color:#2B3A47;">
              <div><strong style="color:#00304B;">Kegiatan:</strong> {{ $certificate->title }}</div>
              <div><strong style="color:#00304B;">Kategori:</strong> {{ $certificate->category }}</div>
              @if ($certificate->recipient_role)
                <div><strong style="color:#00304B;">Peran:</strong> {{ $certificate->recipient_role }}</div>
              @endif
              @if ($certificate->institution)
                <div><strong style="color:#00304B;">Instansi:</strong> {{ $certificate->institution }}</div>
              @endif
              @if ($certificate->certificate_number)
                <div><strong style="color:#00304B;">No. Sertifikat:</strong> <span style="font-family:'Courier New',Courier,monospace;">{{ $certificate->certificate_number }}</span></div>
              @endif
              @if ($certificate->issued_at)
                <div><strong style="color:#00304B;">Tanggal Terbit:</strong> {{ $certificate->issued_at->copy()->locale('id')->translatedFormat('d F Y') }}</div>
              @endif
            </td>
          </tr>
        </table>
      </td>
    </tr>

    <!-- CTA -->
    <tr>
      <td align="center" style="padding:22px 32px 24px 32px;">
        <a href="{{ $hasAttachment ? $portalUrl : $downloadUrl }}" target="_blank" style="display:inline-block;background-color:#9A0E1A;color:#FFFFFF;text-decoration:none;font-size:14px;font-weight:800;padding:13px 34px;border-radius:999px;">
          {{ $hasAttachment ? 'Buka Portal E-Sertifikat' : 'Unduh E-Sertifikat Sekarang' }}
        </a>
      </td>
    </tr>

    <!-- Footer -->
    <tr>
      <td align="center" style="padding:6px 20px 0 20px;">
        <div style="font-size:16px;letter-spacing:3.5px;font-weight:900;color:#00304B;text-transform:uppercase;line-height:1.5;">HIMATIF, Muda Tidak Menyerah!</div>
        <div style="margin:14px 0 0 0;height:2px;background-color:#00304B;font-size:0;line-height:0;">&nbsp;</div>
      </td>
    </tr>
    <tr>
      <td align="center" style="padding:16px 28px 26px 28px;font-size:12px;line-height:1.8;color:#5A6B7B;">
        Email ini dikirim otomatis oleh sistem E-Sertifikat HIMATIF UNEJ.<br>
        Hubungi kami melalui Instagram <a href="https://instagram.com/himatifunej" target="_blank" style="color:#9A0E1A;font-weight:800;text-decoration:none;">@himatifunej</a>.<br>
        <span style="color:#7F8E9C;">&copy; {{ date('Y') }} Himpunan Mahasiswa Teknologi Informasi — <a href="{{ $homeUrl }}" target="_blank" style="color:#7F8E9C;text-decoration:none;">himatifunej.my.id</a></span>
      </td>
    </tr>

  </table>

</td></tr>
</table>

</body>
</html>
