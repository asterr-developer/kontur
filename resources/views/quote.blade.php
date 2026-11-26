@extends('layout')
@section('title', $quote->number())
@section('content')
<div class="heading split section-banner">
    <div>
        <a class="text-link" href="{{ route('quotes.index') }}">История КП</a>
        <h1>{{ $quote->number() }}</h1>
        <p>{{ $quote->statusLabel() }} · {{ ($quote->published_at ?? $quote->created_at)->format('d.m.Y') }}</p>
    </div>
    <div class="workflow-actions">
        @if ($quote->isDraft())
            <a class="button primary" href="{{ route('quotes.edit', $quote) }}">Продолжить расчёт</a>
        @else
            <a class="button primary" href="{{ route('quotes.pdf', $quote) }}"><span class="button-icon icon-download" aria-hidden="true"></span>Скачать PDF</a>
            @if ($versions->last()->is($quote) || $versions->last()->isDraft())
                <form method="post" action="{{ route('quotes.version', $quote) }}">
                    @csrf
                    <button class="button secondary" type="submit">{{ $versions->last()->isDraft() ? 'Открыть черновик новой версии' : 'Создать новую версию' }}</button>
                </form>
            @endif
        @endif
    </div>
</div>
<div class="workspace workflow-grid">
    @include('quote-content')
    <aside class="stack">
        @if (!$quote->isDraft())
            <section class="panel stack">
                <h2>Согласование с клиентом</h2>
                @if ($quote->decision)
                    <p>{{ $quote->statusLabel() }} · {{ $quote->decided_at?->format('d.m.Y, H:i') }}</p>
                    @if ($quote->decision_comment)<p class="decision-comment">{{ $quote->decision_comment }}</p>@endif
                @endif
                @if ($quote->shareIsActive())
                    <label>Ссылка для клиента
                        <input type="url" id="share-link" readonly value="{{ route('shared.show', $quote->share_token) }}">
                    </label>
                    <p class="muted">Действует до {{ $quote->share_expires_at->format('d.m.Y, H:i') }}</p>
                    <div class="workflow-actions">
                        <button type="button" class="button secondary" id="copy-share-link" hidden>Копировать ссылку</button>
                        <a class="button secondary" href="{{ route('shared.show', $quote->share_token) }}">Открыть</a>
                        <form method="post" action="{{ route('quotes.revoke', $quote) }}">
                            @csrf
                            @method('DELETE')
                            <button class="button secondary" type="submit">Отозвать</button>
                        </form>
                    </div>
                    <span class="muted" id="copy-feedback" role="status"></span>
                @elseif (!$quote->decision && $versions->last()->is($quote))
                    <p class="muted">Клиент сможет открыть КП, скачать PDF и ответить по ссылке. Ссылка действует 14 дней.</p>
                    <form method="post" action="{{ route('quotes.share', $quote) }}">
                        @csrf
                        <button class="button primary" type="submit">Создать ссылку</button>
                    </form>
                @elseif (!$quote->decision)
                    <p class="muted">Ссылка доступна для последней выпущенной версии.</p>
                @endif
            </section>
        @endif
        <section class="panel">
            <h2>Версии КП</h2>
            <ul class="versions">
                @foreach ($versions->reverse() as $version)
                    <li>
                        <a class="text-link" @if($quote->is($version)) aria-current="page" @endif href="{{ route('quotes.show', $version) }}">Версия {{ $version->version }}</a>
                        <small>{{ $version->statusLabel() }}</small>
                    </li>
                @endforeach
            </ul>
        </section>
    </aside>
</div>
@if ($quote->shareIsActive())<script src="{{ asset('quote-share.js') }}" defer></script>@endif
@endsection
