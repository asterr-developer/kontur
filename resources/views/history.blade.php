@extends('layout')
@section('title', 'История КП')
@section('content')
<div class="heading split section-banner">
    <div><h1>История КП</h1><p>Сохранённые предложения и цены на момент расчёта.</p></div>
    <a class="button primary" href="{{ route('calculator') }}">Новый расчёт</a>
</div>
<div class="panel table-wrap">@include('quote-history-table')</div>
@include('pagination', ['pages' => $quotes])
@endsection
