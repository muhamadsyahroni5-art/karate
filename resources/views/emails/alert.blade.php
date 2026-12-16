<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Peringatan Atlet</title>
</head>
<body style="font-family: Arial, sans-serif; color: #1f2937; line-height: 1.5;">
    <h2 style="color: #b91c1c;">Peringatan Atlet Karate</h2>
    <p><strong>Atlet:</strong> {{ $athlete->full_name }}</p>
    <p><strong>Jenis:</strong> {{ $alert->type->label() }}</p>
    <p><strong>Tingkat:</strong> {{ $alert->severity->label() }}</p>
    <p><strong>Pesan:</strong> {{ $alert->message }}</p>
    <p style="margin-top: 24px;">
        <a href="{{ url('/alerts') }}" style="background: #0f766e; color: #ffffff; padding: 10px 16px; text-decoration: none; border-radius: 6px;">
            Buka Daftar Peringatan
        </a>
    </p>
    <p style="font-size: 12px; color: #6b7280;">Email otomatis dari aplikasi Statistik Atlet Karate.</p>
</body>
</html>
