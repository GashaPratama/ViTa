<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kode verifikasi VITA</title>
</head>
<body style="margin:0;background:#f8f9fa;color:#1e293b;font-family:Arial,sans-serif">
    <main style="max-width:560px;margin:32px auto;padding:32px;background:#fff;border:1px solid #e2e8f0;border-radius:16px">
        <p style="margin:0 0 8px;color:#e42313;font-weight:bold;letter-spacing:2px">VITA</p>
        <h1 style="font-size:22px">Verifikasi email Anda</h1>
        <p>Halo {{ $name }}, gunakan kode berikut untuk menyelesaikan pendaftaran akun VITA:</p>
        <p style="margin:24px 0;padding:16px;text-align:center;border-radius:12px;background:#fff0ee;color:#b71c1c;font-size:32px;font-weight:bold;letter-spacing:8px">
            {{ $code }}
        </p>
        <p>Kode berlaku selama 10 menit. Jangan bagikan kode ini kepada siapa pun.</p>
        <p style="color:#64748b;font-size:13px">Jika Anda tidak membuat akun VITA, abaikan email ini.</p>
    </main>
</body>
</html>
