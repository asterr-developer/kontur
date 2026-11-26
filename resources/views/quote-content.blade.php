<div class="panel quote-card">
    <dl class="quote-meta">
        <div><dt>Заказчик</dt><dd>{{ $quote->client ?: 'Не указан' }}</dd></div>
        <div><dt>Объект</dt><dd>{{ $quote->project ?: 'Не указан' }}</dd></div>
        @unless ($quote->constructions)<div><dt>Конструкция</dt><dd>{{ $quote->width }} × {{ $quote->height }} мм · {{ $quote->quantity }} шт.</dd></div>@endunless
    </dl>
    <div class="table-wrap">@include('quote-lines')</div>
    @include('quote-totals')
</div>
