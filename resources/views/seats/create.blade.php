@extends('layouts.app')

@section('title', 'Новое место')

@section('content')
    <div class="page-head">
        <div>
            <h1 class="page-title">Новое место</h1>
        </div>
        <a class="btn btn--ghost" href="{{ route('halls.show', $hall) }}">К сетке зала</a>
    </div>

    @include('partials.errors')

    <div class="card">
        @include('seats._form', ['seat' => $seat, 'hall' => $hall])
    </div>
@endsection
