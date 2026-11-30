@extends('layouts.app')

@section('title', 'Мои бронирования')

@php($statusBadges = [
    'pending' => 'badge--warn',
    'confirmed' => 'badge--ok',
])

@section('content')
    <div class="page-head">
        <div>
            <h1 class="page-title">Мои бронирования</h1>
            <p class="page-subtitle">
                Забронированные и оплаченные места. Отменённая бронь сразу возвращает места в продажу.
            </p>
        </div>
        <a class="btn" href="{{ route('schedule.index') }}">К расписанию</a>
    </div>

    @include('partials.errors')

    <div class="stats">
        <div class="stat">
            <span class="stat__value">{{ $active->count() }}</span>
            <span class="stat__label">активных броней</span>
        </div>
        <div class="stat">
            <span class="stat__value">{{ $paidCount }}</span>
            <span class="stat__label">оплачено</span>
        </div>
        <div class="stat">
            <span class="stat__value">{{ $reservedCount }}</span>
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
                <h2 class="section-title">Активные брони</h2>
                <p class="muted">Неоплаченные места ждут оплату 15 минут.</p>
            </div>

            <table class="table">
                <thead>
                    <tr>
                        <th>Сеанс</th>
                        <th>Места</th>
                        <th>Доп. услуги</th>
                        <th>Сумма</th>
                        <th>Статус</th>
                        <th class="table__actions">Действия</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($active as $booking)
                        <tr>
                            <td>
                                <a class="link link--strong"
                                   href="{{ route('bookings.payment', $booking) }}">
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
                                    <span class="service-line">
                                        {{ $service->name }} × {{ $service->pivot->quantity }}
                                    </span>
                                @empty
                                    <span class="muted">—</span>
                                @endforelse
                            </td>
                            <td class="nowrap">{{ number_format((float) $booking->total_amount, 0, ',', ' ') }} ₽</td>
                            <td>
                                <span class="badge {{ $statusBadges[$booking->status->value] ?? 'badge--muted' }}">
                                    {{ $booking->status->label() }}
                                </span>

                                @if ($booking->isPending())
                                    <span class="countdown" data-countdown="{{ $secondsLeft[$booking->id] ?? 0 }}">
                                        {{ gmdate('i:s', $secondsLeft[$booking->id] ?? 0) }}
                                    </span>
                                @endif
                            </td>
                            <td class="table__actions">
                                @if ($booking->isPending())
                                    <a class="btn btn--sm btn--primary"
                                       href="{{ route('bookings.payment', $booking) }}">Оплатить</a>
                                @endif

                                <form class="inline" method="POST" action="{{ route('bookings.cancel', $booking) }}"
                                      onsubmit="return confirm('Отменить бронь и освободить места?');">
                                    @csrf
                                    <button class="btn btn--sm btn--danger" type="submit">Отменить</button>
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
                <h2 class="section-title">История бронирований</h2>
            </div>

            <table class="table">
                <thead>
                    <tr>
                        <th>Сеанс</th>
                        <th>Места</th>
                        <th>Доп. услуги</th>
                        <th>Сумма</th>
                        <th>Статус</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($history as $booking)
                        <tr>
                            <td>
                                {{ $booking->movieSession->movie->title }}
                                <span class="muted">
                                    {{ $booking->movieSession->starts_at->format('d.m.Y H:i') }}
                                    · {{ $booking->movieSession->hall->name }}
                                </span>
                            </td>
                            <td>{{ $booking->seats->map(fn ($seat) => $seat->label)->implode(', ') }}</td>
                            <td>
                                @forelse ($booking->services as $service)
                                    <span class="service-line">
                                        {{ $service->name }} × {{ $service->pivot->quantity }}
                                    </span>
                                @empty
                                    <span class="muted">—</span>
                                @endforelse
                            </td>
                            <td class="nowrap">{{ number_format((float) $booking->total_amount, 0, ',', ' ') }} ₽</td>
                            <td>
                                <span class="badge {{ $statusBadges[$booking->status->value] ?? 'badge--muted' }}">
                                    {{ $booking->status->label() }}
                                </span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    @if ($active->isNotEmpty())
        <script>
            (() => {
                const nodes = Array.from(document.querySelectorAll('[data-countdown]'));
                if (nodes.length === 0) {
                    return;
                }

                const format = (seconds) => `${String(Math.floor(seconds / 60)).padStart(2, '0')}:${String(seconds % 60).padStart(2, '0')}`;
                const left = new Map(nodes.map((node) => [node, Number(node.dataset.countdown || 0)]));
                left.forEach((seconds, node) => {
                    node.textContent = format(seconds);
                });

                const timer = setInterval(() => {
                    let expired = false;

                    left.forEach((seconds, node) => {
                        const next = Math.max(0, seconds - 1);
                        left.set(node, next);
                        node.textContent = format(next);

                        if (next === 0) {
                            expired = true;
                        }
                    });

                    if (expired) {
                        clearInterval(timer);
                        window.location.reload();
                    }
                }, 1000);
            })();
        </script>
    @endif
@endsection
