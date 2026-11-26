@php($import = session('rates_import'))
<section class="panel import-panel stack">
    <div class="split">
        <div><h2>Импорт прайса из Excel</h2><p class="muted">Используйте шаблон и внесите новые значения в столбец «Тариф».</p></div>
        <a class="button secondary" href="{{ route('rates.template') }}"><span class="button-icon icon-download" aria-hidden="true"></span>Скачать XLSX</a>
    </div>
    <form class="workflow-actions" method="post" enctype="multipart/form-data" action="{{ route('rates.import.preview') }}">
        @csrf
        <label>Файл прайса<input type="file" name="workbook" accept=".xlsx" required></label>
        <button class="button secondary" type="submit">Проверить файл</button>
    </form>
    @if ($import && $import['expires'] > now()->getTimestamp())
        <section class="stack">
            <h3>Изменения перед применением</h3>
            <div class="table-wrap">
                <table>
                    <thead><tr><th scope="col">Позиция</th><th scope="col">Было</th><th scope="col">Станет</th></tr></thead>
                    <tbody>
                        @foreach ($import['changes'] as $change)
                            <tr>
                                <td>{{ $change['label'] }}</td>
                                <td class="amount">{{ number_format($change['old'], 0, ',', ' ') }} {{ $change['unit'] === '%' ? '%' : '₽' }}</td>
                                <td class="amount"><strong>{{ number_format($change['new'], 0, ',', ' ') }} {{ $change['unit'] === '%' ? '%' : '₽' }}</strong></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <form method="post" action="{{ route('rates.import.apply') }}">
                @csrf
                <input type="hidden" name="token" value="{{ $import['token'] }}">
                <button class="button primary" type="submit">Применить изменения</button>
            </form>
        </section>
    @endif
</section>
