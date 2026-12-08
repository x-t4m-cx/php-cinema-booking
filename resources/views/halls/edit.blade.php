@extends('layouts.app')

@section('title', 'Зал: ' . $hall->name)

@section('content')
    <div class="page-head">
        <div>
            <h1 class="page-title">Редактирование зала</h1>
        </div>
        <a class="btn btn--ghost" href="{{ route('halls.show', $hall) }}">К сетке зала</a>
    </div>

    @include('partials.errors')

    <div class="card">
        @include('halls._form', ['hall' => $hall])
    </div>
@endsection
