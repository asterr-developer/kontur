@if (($quote->discount['amount'] ?? 0) > 0)
    <div class="discount-summary">
        <p>До скидки <strong>{{ number_format($quote->discount['subtotal'], 0, ',', ' ') }} ₽</strong></p>
        <p>Скидка @if ($quote->discount['type'] === 'percent'){{ $quote->discount['value'] }} % @endif<strong>−{{ number_format($quote->discount['amount'], 0, ',', ' ') }} ₽</strong></p>
    </div>
@endif
<div class="quote-total">Итого <strong>{{ number_format($quote->total, 0, ',', ' ') }} ₽</strong></div>
