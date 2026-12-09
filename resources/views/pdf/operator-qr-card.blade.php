<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; text-align: center; margin: 12px; color: #0f172a; }
        .card { border: 2px solid #059669; border-radius: 10px; padding: 14px; }
        .factory { font-size: 10px; text-transform: uppercase; color: #059669; font-weight: bold; }
        .name { font-size: 16px; font-weight: bold; margin: 6px 0 2px; }
        .meta { font-size: 11px; color: #475569; margin-bottom: 10px; }
        .qr { width: 150px; height: 150px; margin: 0 auto; }
        .token { font-family: monospace; font-size: 11px; margin-top: 8px; background: #f1f5f9; padding: 4px; }
    </style>
</head>
<body>
    <div class="card">
        <div class="factory">{{ $operator->garmentFactory?->name ?? 'Woven TLS' }}</div>
        <div class="name">{{ $operator->name }}</div>
        <div class="meta">ID: {{ $operator->employee_code }} · Grade: {{ $operator->grade ?? '-' }} · Line: {{ $operator->defaultLine?->code ?? '-' }}</div>
        <img src="{{ $qrDataUri }}" class="qr" alt="QR">
        <div class="token">{{ $operator->qr_token }}</div>
    </div>
</body>
</html>
