@if(!empty($composerDetails) || !empty($pluginDeps) || !empty($phpVersion))
<div class="plugin-dependencies-help" style="margin-top: 1.5rem;">
    <h4 style="margin-bottom: 0.5rem; display: flex; align-items: center; gap: 8px;">
        <x-lucide-package-check class="lucid-icon" /> Dependências e Requisitos do Plugin
    </h4>
    <p style="font-size: 0.875rem; color: var(--color-text-muted, #64748b); margin-bottom: 0.75rem;">
        Este plugin necessita dos seguintes pacotes/requisitos para operar com todos os recursos:
    </p>

    <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 6px; padding: 12px 16px; margin-bottom: 12px;">
        <ul style="list-style: none; padding: 0; margin: 0; font-size: 0.875rem;">
            @if($phpVersion)
                <li style="display: flex; align-items: center; justify-content: space-between; padding: 4px 0;">
                    <span><strong>PHP:</strong> <code>{{ $phpVersion }}</code></span>
                    @php $phpOk = version_compare(PHP_VERSION, preg_replace('/[^0-9.]/', '', $phpVersion), '>='); @endphp
                    <span style="font-size: 0.75rem; font-weight: 600; padding: 2px 8px; border-radius: 4px; background: {{ $phpOk ? '#dcfce7; color: #166534;' : '#fee2e2; color: #991b1b;' }}">
                        {{ $phpOk ? '✓ Compatível (' . PHP_VERSION . ')' : '✗ Incompatível' }}
                    </span>
                </li>
            @endif

            @foreach($pluginDeps as $pluginName => $config)
                @php
                    $reason = is_array($config) ? ($config['reason'] ?? null) : null;
                    $folder = \Illuminate\Support\Str::studly($pluginName);
                    $pluginActive = \App\Models\Plugin::where('folder_name', $folder)->where('is_active', true)->exists();
                @endphp
                <li style="display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 6px 0; border-top: 1px solid #f1f5f9;">
                    <div>
                        <span><strong>Plugin {{ $pluginName }}</strong></span>
                        @if($reason)
                            <div style="font-size: 0.78rem; color: #64748b; margin-top: 2px;">{{ $reason }}</div>
                        @endif
                    </div>
                    <span style="font-size: 0.75rem; font-weight: 600; padding: 2px 8px; border-radius: 4px; white-space: nowrap; background: {{ $pluginActive ? '#dcfce7; color: #166534;' : '#fef3c7; color: #92400e;' }}">
                        {{ $pluginActive ? '✓ Ativo' : '⚡ Requer ativação/instalação' }}
                    </span>
                </li>
            @endforeach

            @foreach($composerDetails as $package => $details)
                <li style="display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 6px 0; border-top: 1px solid #f1f5f9;">
                    <div>
                        <span>
                            <strong>{{ $package }}</strong>@if($details['version']): <code>{{ $details['version'] }}</code>@endif
                        </span>
                        @if($details['reason'])
                            <div style="font-size: 0.78rem; color: #64748b; margin-top: 2px;">{{ $details['reason'] }}</div>
                        @endif
                    </div>
                    <span style="font-size: 0.75rem; font-weight: 600; padding: 2px 8px; border-radius: 4px; white-space: nowrap; background: {{ $details['installed'] ? '#dcfce7; color: #166534;' : '#fef3c7; color: #92400e;' }}">
                        {{ $details['installed'] ? '✓ Instalado' : '⚡ Instalação necessária' }}
                    </span>
                </li>
            @endforeach
        </ul>
    </div>

    @if(!empty($composerDeps))
        @php
            $packagesString = implode(' ', array_map(
                fn($pkg, $ver) => $ver !== '' ? "\"{$pkg}:{$ver}\"" : "\"{$pkg}\"",
                array_keys($composerDeps),
                array_values($composerDeps)
            ));
        @endphp
        <p style="font-size: 0.8rem; color: var(--color-text-muted, #64748b); margin-bottom: 0.4rem;">
            Para instalar via terminal no diretório raiz do projeto:
        </p>
        <x-copy-text :text="'composer require ' . $packagesString" />
    @endif
</div>
@endif
