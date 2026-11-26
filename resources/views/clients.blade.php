@extends('layout')
@section('title', 'Клиенты')
@section('content')
<div class="heading section-banner"><h1>Клиенты</h1><p>Контакты и история коммерческих предложений.</p></div>
<div class="workspace">
    <div class="stack">
        <form method="get" class="panel client-search">
            <label>Поиск по имени, телефону или почте<input name="q" maxlength="120" value="{{ $search }}"></label>
            <button class="button secondary" type="submit">Найти</button>
            @if ($search !== '')<a href="{{ route('clients.index') }}" class="text-link">Сбросить</a>@endif
        </form>
        <div class="panel table-wrap">
            <table>
                <thead><tr><th scope="col">Клиент</th><th scope="col">Контакты</th><th scope="col">КП</th></tr></thead>
                <tbody>
                    @forelse ($clients as $entry)
                        <tr><td><a class="text-link" href="{{ route('clients.show', $entry) }}">{{ $entry->name }}</a></td>
                        <td>{{ $entry->phone ?: '—' }} @if($entry->email)<small>{{ $entry->email }}</small>@endif</td>
                        <td>{{ $entry->quotes_count }}</td></tr>
                    @empty
                        <tr><td colspan="3" class="empty">Клиенты не найдены.</td></tr>
                    @endforelse
                </tbody>
            </table>
            @include('pagination', ['pages' => $clients])
        </div>
    </div>
    <form method="post" action="{{ route('clients.store') }}" class="panel stack">
        @csrf
        <h2>Новый клиент</h2>
        @include('client-fields', ['entry' => null])
        <button class="button primary" type="submit">Добавить клиента</button>
    </form>
</div>
@endsection
