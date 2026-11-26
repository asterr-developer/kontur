<table>
    <thead><tr><th scope="col">Номер КП</th><th scope="col">Заказчик и объект</th><th scope="col">Дата</th><th scope="col">Сумма</th></tr></thead>
    <tbody>
        @forelse ($quotes as $quote)
            <tr>
                <td><a class="text-link" href="{{ route('quotes.show', $quote) }}">{{ $quote->number() }}</a><small>{{ $quote->statusLabel() }}</small></td>
                <td>{{ $quote->client ?: 'Клиент не указан' }}<small>{{ $quote->project ?: 'Объект не указан' }}</small></td>
                <td>{{ $quote->created_at->format('d.m.Y') }}</td>
                <td class="amount">{{ number_format($quote->total, 0, ',', ' ') }} ₽</td>
            </tr>
        @empty
            <tr><td colspan="4" class="empty">Предложений пока нет.</td></tr>
        @endforelse
    </tbody>
</table>
