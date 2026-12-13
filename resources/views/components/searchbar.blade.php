@props([
    'id' => 'search',
    'placeholder' => 'Search...',
    'value' => '',
])

<div class="searchbar-wrapper">
    <input
        type="search"
        id="{{ $id }}"
        name="{{ $id }}"
        value="{{ $value }}"
        placeholder="{{ $placeholder }}"
        autocomplete="off"
        {{ $attributes->merge(['class' => 'form-control searchbar-input']) }} />
</div>
