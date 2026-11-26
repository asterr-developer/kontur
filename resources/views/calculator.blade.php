@extends('layout')
@section('title', 'Калькулятор')
@section('content')
<div class="heading project-banner">
    <div class="banner-copy">
        <h1 @class(['draft-heading' => $draft])>{{ $draft ? 'Редактирование КП' : 'Расчёт остекления' }}</h1>
        <p>Комплектация, работы и коммерческое предложение.</p>
        <a class="jump-summary" href="#estimate-summary">К стоимости заказа</a>
    </div>
    <img class="banner-art" src="{{ asset('atelier-facade.webp') }}" width="840" height="360" alt="">
</div>
@php
    $configuration = $draft?->configuration ?? [];
    $items = array_values((array) old('items', old('quote_form') ? [] : ($configuration['items'] ?? [['work' => ['installation']]])));
    $items = array_slice($items ?: [[]], 0, 20);
@endphp
<form id="calculator" class="workspace estimate-workspace" method="post" action="{{ $draft ? route('quotes.update', $draft) : route('quotes.store') }}" data-preview="{{ route('quotes.preview') }}">
    @csrf
    <input type="hidden" name="quote_form" value="1">
    @if ($draft)<input type="hidden" name="edit_version" value="{{ $draft->edit_version }}">@endif
    <input type="hidden" name="revision" value="{{ $revision }}">
    <div class="stack">
        <section class="panel">
            <h2>Заказчик и объект</h2>
            <div class="field-grid two">
                <label>Клиент из базы
                    <select name="client_id" id="client-select">
                        <option value="">Новый клиент</option>
                        @foreach ($clients as $client)
                            <option value="{{ $client->id }}" @selected((string) old('client_id', $selectedClient) === (string) $client->id)>{{ $client->name }}</option>
                        @endforeach
                    </select>
                </label>
                <label id="new-client">Имя или организация<input name="client" maxlength="120" placeholder="Например, ООО «Линия»" value="{{ old('client', $draft?->client) }}"></label>
                <label>Объект<input name="project" required maxlength="160" placeholder="Например, офис на Лесной" value="{{ old('project', $draft?->project) }}"></label>
            </div>
        </section>
        <section class="panel">
            <div class="section-top">
                <h2>Конструкции</h2>
                <button class="button secondary" type="button" id="add-construction">Добавить конструкцию</button>
            </div>
            <div id="constructions" class="stack">
                @foreach ($items as $index => $item)
                    @include('construction-fields', ['item' => (array) $item])
                @endforeach
            </div>
            <template id="construction-template">
                @include('construction-fields', ['item' => [], 'index' => 0])
            </template>
        </section>
        <section class="panel">
            <h2>Услуги на заказ</h2>
            <div class="options">
                @foreach (\App\Services\GlazingEstimate::ORDER_SERVICES as $code)
                    <label class="option">
                        <input type="checkbox" name="services[]" value="{{ $code }}" @checked(in_array($code, (array) old('services', old('quote_form') ? [] : ($configuration['services'] ?? [])), true))>
                        <span>{{ $rates[$code]->label }}<small>{{ number_format($rates[$code]->price, 0, ',', ' ') }} ₽ за заказ</small></span>
                    </label>
                @endforeach
            </div>
        </section>
        <section class="panel">
            <h2>Скидка</h2>
            <div class="field-grid two">
                <label>Способ расчёта
                    <select name="discount_type">
                        <option value="percent" @selected(old('discount_type', $configuration['discount_type'] ?? 'percent') === 'percent')>Процент от заказа</option>
                        <option value="fixed" @selected(old('discount_type', $configuration['discount_type'] ?? 'percent') === 'fixed')>Фиксированная сумма</option>
                    </select>
                </label>
                <label><span id="discount-label">Размер скидки, %</span><input type="number" name="discount_value" required min="0" value="{{ old('discount_value', $configuration['discount_value'] ?? 0) }}"></label>
            </div>
        </section>
    </div>
    <aside id="estimate-summary" class="panel summary" aria-label="Предварительный расчёт">
        <div class="drawing" aria-hidden="true">
            <span class="drawing-caption">Первая конструкция</span>
            <div class="drawing-figure">
                <div class="window" id="drawing-window"></div>
                <span class="dimension dimension-width" id="drawing-width"></span>
                <span class="dimension dimension-height" id="drawing-height"></span>
            </div>
        </div>
        <div class="summary-body">
            <h2>Стоимость заказа</h2>
            <p class="muted" id="geometry" role="status"></p>
            <ul class="line-list" id="breakdown"></ul>
            <div class="summary-total"><span>Итого</span><output id="total">—</output></div>
            <button class="button primary" type="submit" name="intent" value="publish"><span class="button-icon icon-document" aria-hidden="true"></span>Выпустить КП</button>
            <button class="button secondary draft-button" type="submit" name="intent" value="draft" formnovalidate>Сохранить черновик</button>
            <noscript><p class="muted">Итог появится после сохранения.</p></noscript>
        </div>
    </aside>
</form>
<script src="{{ asset('calculator.js') }}" defer></script>
@endsection
