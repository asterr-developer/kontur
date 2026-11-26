@extends('layout')
@section('title', $quote->number())
@section('content')
<div class="heading split section-banner">
    <div>
        <h1>Коммерческое предложение</h1>
        <p>{{ $quote->number() }} · {{ ($quote->published_at ?? $quote->created_at)->format('d.m.Y') }}</p>
    </div>
    <a class="button primary" href="{{ route('shared.pdf', $token) }}"><span class="button-icon icon-download" aria-hidden="true"></span>Скачать PDF</a>
</div>
<div class="workspace workflow-grid">
    @include('quote-content')
    <section class="panel stack">
        <h2>Ваш ответ</h2>
        @if ($quote->decision)
            <p>{{ $quote->statusLabel() }}. Ответ сохранён для этой версии.</p>
            @if ($quote->decision_comment)<p class="decision-comment">{{ $quote->decision_comment }}</p>@endif
        @else
            <form method="post" action="{{ route('shared.respond', $token) }}">
                @csrf
                <button class="button primary" type="submit" name="decision" value="accepted">Подтвердить предложение</button>
            </form>
            <form class="stack" method="post" action="{{ route('shared.respond', $token) }}">
                @csrf
                <label>Что нужно изменить?
                    <textarea name="comment" rows="4" maxlength="2000" required>{{ old('comment') }}</textarea>
                </label>
                <button class="button secondary" type="submit" name="decision" value="changes">Запросить правки</button>
            </form>
        @endif
    </section>
</div>
@endsection
