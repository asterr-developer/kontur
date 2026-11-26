@extends('layout')
@section('title', 'Вход')
@section('content')
<div class="login-grid">
    <div class="login-hero">
        <img class="login-art" src="{{ asset('glazing-axonometry.webp') }}" width="485" height="416" alt="">
        <div>
            <h1>Расчёт остекления</h1>
            <p>Подготовьте расчёт и коммерческое предложение для клиента.</p>
        </div>
    </div>
    <form class="panel login-form" method="post" action="{{ route('login') }}">
        @csrf
        <h2>Вход для менеджера</h2>
        <label>Почта<input type="email" name="email" required autocomplete="username" value="{{ old('email') }}"></label>
        <label>Пароль<input type="password" name="password" required autocomplete="current-password"></label>
        <button class="button primary" type="submit">Войти</button>
        <p class="muted">Для регистрации попросите администратора прислать приглашение.</p>
    </form>
</div>
@endsection
