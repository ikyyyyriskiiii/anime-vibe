{{--
    Dropdown kustom untuk field form (pengganti select native).
    Parameter: $id, $options (value => label), $value, $placeholder.
--}}
@php
    $nilai = (string) old($id, $value ?? '');
    $teks = $nilai !== '' && array_key_exists($nilai, $options) ? $options[$nilai] : $placeholder;
@endphp
<details class="dropdown field-dropdown {{ $errors->has($id) ? 'is-invalid' : '' }}" data-field-dropdown="{{ $id }}">
    <summary class="field-select" aria-labelledby="{{ $id }}-label" @error($id) aria-invalid="true" aria-describedby="{{ $id }}-error" @enderror>
        <span data-select-label>{{ $teks }}</span>
        <svg class="chev" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
    </summary>
    <div class="dropdown-menu" role="listbox" aria-labelledby="{{ $id }}-label">
        <button type="button" class="dropdown-item {{ $nilai === '' ? 'is-selected' : '' }}" role="option" aria-selected="{{ $nilai === '' ? 'true' : 'false' }}" data-select-opsi="">{{ $placeholder }}</button>
        @foreach ($options as $val => $label)
            <button type="button" class="dropdown-item {{ $nilai === (string) $val ? 'is-selected' : '' }}" role="option" aria-selected="{{ $nilai === (string) $val ? 'true' : 'false' }}" data-select-opsi="{{ $val }}">{{ $label }}</button>
        @endforeach
    </div>
</details>
<input type="hidden" id="{{ $id }}" name="{{ $id }}" value="{{ $nilai }}" data-select-input>
