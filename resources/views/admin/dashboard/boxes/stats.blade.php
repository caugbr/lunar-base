{{-- admin/dashboard/boxes/stats.blade.php --}}

<div class="dash-box">
    {{-- Cards Principais --}}
    <div class="dash-stats-grid">
        {{-- Páginas Publicadas --}}
        <div class="dash-stat-card">
            <div class="dash-stat-icon">
                <x-lucide-file class="lucid-icon" />
            </div>
            <div class="dash-stat-content">
                <span class="dash-stat-value">{{ $pages }}</span>
                <span class="dash-stat-label">{{ __('Páginas') }}</span>
            </div>
        </div>

        {{-- Posts Publicados --}}
        <div class="dash-stat-card">
            <div class="dash-stat-icon">
                <x-lucide-files class="lucid-icon" />
            </div>
            <div class="dash-stat-content">
                <span class="dash-stat-value">{{ $posts }}</span>
                <span class="dash-stat-label">{{ __('Posts') }}</span>
            </div>
        </div>

        {{-- Plugins Ativos --}}
        <div class="dash-stat-card">
            <div class="dash-stat-icon">
                <x-lucide-puzzle class="lucid-icon" />
            </div>
            <div class="dash-stat-content">
                <span class="dash-stat-value">{{ $activePlugins }}</span>
                <span class="dash-stat-label">{{ __('Plugins Ativos') }}</span>
            </div>
        </div>
    </div>

    {{-- Tema Ativo --}}
    <div class="dash-stat-card">
        <div class="dash-stat-icon">
            <x-lucide-palette class="lucid-icon" />
        </div>
        <div class="dash-stat-content">
            <span class="dash-stat-label">{{ __('Tema Ativo') }}</span>
            <span class="dash-stat-value dash-stat-value--text">{{ $activeTheme ?? __('Nenhum') }}</span>
        </div>
    </div>

    {{-- Distribuição de Usuários --}}
    <div class="dash-section">
        <h4 class="dash-section-title">
            <x-lucide-users class="lucid-icon" />
            {{ __('Usuários por Perfil') }}
        </h4>

        <div class="dash-list">
            @foreach($users as $role => $data)
            <div class="dash-list-item">
                <span class="dash-list-title">{{ $data['name'] }}</span>
                <div class="dash-list-meta">
                    <span class="dash-list-number">{{ $data['count'] }}</span>
                    <span class="dash-list-unit">{{ Str::plural('usuário', $data['count']) }}</span>
                </div>
            </div>
            @endforeach
        </div>
    </div>
</div>
