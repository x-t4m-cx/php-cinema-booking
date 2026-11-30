@extends('layouts.app')

@section('title', 'Бронирование: ' . $session->movie->title)

@php($stateLabels = [
    'reserved' => 'забронировано',
    'paid' => 'оплачено',
    'mine' => 'ваша бронь',
    'inactive' => 'недоступно',
])

@section('content')
    <div class="page-head">
        <div>
            <h1 class="page-title">Выбор мест</h1>
            <p class="page-subtitle">
                {{ $session->movie->title }} · {{ $session->hall->name }} ·
                {{ $session->starts_at->format('d.m.Y H:i') }}
            </p>
        </div>
        <a class="btn btn--ghost"
           href="{{ route('schedule.index', ['date' => $session->starts_at->toDateString()]) }}">
            К расписанию
        </a>
    </div>

    <div class="stats">
        <div class="stat">
            <span class="stat__value">{{ $session->starts_at->format('H:i') }}</span>
            <span class="stat__label">начало</span>
        </div>
        <div class="stat">
            <span class="stat__value">{{ $session->ends_at->format('H:i') }}</span>
            <span class="stat__label">окончание</span>
        </div>
        <div class="stat">
            <span class="stat__value">{{ number_format((float) $session->price, 0, ',', ' ') }} ₽</span>
            <span class="stat__label">цена за место</span>
        </div>
    </div>

    @include('partials.errors')

    @if ($activeHold !== null)
        <div class="alert alert--info">
            <strong>У вас уже есть неоплаченная бронь на этот сеанс.</strong>
            <p class="alert__text">
                Места удерживаются до {{ $activeHold->expires_at->format('H:i') }}.
                <a class="link" href="{{ route('bookings.payment', $activeHold) }}">Перейти к оплате</a>
                или освободите их в <a class="link" href="{{ route('profile.index') }}">профиле</a>.
            </p>
        </div>
    @endif

    <div class="card">
        <div class="card__head">
            <h2 class="section-title">Свободные места</h2>
            <p class="muted">Места удерживаются {{ $holdMinutes }} минут после бронирования.</p>
        </div>

        @if (empty($grid))
            <p class="empty">
                В зале этого сеанса пока нет мест.
                <a class="link" href="{{ route('schedule.index') }}">Выберите другой сеанс</a>.
            </p>
        @else
            <form class="booking" method="POST" action="{{ route('bookings.store', $session) }}"
                  data-price="{{ (float) $session->price }}">
                @csrf

                <div class="hall">
                    <div class="hall__screen">Экран</div>

                    <div class="hall__grid">
                        @foreach ($grid as $row => $cells)
                            <div class="hall__row">
                                <span class="hall__row-label">{{ $row }}</span>

                                <div class="hall__row-seats">
                                    @foreach ($cells as $cell)
                                        @php($seat = $cell['seat'])
                                        @if ($cell['state'] === 'free')
                                            <label class="seat seat--active seat--pick" title="{{ $seat->label }}">
                                                <input type="checkbox" name="seats[]" value="{{ $seat->id }}">
                                                <span>{{ $seat->seat_number }}</span>
                                            </label>
                                        @else
                                            <span class="seat seat--{{ $cell['state'] }}"
                                                  title="{{ $seat->label }} · {{ $stateLabels[$cell['state']] }}">
                                                {{ $seat->seat_number }}
                                            </span>
                                        @endif
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                <ul class="legend">
                    <li class="legend__item">
                        <span class="seat seat--active seat--legend">1</span> свободно
                    </li>
                    <li class="legend__item">
                        <span class="seat seat--reserved seat--legend">2</span> забронировано
                    </li>
                    <li class="legend__item">
                        <span class="seat seat--paid seat--legend">3</span> оплачено
                    </li>
                    <li class="legend__item">
                        <span class="seat seat--mine seat--legend">4</span> ваша бронь
                    </li>
                    <li class="legend__item">
                        <span class="seat seat--inactive seat--legend">5</span> недоступно
                    </li>
                </ul>

                @if ($services->isNotEmpty())
                    <div class="services">
                        <div class="services__head">
                            <h2 class="section-title">Дополнительные услуги</h2>
                            <p class="muted">Попкорн, напитки и другое — стоимость добавится к билетам.</p>
                        </div>

                        <div class="services__list">
                            @foreach ($services as $service)
                                @php($quantityOld = (int) old('service_quantities.' . $service->id, 1))
                                <div class="service-row">
                                    <label class="service-row__select">
                                        <input type="checkbox" name="services[]" value="{{ $service->id }}"
                                               @checked(in_array($service->id, array_map('intval', (array) old('services', [])), true))>
                                        <span class="service-row__main">
                                            <span class="service-row__name">{{ $service->name }}</span>
                                            @if ($service->description)
                                                <span class="service-row__description">{{ $service->description }}</span>
                                            @endif
                                        </span>
                                    </label>

                                    <span class="service-row__price">
                                        {{ number_format((float) $service->price, 0, ',', ' ') }} ₽
                                    </span>

                                    <label class="service-row__quantity">
                                        <span class="service-row__quantity-label">Кол-во</span>
                                        <select class="field__input field__input--compact"
                                                name="service_quantities[{{ $service->id }}]"
                                                data-service-price="{{ (float) $service->price }}">
                                            @for ($quantity = 1; $quantity <= 10; $quantity++)
                                                <option value="{{ $quantity }}" @selected($quantityOld === $quantity)>
                                                    {{ $quantity }}
                                                </option>
                                            @endfor
                                        </select>
                                    </label>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                <div class="booking__summary">
                    <p class="booking__picked">
                        Выбрано мест: <b data-selected-count>0</b>
                        · Услуги: <b data-services-total>0 ₽</b>
                        · Итого: <b data-total>0 ₽</b>
                    </p>

                    <div class="form__actions">
                        <button class="btn btn--primary" type="submit">Перейти к оплате</button>
                    </div>
                </div>
            </form>

            <p class="field__hint">
                После бронирования места ждут оплату {{ $holdMinutes }} минут.
                Если оплата не пройдёт, они автоматически вернутся в продажу.
            </p>
        @endif
    </div>

    <script>
        (() => {
            const form = document.querySelector('.booking');
            if (!form) {
                return;
            }

            const price = Number(form.dataset.price || 0);
            const counter = form.querySelector('[data-selected-count]');
            const servicesCounter = form.querySelector('[data-services-total]');
            const total = form.querySelector('[data-total]');
            const checkboxes = Array.from(form.querySelectorAll('input[name="seats[]"]'));
            const serviceRows = Array.from(form.querySelectorAll('.service-row'));

            const servicesTotal = () => serviceRows.reduce((sum, row) => {
                const checkbox = row.querySelector('input[name="services[]"]');
                const select = row.querySelector('select[data-service-price]');

                if (!checkbox || !select || !checkbox.checked) {
                    return sum;
                }

                return sum + Number(select.dataset.servicePrice || 0) * Number(select.value || 0);
            }, 0);

            const render = () => {
                const selected = checkboxes.filter((input) => input.checked);
                const services = servicesTotal();

                checkboxes.forEach((input) => {
                    input.closest('.seat')?.classList.toggle('is-selected', input.checked);
                });

                serviceRows.forEach((row) => {
                    row.classList.toggle('is-selected', row.querySelector('input[name="services[]"]')?.checked);
                });

                counter.textContent = String(selected.length);
                servicesCounter.textContent = `${services.toLocaleString('ru-RU')} ₽`;
                total.textContent = `${(price * selected.length + services).toLocaleString('ru-RU')} ₽`;
            };

            checkboxes.forEach((input) => input.addEventListener('change', render));
            form.querySelectorAll('.service-row input[name="services[]"], .service-row select[data-service-price]')
                .forEach((input) => input.addEventListener('change', render));
            render();
        })();
    </script>
@endsection
