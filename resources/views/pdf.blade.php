<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 42px; }
        body { font-family: "DejaVu Sans", sans-serif; color: #202722; font-size: 11px; }
        .brand { border-top: 4px solid #ab8b56; padding-top: 14px; letter-spacing: 2px; color: #363e33; font-size: 15px; font-weight: bold; }
        h1 { font-size: 24px; margin: 22px 0 4px; }
        .muted { color: #4b6265; }
        .meta { margin: 26px 0; overflow-wrap: break-word; }
        .meta p { margin: 8px 0; }
        table { width: 100%; border-collapse: collapse; font-size: 10px; }
        th, td { border-bottom: 1px solid #dfded7; padding: 10px 6px; text-align: left; }
        th { background: #f1ede0; }
        .amount { white-space: nowrap; }
        .line-group th { background: #f5f2e8; page-break-after: avoid; }
        .discount-summary { text-align: right; margin-top: 17px; }
        .discount-summary p { margin: 4px 0; }
        .quote-total { page-break-inside: avoid; margin-top: 24px; padding: 12px; text-align: right; background: #363e33; color: #ffffff; font-size: 17px; }
    </style>
</head>
<body>
    <div class="brand">КОНТУР · ОСТЕКЛЕНИЕ</div>
    <h1>Коммерческое предложение</h1>
    <div class="muted">{{ $quote->number() }} от {{ ($quote->published_at ?? $quote->created_at)->format('d.m.Y') }}</div>
    <div class="meta">
        <p><strong>Заказчик:</strong> {{ $quote->client }}</p>
        <p><strong>Объект:</strong> {{ $quote->project }}</p>
        @unless ($quote->constructions)<p><strong>Конструкция:</strong> {{ $quote->width }} × {{ $quote->height }} мм · {{ $quote->quantity }} шт.</p>@endunless
    </div>
    @include('quote-lines')
    @include('quote-totals')
</body>
</html>
