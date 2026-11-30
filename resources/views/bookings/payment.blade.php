@extends('layouts.app')

@section('title', 'Оплата брони №' . $booking->id)

@section('content')
    <div class="page-head">
        <div>
            <h1 class="page-title">Оплата брони</h1>
            <p class="page-subtitle">
                {{ $booking->movieSession->movie->title }} ·
                {{ $booking->movieSession->hall->name }} ·
                {{ $booking->movieSession->starts_at->format('d.m.Y H:i') }}
            </p>
        </div>
        <a class="btn btn--ghost" href="{{ route('profile.index') }}">Мои бронирования</a>
    </div>

    @include('partials.errors')

    <div class="stats">
        <div class="stat">
            <span class="stat__value">{{ $booking->seats->count() }}</span>
            <span class="stat__label">мест</span>
        </div>
        <div class="stat">
            <span class="stat__value">{{ number_format((float) $booking->total_amount, 0, ',', ' ') }} ₽</span>
            <span class="stat__label">к оплате</span>
        </div>
        <div class="stat">
            <span class="stat__value">{{ $booking->status->label() }}</span>
            <span class="stat__label">статус брони</span>
        </div>
    </div>

    <div class="card">
        <div class="card__head">
            <h2 class="section-title">Бронь №{{ $booking->id }}</h2>
        </div>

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
                                <span>{{ number_format((float) $service->pivot->unit_price * (int) $service->pivot->quantity, 0, ',', ' ') }} ₽</span>
                            </li>
                        @endforeach
                    </ul>
                </dd>
            @endif

            <dt>Итого</dt>
            <dd>{{ number_format((float) $booking->total_amount, 0, ',', ' ') }} ₽</dd>

            <dt>Покупатель</dt>
            <dd>{{ $booking->customer_name }} · {{ $booking->customer_email }}</dd>
        </dl>

        @if ($sessionCancelled)
            <div class="alert alert--error">
                <strong>Сеанс отменён кинотеатром.</strong>
                <p class="alert__text">
                    Бронь больше не действует, оплата не требуется, а места освобождены.
                    Если оплата уже прошла, обратитесь в кассу кинотеатра за возвратом.
                </p>
            </div>

            <div class="form__actions">
                <a class="btn btn--primary" href="{{ route('schedule.index') }}">К расписанию</a>
            </div>
        @elseif ($booking->isPending() && ! $booking->isExpired())
            <div class="alert alert--info">
                <strong>Места удерживаются за вами.</strong>
                <p class="alert__text">
                    До окончания брони осталось
                    <b data-countdown="{{ $secondsLeft }}">{{ gmdate('i:s', $secondsLeft) }}</b>.
                    Если оплата не пройдёт, бронь снимется и места снова поступят в продажу.
                </p>
            </div>

            <div class="form__actions">
                <form class="inline" method="POST" action="{{ route('bookings.pay', $booking) }}">
                    @csrf
                    <button class="btn btn--primary" type="submit">Оплатить</button>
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
                <p class="alert__text">
                    Места закреплены за вами и сохранены в профиле.
                    Отменить бронь можно в профиле — места вернутся в продажу.
                </p>
            </div>

            <div class="form__actions">
                <a class="btn" href="{{ route('profile.index') }}">Мои бронирования</a>

                <form class="inline" method="POST" action="{{ route('bookings.cancel', $booking) }}"
                      onsubmit="return confirm('Отменить бронь и освободить места?');">
                    @csrf
                    <button class="btn btn--danger" type="submit">Отменить бронь</button>
                </form>
            </div>
        @elseif ($booking->isExpired())
            <div class="alert alert--error">
                <strong>Время брони истекло.</strong>
                <p class="alert__text">
                    Места освобождены и снова доступны для покупки.
                </p>
            </div>

            <div class="form__actions">
                <a class="btn btn--primary" href="{{ route('bookings.create', $booking->movieSession) }}">
                    Выбрать места заново
                </a>
                <a class="btn" href="{{ route('schedule.index') }}">К расписанию</a>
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
                <a class="btn" href="{{ route('schedule.index') }}">К расписанию</a>
            </div>
        @endif
    </div>

    @if (! $sessionCancelled && $booking->isPending() && ! $booking->isExpired())
        <script>
            (() => {
                const node = document.querySelector('[data-countdown]');
                if (!node) {
                    return;
                }

                const format = (seconds) => `${String(Math.floor(seconds / 60)).padStart(2, '0')}:${String(seconds % 60).padStart(2, '0')}`;
                let left = Number(node.dataset.countdown || 0);
                node.textContent = format(left);

                const timer = setInterval(() => {
                    left = Math.max(0, left - 1);
                    node.textContent = format(left);

                    if (left === 0) {
                        clearInterval(timer);
                        window.location.reload();
                    }
                }, 1000);
            })();
        </script>
    @endif
@endsection
