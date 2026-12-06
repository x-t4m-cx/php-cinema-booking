@extends('layouts.app')

@section('title', 'Мои билеты')

@php($badges = [
    'pending' => 'badge--warn',
    'confirmed' => 'badge--ok',
])

@section('content')
    <div class="page-head">
        <div>
            <h1 class="page-title">Мои билеты</h1>
            <p class="page-subtitle">Предстоящие брони и история покупок.</p>
        </div>
        <a class="btn" href="{{ route('schedule.index') }}">К расписанию</a>
    </div>

    @include('partials.errors')

    <div class="stats">
        <div class="stat">
            <span class="stat__value">{{ $active->count() }}</span>
            <span class="stat__label">активных</span>
        </div>
        <div class="stat">
            <span class="stat__value">{{ $paidCount }}</span>
            <span class="stat__label">оплачено</span>
        </div>
        <div class="stat">
            <span class="stat__value">{{ $pendingCount }}</span>
            <span class="stat__label">ждут оплаты</span>
        </div>
    </div>

    @if ($active->isEmpty() && $history->isEmpty())
        <div class="card">
            <p class="empty">У вас пока нет бронирований.</p>
            <p class="schedule-empty__action">
                <a class="btn btn--primary" href="{{ route('schedule.index') }}">Выбрать сеанс</a>
            </p>
        </div>
    @endif

    @if ($active->isNotEmpty())
        <div class="card">
            <div class="card__head">
                <h2 class="section-title">Предстоящие</h2>
                <p class="muted">Неоплаченные места ждут оплату {{ App\Services\BookingService::HOLD_MINUTES }} минут.</p>
            </div>

            <table class="table">
                <thead>
                    <tr>
                        <th>Сеанс</th>
                        <th>Места</th>
                        <th>Доп. услуги</th>
                        <th>Сумма</th>
                        <th>Статус</th>
                        <th>Оформлена</th>
                        <th class="table__actions">Действия</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($active as $booking)
                        <tr>
                            <td>
                                <a class="link link--strong" href="{{ route('bookings.show', $booking) }}">
                                    {{ $booking->movieSession->movie->title }}
                                </a>
                                <span class="muted">
                                    {{ $booking->movieSession->starts_at->format('d.m.Y H:i') }}
                                    · {{ $booking->movieSession->hall->name }}
                                </span>
                            </td>
                            <td>{{ $booking->seats->map(fn ($seat) => $seat->label)->implode(', ') }}</td>
                            <td>
                                @forelse ($booking->services as $service)
                                    <span class="service-line">{{ $service->name }} × {{ $service->pivot->quantity }}</span>
                                @empty
                                    <span class="muted">—</span>
                                @endforelse
                            </td>
                            <td class="nowrap">{{ number_format((float) $booking->total_amount, 0, ',', ' ') }} ₽</td>
                            <td>
                                <span class="badge {{ $badges[$booking->status->value] ?? 'badge--muted' }}">
                                    {{ $booking->status->label() }}
                                </span>

                                @if ($booking->isPending())
                                    @php($secondsLeft = $booking->expires_at ? max(0, (int) now()->diffInSeconds($booking->expires_at, false)) : 0)
                                    <span class="countdown" data-countdown="{{ $secondsLeft }}">
                                        {{ gmdate('i:s', $secondsLeft) }}
                                    </span>
                                @endif
                            </td>
                            <td class="nowrap">{{ $booking->created_at->format('d.m.Y H:i') }}</td>
                            <td class="table__actions">
                                @if ($booking->isPending())
                                    <a class="btn btn--sm btn--primary" href="{{ route('bookings.show', $booking) }}">
                                        Оплатить
                                    </a>
                                @endif

                                <form class="inline" method="POST" action="{{ route('bookings.cancel', $booking) }}"
                                      onsubmit="return confirm('{{ $booking->isConfirmed() ? 'Вернуть билеты и освободить места?' : 'Отменить бронь и освободить места?' }}');">
                                    @csrf
                                    <button class="btn btn--sm btn--danger" type="submit">
                                        {{ $booking->isConfirmed() ? 'Вернуть' : 'Отменить' }}
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    @if ($history->isNotEmpty())
        <div class="card">
            <div class="card__head">
                <h2 class="section-title">Прошедшие и отменённые</h2>
            </div>

            <table class="table">
                <thead>
                    <tr>
                        <th>Сеанс</th>
                        <th>Места</th>
                        <th>Доп. услуги</th>
                        <th>Сумма</th>
                        <th>Статус</th>
                        <th>Оформлена</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($history as $booking)
                        <tr>
                            <td>
                                <a class="link link--strong" href="{{ route('bookings.show', $booking) }}">
                                    {{ $booking->movieSession->movie->title }}
                                </a>
                                <span class="muted">
                                    {{ $booking->movieSession->starts_at->format('d.m.Y H:i') }}
                                    · {{ $booking->movieSession->hall->name }}
                                </span>
                            </td>
                            <td>{{ $booking->seats->map(fn ($seat) => $seat->label)->implode(', ') }}</td>
                            <td>
                                @forelse ($booking->services as $service)
                                    <span class="service-line">{{ $service->name }} × {{ $service->pivot->quantity }}</span>
                                @empty
                                    <span class="muted">—</span>
                                @endforelse
                            </td>
                            <td class="nowrap">{{ number_format((float) $booking->total_amount, 0, ',', ' ') }} ₽</td>
                            <td>
                                <span class="badge {{ $badges[$booking->status->value] ?? 'badge--muted' }}">
                                    {{ $booking->status->label() }}
                                </span>
                            </td>
                            <td class="nowrap">{{ $booking->created_at->format('d.m.Y H:i') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    @if ($active->contains(fn ($booking) => $booking->isPending()))
        @include('partials.countdown')
    @endif
@endsection
