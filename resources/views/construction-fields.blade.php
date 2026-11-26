@php($fields = [
    'type' => ['Тип конструкции', \App\Services\GlazingEstimate::TYPES],
    'profile' => ['Профиль', collect(\App\Services\GlazingEstimate::PROFILES)->mapWithKeys(fn ($code) => [$code => $rates[$code]->label])],
    'glass' => ['Стеклопакет', collect(\App\Services\GlazingEstimate::GLAZING)->mapWithKeys(fn ($code) => [$code => $rates[$code]->label])],
    'hardware' => ['Фурнитура', collect(\App\Services\GlazingEstimate::HARDWARE)->mapWithKeys(fn ($code) => [$code => $rates[$code]->label])],
])
<fieldset class="construction">
    <legend class="visually-hidden">Конструкция <span data-number>{{ $index + 1 }}</span></legend>
    <div class="construction-top">
        <h3 aria-hidden="true">Конструкция <span data-number>{{ $index + 1 }}</span></h3>
        <button type="button" class="button remove" data-remove aria-label="Убрать конструкцию {{ $index + 1 }}"><span aria-hidden="true">×</span></button>
    </div>
    <div class="field-grid two">
        @foreach ($fields as $field => [$label, $choices])
            <label>{{ $label }}
                <select name="items[{{ $index }}][{{ $field }}]" data-field="{{ $field }}">
                    @foreach ($choices as $code => $caption)
                        <option value="{{ $code }}" @selected(($item[$field] ?? null) === $code)>{{ $caption }}</option>
                    @endforeach
                </select>
            </label>
        @endforeach
    </div>
    <div class="field-grid three">
        @foreach (['width' => ['Ширина, мм', 300, 4000, 1500], 'height' => ['Высота, мм', 300, 4000, 1400], 'quantity' => ['Количество, шт.', 1, 50, 1]] as $field => [$label, $min, $max, $default])
            <label>{{ $label }}<input type="number" name="items[{{ $index }}][{{ $field }}]" data-field="{{ $field }}" required min="{{ $min }}" max="{{ $max }}" value="{{ $item[$field] ?? $default }}"></label>
        @endforeach
    </div>
    <div class="options construction-work">
        @foreach (\App\Services\GlazingEstimate::WORK as $code)
            <label class="option">
                <input type="checkbox" name="items[{{ $index }}][work][]" data-field="work" value="{{ $code }}" @checked(in_array($code, (array) ($item['work'] ?? []), true))>
                <span>{{ $rates[$code]->label }}<small>{{ number_format($rates[$code]->price, 0, ',', ' ') }}{{ $rates[$code]->unit === '%' ? ' %' : ' ₽ / '.$rates[$code]->unit }}</small></span>
            </label>
        @endforeach
    </div>
</fieldset>
