@extends('layouts.app')

@section('title', 'Бронь №' . $booking->id)

@section('content')
    <div class="page-head">
        <div>
            <h1 class="page-title">Бронь №{{ $booking->id }}</h1>
            <p class="page-subtitle">
                {{ $booking->movieSession->movie->title }} ·
                {{ $booking->movieSession->hall->name }} ·
                {{ $booking->movieSession->starts_at->format('d.m.Y H:i') }}
            </p>
        </div>
        <a class="btn btn--ghost" href="{{ route('profile.index') }}">Мои билеты</a>
    </div>

    @include('partials.errors')

    <div class="stats">
        <div class="stat">
            <span class="stat__value">{{ $booking->seats->count() }}</span>
            <span class="stat__label">мест</span>
        </div>
        <div class="stat">
            <span class="stat__value">{{ number_format((float) $booking->total_amount, 0, ',', ' ') }} ₽</span>
            <span class="stat__label">итого</span>
        </div>
        <div class="stat">
            <span class="stat__value">{{ $booking->status->label() }}</span>
            <span class="stat__label">статус</span>
        </div>
    </div>

    <div class="card">
        <h2 class="section-title">Детали брони</h2>

        <dl class="details">
            <dt>Фильм</dt>
            <dd>{{ $booking->movieSession->movie->title }}</dd>

            <dt>Зал</dt>
            <dd>{{ $booking->movieSession->hall->name }}</dd>

            <dt>Сеанс</dt>
            <dd>{{ $booking->movieSession->starts_at->format('d.m.Y H:i') }}</dd>

            <dt>Места</dt>
            <dd>{{ $booking->seats->map(fn ($seat) => $seat->label)->implode(', ') }}</dd>

            <dt>Билеты</dt>
            <dd>{{ number_format((float) $booking->tickets_amount, 0, ',', ' ') }} ₽</dd>

            @if ($booking->services->isNotEmpty())
                <dt>Доп. услуги</dt>
                <dd>
                    <ul class="service-lines">
                        @foreach ($booking->services as $service)
                            <li class="service-line">
                                <span>{{ $service->name }} × {{ $service->pivot->quantity }}</span>
                                <span>
                                    {{ number_format((float) $service->pivot->unit_price * (int) $service->pivot->quantity, 0, ',', ' ') }} ₽
                                </span>
                            </li>
                        @endforeach
                    </ul>
                </dd>
            @endif

            <dt>Итого</dt>
            <dd>{{ number_format((float) $booking->total_amount, 0, ',', ' ') }} ₽</dd>

            <dt>Покупатель</dt>
            <dd>{{ $booking->customer_name }} · {{ $booking->customer_email }}</dd>

            <dt>Оформлена</dt>
            <dd>{{ $booking->created_at->format('d.m.Y H:i') }}</dd>
        </dl>

        @if ($sessionCancelled)
            <div class="alert alert--error">
                <strong>Сеанс отменён кинотеатром.</strong>
                <p class="alert__text">Бронь не действует, места освобождены.</p>
            </div>

            <div class="form__actions">
                <a class="btn btn--primary" href="{{ route('schedule.index') }}">К расписанию</a>
            </div>
        @elseif ($booking->isPending() && ! $booking->isExpired())
            <div class="alert alert--info">
                <strong>Это учебная заглушка оплаты.</strong>
                <p class="alert__text">
                    Настоящие деньги не списываются: кнопка просто помечает бронь оплаченной.
                    Места удерживаются до {{ $booking->expires_at->format('H:i') }},
                    осталось <b data-countdown="{{ $secondsLeft }}">{{ gmdate('i:s', $secondsLeft) }}</b>.
                </p>
            </div>

            <div class="form__actions">
                <form class="inline" method="POST" action="{{ route('bookings.pay', $booking) }}">
                    @csrf
                    <button class="btn btn--primary" type="submit">Оплатить (тест)</button>
                </form>

                <form class="inline" method="POST" action="{{ route('bookings.cancel', $booking) }}"
                      onsubmit="return confirm('Отменить бронь и освободить места?');">
                    @csrf
                    <button class="btn btn--danger" type="submit">Отменить бронь</button>
                </form>
            </div>
        @elseif ($booking->isConfirmed())
            <div class="alert alert--success">
                <strong>Билеты оплачены.</strong>
                <p class="alert__text">Места закреплены за вами и сохранены в личном кабинете.</p>
            </div>

            <div class="form__actions">
                @if ($booking->movieSession->starts_at->isFuture())
                    <form class="inline" method="POST" action="{{ route('bookings.cancel', $booking) }}"
                          onsubmit="return confirm('Вернуть билеты и освободить места?');">
                        @csrf
                        <button class="btn btn--danger" type="submit">Вернуть билеты</button>
                    </form>
                @else
                    <p class="field__hint">Сеанс уже начался, поэтому возврат недоступен.</p>
                @endif
            </div>
        @elseif ($booking->isExpired())
            <div class="alert alert--error">
                <strong>Время брони истекло.</strong>
                <p class="alert__text">Места освобождены и снова доступны для покупки.</p>
            </div>

            <div class="form__actions">
                <a class="btn btn--primary" href="{{ route('bookings.create', $booking->movieSession) }}">
                    Выбрать места заново
                </a>
            </div>
        @else
            <div class="alert alert--error">
                <strong>Бронь отменена.</strong>
                <p class="alert__text">Места освобождены и снова доступны для покупки.</p>
            </div>

            <div class="form__actions">
                <a class="btn btn--primary" href="{{ route('bookings.create', $booking->movieSession) }}">
                    Выбрать места заново
                </a>
            </div>
        @endif
    </div>

    @if (! $sessionCancelled && $booking->isPending() && ! $booking->isExpired())
        @include('partials.countdown')
    @endif
@endsection
