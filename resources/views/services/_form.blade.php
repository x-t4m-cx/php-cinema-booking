@php($editing = $service->exists)

<form class="form" method="POST" action="{{ $editing ? route('services.update', $service) : route('services.store') }}">
    @csrf
    @if ($editing)
        @method('PUT')
    @endif

    <div class="field">
        <label class="field__label" for="name">Название</label>
        <input class="field__input" id="name" name="name" type="text" maxlength="255" required
               value="{{ old('name', $service->name) }}" placeholder="Например, попкорн">
        @error('name')<p class="field__error">{{ $message }}</p>@enderror
    </div>

    <div class="field">
        <label class="field__label" for="description">Описание</label>
        <textarea class="field__input" id="description" name="description" rows="4" maxlength="2000"
                  placeholder="Необязательно: размер порции, вкус, состав">{{ old('description', $service->description) }}</textarea>
        @error('description')<p class="field__error">{{ $message }}</p>@enderror
    </div>

    <div class="field">
        <label class="field__label" for="price">Цена, ₽</label>
        <input class="field__input" id="price" name="price" type="number" min="0" max="100000" step="0.01" required
               value="{{ old('price', $service->price) }}">
        @error('price')<p class="field__error">{{ $message }}</p>@enderror
    </div>

    <div class="form__actions">
        <button class="btn btn--primary" type="submit">{{ $editing ? 'Сохранить' : 'Добавить услугу' }}</button>
        <a class="btn btn--ghost" href="{{ route('services.index') }}">Отмена</a>
    </div>
</form>
