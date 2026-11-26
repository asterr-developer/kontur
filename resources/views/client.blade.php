@extends('layout')
@section('title', 'Карточка клиента')
@section('content')
<div class="heading split section-banner">
    <div><a class="text-link" href="{{ route('clients.index') }}">Клиенты</a><h1>{{ $client->name }}</h1></div>
    <a class="button primary" href="{{ route('calculator', ['client' => $client->id]) }}">Новый расчёт</a>
</div>
<div class="workspace">
    <section class="panel table-wrap">
        <h2>Предложения клиента</h2>
        @include('quote-history-table')
        @include('pagination', ['pages' => $quotes])
    </section>
    <form method="post" action="{{ route('clients.update', $client) }}" class="panel stack">
        @csrf
        @method('PUT')
        <h2>Контактные данные</h2>
        @include('client-fields', ['entry' => $client])
        <button class="button primary" type="submit">Сохранить клиента</button>
    </form>
</div>
@endsection
