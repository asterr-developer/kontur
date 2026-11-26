@extends('layout')
@section('title', 'Приглашение сотрудника')
@section('content')
<div class="heading section-banner">
    <h1>Приглашение сотрудника</h1>
    <p>Укажите рабочую почту и передайте сотруднику ссылку на регистрацию.</p>
</div>
<div class="workspace">
    <form class="panel stack" method="post" action="{{ route('employees.invite.store') }}">
        @csrf
        <label>Почта сотрудника<input type="email" name="email" required maxlength="180" value="{{ old('email') }}"></label>
        <div><button class="button primary" type="submit">Создать приглашение</button></div>
    </form>
    @if (session('invitation'))
        <section class="panel stack">
            <h2>Ссылка готова</h2>
            <label>Ссылка для сотрудника<input type="url" id="share-link" readonly value="{{ session('invitation') }}"></label>
            <p class="muted">Действует 48 часов и позволяет создать одну учётную запись.</p>
            <div><button class="button secondary" type="button" id="copy-share-link" hidden>Копировать ссылку</button></div>
            <span id="copy-feedback" class="muted" role="status"></span>
        </section>
        <script src="{{ asset('quote-share.js') }}" defer></script>
    @endif
</div>
@endsection
