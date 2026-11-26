<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#1c221e">
    <title>@yield('title') — Контур</title>
    <link rel="stylesheet" href="{{ asset('workspace.css') }}">
    <link rel="icon" type="image/png" href="{{ asset('brand.png') }}">
</head>
<body @class([
    'page-login' => request()->routeIs('login', 'register'),
    'page-calculator' => request()->routeIs('calculator'),
    'page-clients' => request()->routeIs('clients.*'),
    'page-quotes' => request()->routeIs('quotes.*', 'shared.*'),
    'page-rates' => request()->routeIs('rates.*'),
])>
<a href="#main-content" class="skip">К содержанию</a>
<header class="topbar">
    <div class="shell topbar-inner">
        <a class="brand" href="{{ route('calculator') }}">
            <span class="brand-mark" aria-hidden="true"></span>
            <span>КОНТУР<small>Расчёт остекления</small></span>
        </a>
        @if(auth()->check() && !request()->routeIs('shared.*'))
            <nav aria-label="Разделы">
                @foreach ([
                    ['calculator', 'calculator', 'Калькулятор'],
                    ['quotes.index', 'quotes.*', 'История КП'],
                    ['clients.index', 'clients.*', 'Клиенты'],
                ] as [$route, $pattern, $label])
                    <a @if(request()->routeIs($pattern)) aria-current="page" @endif href="{{ route($route) }}">{{ $label }}</a>
                @endforeach
                @can('manage-rates')
                    <a @if(request()->routeIs('rates.*')) aria-current="page" @endif href="{{ route('rates.index') }}">Прайс</a>
                @endcan
                @can('invite-employees')
                    <a @if(request()->routeIs('employees.*')) aria-current="page" @endif href="{{ route('employees.invite') }}">Сотрудники</a>
                @endcan
            </nav>
            <form method="post" action="{{ route('logout') }}">
                @csrf
                <button class="logout" type="submit">Выйти</button>
            </form>
        @endif
    </div>
</header>
<main id="main-content" class="shell" tabindex="-1">
    @if (session('status'))
        <div class="notice success" role="status">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="notice error" role="alert">
            <strong>Проверьте данные</strong>
            <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif
    @yield('content')
</main>
</body>
</html>
