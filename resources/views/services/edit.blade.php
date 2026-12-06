@extends('layouts.app')

@section('title', 'Услуга: ' . $service->name)

@section('content')
    <div class="page-head">
        <div>
            <h1 class="page-title">Редактирование услуги</h1>
            <p class="page-subtitle">{{ $service->name }}</p>
        </div>
        <a class="btn btn--ghost" href="{{ route('services.index') }}">К списку услуг</a>
    </div>

    @include('partials.errors')

    <div class="card">
        @include('services._form', ['service' => $service])
    </div>
@endsection
