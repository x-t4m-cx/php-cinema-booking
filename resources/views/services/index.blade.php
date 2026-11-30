@extends('layouts.app')

@section('title', 'Дополнительные услуги')

@section('content')
    <div class="page-head">
        <div>
            <h1 class="page-title">Дополнительные услуги</h1>
            <p class="page-subtitle">
                Попкорн, напитки и другие услуги, которые покупатель может добавить к брони.
            </p>
        </div>
        @can('create', App\Models\Service::class)
            <a class="btn btn--primary" href="{{ route('services.create') }}">Добавить услугу</a>
        @endcan
    </div>

    @include('partials.errors')

    <div class="card">
        @if ($services->isEmpty())
            <p class="empty">
                В каталоге пока нет дополнительных услуг.
                @can('create', App\Models\Service::class)
                    <a class="link" href="{{ route('services.create') }}">Добавьте первую услугу</a>.
                @endcan
            </p>
        @else
            <table class="table">
                <thead>
                    <tr>
                        <th>Название</th>
                        <th>Цена</th>
                        <th>В бронированиях</th>
                        <th class="table__actions">Действия</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($services as $service)
                        <tr>
                            <td>
                                <span class="link link--strong">{{ $service->name }}</span>
                                @if ($service->description)
                                    <span class="muted">{{ Str::limit($service->description, 90) }}</span>
                                @endif
                            </td>
                            <td class="nowrap">{{ number_format((float) $service->price, 0, ',', ' ') }} ₽</td>
                            <td><span class="badge">{{ $service->booking_services_count }}</span></td>
                            <td class="table__actions">
                                @can('update', $service)
                                    <a class="btn btn--sm" href="{{ route('services.edit', $service) }}">Изменить</a>
                                @endcan
                                @can('delete', $service)
                                    <form class="inline" method="POST" action="{{ route('services.destroy', $service) }}"
                                          onsubmit="return confirm('Удалить услугу?');">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn--sm btn--danger" type="submit">Удалить</button>
                                    </form>
                                @endcan
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>

    @include('partials.pager', ['paginator' => $services])
@endsection
