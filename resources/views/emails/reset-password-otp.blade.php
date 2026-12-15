<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kode reset kata sandi VITA</title>
</head>
<body style="margin:0;padding:24px;background:#F8FAFC;font-family:Arial,sans-serif;color:#0F172A;">
    <div style="max-width:520px;margin:0 auto;padding:32px;background:#FFFFFF;border:1px solid #E2E8F0;border-radius:16px;">
        <p style="margin:0 0 24px;color:#E42313;font-weight:bold;font-size:22px;">VITA</p>
        <h1 style="font-size:22px;">Reset kata sandi</h1>
        <p>Halo, {{ $name }}. Gunakan kode berikut untuk mengatur ulang kata sandi akun VITA Anda:</p>
        <p style="margin:24px 0;padding:20px;text-align:center;background:#FEF2F2;color:#E42313;border-radius:12px;font-size:32px;font-weight:bold;letter-spacing:8px;">{{ $code }}</p>
        <p>Kode berlaku selama <strong>15 menit</strong>. Jangan bagikan kode ini kepada siapa pun.</p>
        <p style="color:#64748B;font-size:14px;">Jika Anda tidak meminta reset kata sandi, abaikan email ini.</p>
    </div>
</body>
</html>
