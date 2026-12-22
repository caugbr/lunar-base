@props(['inline' => false, 'version' => '1.0.0'])

@once('context-menu-assets')
    @if($inline)
        <link rel="stylesheet" href="{{ asset('css/context-menu.css') }}?v={{ $version }}">
        <script src="{{ asset('js/context-menu.js') }}?v={{ $version }}"></script>
    @else
        @push('styles')
            <link rel="stylesheet" href="{{ asset('css/context-menu.css') }}?v={{ $version }}">
        @endpush

        @push('scripts')
            <script src="{{ asset('js/context-menu.js') }}?v={{ $version }}"></script>
        @endpush
    @endif
@endonce
