@extends('layout')
@section('title', 'Регистрация сотрудника')
@section('content')
<div class="login-grid">
    <div class="login-hero">
        <img class="login-art" src="{{ asset('glazing-axonometry.webp') }}" width="485" height="416" alt="">
        <div><h1>Рабочий кабинет</h1><p>Создайте аккаунт, чтобы работать с расчётами и КП.</p></div>
    </div>
    <form class="panel login-form" method="post" action="{{ request()->fullUrl() }}">
        @csrf
        <h2>Регистрация сотрудника</h2>
        <label>Почта<input type="email" readonly value="{{ $email }}" autocomplete="username"></label>
        <label>Имя<input name="name" required maxlength="100" autocomplete="name" value="{{ old('name') }}"></label>
        <label>Пароль<input type="password" name="password" required minlength="12" maxlength="72" autocomplete="new-password"></label>
        <p class="muted">Минимум 12 символов.</p>
        <label>Повторите пароль<input type="password" name="password_confirmation" required autocomplete="new-password"></label>
        <button class="button primary" type="submit">Зарегистрироваться</button>
        <a class="text-link" href="{{ route('login') }}">Уже есть аккаунт</a>
    </form>
</div>
@endsection
