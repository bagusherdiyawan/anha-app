<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Koneksi Server Terganggu — ANHA Admin</title>
    <style>
        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #f8fafc;
            color: #0f172a;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            padding: 1.5rem;
        }
        .card {
            max-width: 440px;
            width: 100%;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 2rem;
            text-align: center;
            box-shadow: 0 1px 3px rgba(15, 23, 42, 0.08);
        }
        .code {
            display: inline-block;
            font-size: 0.75rem;
            font-weight: 600;
            color: #b91c1c;
            background: #fef2f2;
            border: 1px solid #fecaca;
            border-radius: 9999px;
            padding: 0.25rem 0.75rem;
            margin-bottom: 1rem;
        }
        h1 {
            margin: 0 0 0.5rem;
            font-size: 1.25rem;
        }
        p {
            margin: 0 0 1.5rem;
            font-size: 0.925rem;
            color: #475569;
            line-height: 1.5;
        }
        .actions {
            display: flex;
            gap: 0.75rem;
            justify-content: center;
            flex-wrap: wrap;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 8px;
            padding: 0.6rem 1.1rem;
            font-size: 0.875rem;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            border: 1px solid transparent;
        }
        .btn-primary {
            background: #0f172a;
            color: #ffffff;
        }
        .btn-outline {
            background: #ffffff;
            color: #0f172a;
            border-color: #cbd5e1;
        }
    </style>
</head>
<body>
    <main class="card">
        <span class="code">503 · Gangguan Koneksi</span>
        <h1>Koneksi ke Server Terganggu</h1>
        <p>{{ $message ?? 'Koneksi ke server sedang terganggu. Silakan coba lagi beberapa saat.' }}</p>
        <div class="actions">
            <button type="button" class="btn btn-primary" onclick="window.location.reload()">Muat Ulang</button>
            <a href="{{ url('/dashboard') }}" class="btn btn-outline">Kembali ke Dashboard</a>
        </div>
    </main>
</body>
</html>
