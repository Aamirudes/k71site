<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>QR Table Cards — {{ $vendor->shop_name }}</title>
    <style>
        body { font-family: system-ui, -apple-system, sans-serif; margin: 0; padding: 24px; background: #f8fafc; color: #0f172a; }
        .no-print { max-width: 960px; margin: 0 auto 20px; display: flex; justify-content: space-between; align-items: center; gap: 12px; }
        .grid { max-width: 960px; margin: 0 auto; display: grid; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap: 20px; }
        .card { background: #fff; border: 2px solid #0f172a; border-radius: 18px; padding: 20px; text-align: center; page-break-inside: avoid; }
        .brand { font-size: 12px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.08em; color: #ea580c; }
        .table-label { font-size: 26px; font-weight: 900; margin: 6px 0 4px; }
        .area { font-size: 12px; color: #64748b; margin-bottom: 12px; }
        .qr-wrap { display: inline-block; padding: 10px; border: 1px solid #e2e8f0; border-radius: 12px; background: #fff; }
        .hint { font-size: 12px; font-weight: 700; margin-top: 12px; color: #334155; }
        .url { font-size: 10px; color: #64748b; word-break: break-all; margin-top: 6px; font-family: monospace; }
        @media print { .no-print { display: none; } body { background: #fff; padding: 8px; } }
    </style>
</head>
<body>
    <div class="no-print">
        <div>
            <strong>{{ $vendor->shop_name }}</strong> — Printable QR Table Standees
        </div>
        <button onclick="window.print()" style="background:#0f172a;color:#fff;border:none;padding:10px 18px;border-radius:10px;font-weight:700;cursor:pointer;">
            Print All Cards
        </button>
    </div>

    <div class="grid">
        @foreach($tables as $table)
            <div class="card">
                <div class="brand">{{ $vendor->shop_name }} · K71 Food</div>
                <div class="table-label">{{ $table->label }}</div>
                <div class="area">{{ $table->area?->name ?? 'Main Dining' }} · {{ $table->seating_capacity }} Seats</div>
                <div class="qr-wrap">
                    {!! $table->renderQrSvg(5) !!}
                </div>
                <div class="hint">Scan to view menu, order &amp; call waiter</div>
                <div class="url">{{ route('food.table.scan', $table->qr_token) }}</div>
            </div>
        @endforeach
    </div>
</body>
</html>
