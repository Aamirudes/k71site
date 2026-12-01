<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>KOT #{{ $order->order_number }}</title>
    <style>
        body { font-family: ui-monospace, SFMono-Regular, Menlo, monospace; margin: 0; padding: 16px; color: #000; background: #fff; max-width: 340px; }
        h1 { font-size: 16px; margin: 0 0 4px; text-transform: uppercase; }
        .meta { font-size: 12px; border-bottom: 1px dashed #000; padding-bottom: 8px; margin-bottom: 10px; }
        .item { margin-bottom: 8px; font-size: 13px; }
        .alert { border: 1px solid #000; padding: 6px; font-weight: 700; font-size: 12px; margin-bottom: 8px; }
        @media print { .no-print { display: none; } }
    </style>
</head>
<body>
    <div class="no-print" style="margin-bottom:12px;">
        <button onclick="window.print()" style="padding:6px 12px;font-weight:700;cursor:pointer;">Print KOT</button>
    </div>
    <h1>{{ $vendor->shop_name }} — KOT</h1>
    <div class="meta">
        Order: <strong>#{{ $order->order_number }}</strong><br>
        Mode: {{ strtoupper(str_replace('_', ' ', $order->service_mode ?? $order->order_type)) }}<br>
        @if($order->table)Table: <strong>{{ $order->table->label }}</strong><br>@endif
        @if($order->priority === 'rush')<strong>*** RUSH PRIORITY ***</strong><br>@endif
        Time: {{ optional($order->created_at)->format('d M Y H:i') }}
    </div>

    @if($order->allergy_notes)
        <div class="alert">ALLERGY WARNING: {{ $order->allergy_notes }}</div>
    @endif
    @if($order->kitchen_notes)
        <div class="alert">NOTES: {{ $order->kitchen_notes }}</div>
    @endif

    @foreach($order->items as $item)
        <div class="item">
            <strong>{{ $item->quantity }}x {{ $item->snapshot['title'] ?? 'Dish' }}</strong>
            @if($item->kitchenStation)<br><small>[{{ $item->kitchenStation->name }}]</small>@endif
            @if($item->special_instructions)<br><small>-> {{ $item->special_instructions }}</small>@endif
        </div>
    @endforeach
</body>
</html>
