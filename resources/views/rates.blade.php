@extends('layout')
@section('title', 'Прайс')
@section('content')
<div class="heading project-banner rate-banner">
    <div class="banner-copy"><h1>Прайс</h1><p>Обновлённые цены применяются к новым расчётам.</p></div>
    <img class="banner-art" src="{{ asset('glazing-profile.webp') }}" width="560" height="180" alt="">
</div>
@include('rate-import')
<form method="post" action="{{ route('rates.update') }}" class="rate-form">
    @csrf
    @method('PUT')
    <input type="hidden" name="revision" value="{{ $revision }}">
    <div class="rate-grid">
        @foreach ([
            'Изготовление конструкций' => array_keys(\App\Services\GlazingEstimate::TYPES),
            'Профили и стеклопакеты' => [...\App\Services\GlazingEstimate::PROFILES, ...\App\Services\GlazingEstimate::GLAZING],
            'Фурнитура' => \App\Services\GlazingEstimate::HARDWARE,
            'Работы и услуги' => [...\App\Services\GlazingEstimate::WORK, ...\App\Services\GlazingEstimate::ORDER_SERVICES],
        ] as $group => $codes)
            <section class="panel">
                <h2>{{ $group }}</h2>
                @foreach ($codes as $code)
                    @php($rate = $rates[$code])
                    <label class="rate">
                        <span>{{ $rate->label }}<small>{{ match ($rate->unit) {
                            '%' => '% от стоимости конструкции',
                            'за заказ' => '₽ за заказ',
                            default => '₽ / '.$rate->unit,
                        } }}</small></span>
                        <input type="number" name="prices[{{ $code }}]" value="{{ old('prices.'.$code, $rate->price) }}" required min="0" max="{{ $rate->unit === '%' ? 100 : 1000000 }}">
                    </label>
                @endforeach
            </section>
        @endforeach
    </div>
    <div class="rate-actions"><button type="submit" class="button primary">Сохранить прайс</button></div>
</form>
@endsection
