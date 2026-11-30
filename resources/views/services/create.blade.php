@extends('layouts.app')

@section('title', 'Новая услуга')

@section('content')
    <div class="page-head">
        <div>
            <h1 class="page-title">Новая услуга</h1>
            <p class="page-subtitle">Заполните карточку дополнительной услуги.</p>
        </div>
        <a class="btn btn--ghost" href="{{ route('services.index') }}">К списку услуг</a>
    </div>

    @include('partials.errors')

    <div class="card">
        @include('services._form', ['service' => $service])
    </div>
@endsection
