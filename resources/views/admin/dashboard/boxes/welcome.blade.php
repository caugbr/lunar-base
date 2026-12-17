{{-- plugins/Core/resources/views/dashboard/boxes/welcome.blade.php --}}

<div class="dash-box">
    {{-- Saudação personalizada --}}
    <div class="welcome-greeting">
        @php
            $hour = (int) date('H');
            $greeting = match(true) {
                $hour >= 5 && $hour < 12  => 'Bom dia',
                $hour >= 12 && $hour < 18 => 'Boa tarde',
                default                   => 'Boa noite',
            };
            $userName = auth()->user()?->name ?? 'Visitante';
        @endphp

        <h3 class="welcome-title">
            {{ $greeting }}, {{ $userName }}!
        </h3>

        <p class="welcome-text">
            Bem-vindo ao painel de controle do <strong>{{ config('app.name') }}</strong>.<br>
            Aqui você gerencia todo o conteúdo do seu site de forma simples e eficiente.
        </p>
    </div>

    {{-- Informações do sistema --}}
    <div class="dash-panel dash-panel--row">
        <div class="dash-info-item">
            <x-lucide-code-2 class="lucid-icon" />
            <div>
                <span class="dash-info-label">Sistema</span>
                <span class="dash-info-value">{{ config('app.name') }}</span>
            </div>
        </div>

        <div class="dash-info-item">
            <x-lucide-tag class="lucid-icon" />
            <div>
                <span class="dash-info-label">Versão</span>
                <span class="dash-info-value">{{ config('app.version') }}</span>
            </div>
        </div>

        <div class="dash-info-item">
            <x-lucide-user class="lucid-icon" />
            <div>
                <span class="dash-info-label">Desenvolvido por</span>
                <span class="dash-info-value">{{ config('app.author') }}</span>
            </div>
        </div>
    </div>

    {{-- Links rápidos --}}
    @permission('manage-settings')
    <div class="dash-actions">
        <a href="{{ route('admin.settings.index') }}" class="dash-action-btn">
            <x-lucide-settings class="lucid-icon" />
            <span>Configurações</span>
        </a>

        <a href="{{ route('admin.plugins.index') }}" class="dash-action-btn">
            <x-lucide-puzzle class="lucid-icon" />
            <span>Plugins</span>
        </a>

        <a href="{{ route('admin.themes.index') }}" class="dash-action-btn">
            <x-lucide-palette class="lucid-icon" />
            <span>Temas</span>
        </a>

        <a href="{{ route('admin.pages.index') }}" class="dash-action-btn">
            <x-lucide-file class="lucid-icon" />
            <span>Páginas</span>
        </a>

        <a href="{{ route('admin.posts.index') }}" class="dash-action-btn">
            <x-lucide-files class="lucid-icon" />
            <span>Posts</span>
        </a>

        <a href="{{ route('admin.media.index') }}" class="dash-action-btn">
            <x-lucide-image class="lucid-icon" />
            <span>Mídia</span>
        </a>
    </div>
    @endpermission
</div>

<style>
.welcome-greeting {
    text-align: center;
    padding: 0.75rem 0;
}

.welcome-title {
    font-size: 1.4rem;
    font-weight: 600;
    color: var(--color-text);
    margin: 0 0 0.65rem 0;
}

.welcome-text {
    color: var(--color-text-muted);
    font-size: 0.95rem;
    line-height: 1.6;
    margin: 0;
}
</style>
