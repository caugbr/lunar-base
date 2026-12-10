@php
    $targetName = $addon->name ?? $plugin->name ?? '';
    $targetType = $addonType ?? 'plugin';
@endphp

<link rel="stylesheet" href="{{ asset('css/copy-text.css') }}">

<div>
    <strong>Não foi possível ativar {{ $targetType === 'tema' ? 'o tema' : 'o plugin' }} "{{ $targetName }}".</strong>
    Os seguintes pacotes Composer são necessários:

    <ul style="margin: 8px 0 10px 18px; padding: 0;">
        @foreach($missing as $dep)
            <li style="margin-bottom: 4px;">
                <code>{{ $dep['name'] }}</code>
                @if($dep['required_version'])
                    <small>({{ $dep['required_version'] }})</small>
                @endif
                @if($dep['status'] === 'version_mismatch' && $dep['installed_version'])
                    <small>— instalado: <code>{{ $dep['installed_version'] }}</code></small>
                @endif
                @if($dep['reason'])
                    — {{ $dep['reason'] }}
                @endif
            </li>
        @endforeach
    </ul>

    <div style="margin-top: 8px;">
        <div style="font-size: 0.85rem; margin-bottom: 6px;">
            Execute o comando abaixo na raiz do projeto e tente ativar novamente:
        </div>
        <x-copy-text :text="$command" />
    </div>
</div>

<script src="{{ asset('js/copy-text.js') }}"></script>
