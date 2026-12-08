@extends('layouts.app')

@section('title', $hall->name)

@section('content')
    <div class="page-head">
        <div>
            <h1 class="page-title">{{ $hall->name }}</h1>
            <p class="page-subtitle">
                В зале всего {{ $hall->seats_count }} мест
                @unless ($hall->is_active)
                    · <span class="badge badge--muted">закрыт</span>
                @endunless
            </p>
        </div>
        <div class="page-head__actions">
            @can('create', App\Models\Seat::class)
                <a class="btn btn--primary" href="{{ route('halls.seats.create', $hall) }}">Добавить место</a>
            @endcan
            @can('update', $hall)
                <a class="btn" href="{{ route('halls.edit', $hall) }}">Изменить зал</a>
            @endcan
            @can('delete', $hall)
                <form class="inline" method="POST" action="{{ route('halls.destroy', $hall) }}"
                      onsubmit="return confirm('Удалить зал «{{ $hall->name }}» вместе с местами?');">
                    @csrf
                    @method('DELETE')
                    <button class="btn btn--danger" type="submit">Удалить</button>
                </form>
            @endcan
        </div>
    </div>

    @include('partials.errors')

    <div class="card">
        <div class="card__head">
            <h2 class="section-title">Сетка мест</h2>
        </div>

        @if (empty($grid))
            <p class="empty">
                У зала ещё нет мест.
                @can('update', $hall)
                    <a class="link" href="{{ route('halls.edit', $hall) }}">Задайте размеры зала</a>, чтобы создать сетку.
                @endcan
            </p>
        @else
            @include('halls._seat-grid', ['grid' => $grid])

            <ul class="legend">
                <li class="legend__item"><span class="seat seat--active seat--legend">1</span> доступно</li>
                <li class="legend__item"><span class="seat seat--inactive seat--legend">2</span> отключено</li>
            </ul>
        @endif
    </div>

    <div class="page-foot">
        <a class="link" href="{{ route('halls.index') }}">← Все залы</a>
    </div>
@endsection
