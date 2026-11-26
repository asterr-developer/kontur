<table>
    <thead><tr><th scope="col">Позиция</th><th scope="col">Объём</th><th scope="col">Тариф</th><th scope="col">Сумма</th></tr></thead>
    <tbody>
        @php($group = -1)
        @foreach ($quote->lines as $line)
            @if ($quote->constructions && $group !== $line['group'])
                @php($group = $line['group'])
                <tr class="line-group">
                    <th colspan="4">
                        @if ($group === null)
                            Услуги на заказ
                        @else
                            @php($item = $quote->constructions[$group])
                            {{ $group + 1 }}. {{ $item['type'] }} · {{ $item['width'] }} × {{ $item['height'] }} мм · {{ $item['quantity'] }} шт. · {{ rtrim(rtrim(number_format($item['area'], 6, ',', ' '), '0'), ',') }} м²
                        @endif
                    </th>
                </tr>
            @endif
            <tr>
                <td>{{ $line['label'] }}</td>
                <td class="amount">{{ rtrim(rtrim(number_format($line['quantity'], 6, ',', ' '), '0'), ',') }} {{ $line['unit'] }}</td>
                <td class="amount">{{ number_format($line['price'], 0, ',', ' ') }} {{ $line['price_unit'] ?? '₽' }}</td>
                <td class="amount">{{ number_format($line['amount'], 0, ',', ' ') }} ₽</td>
            </tr>
        @endforeach
    </tbody>
</table>
