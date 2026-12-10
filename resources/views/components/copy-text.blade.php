@props([
    'text' => '',
    'display' => 'block'
])

@php
    $content = $text ?: $slot;
    $displayAttr = $display === 'block' ? '' : ' style="display: ' . $display . ';"';
@endphp

<div class="copy-text-box"{!! $displayAttr !!}>
    <span class="copy-text-content">{{ $content }}</span>
    <button type="button"
            class="copy-text-btn"
            data-copy="{{ $content }}"
            aria-label="Copiar texto">
        <span class="icon-copy">
            <x-lucide-copy class="lucid-icon" />
        </span>
        <span class="icon-check">
            <x-lucide-check class="lucid-icon" />
        </span>
        <span class="copy-tooltip">Copiar</span>
    </button>
</div>

@once
@push('styles')
    <link rel="stylesheet" href="{{ asset('css/copy-text.css') }}">
@endpush
@push('scripts')
    <script src="{{ asset('js/copy-text.js') }}"></script>
@endpush
@endonce
