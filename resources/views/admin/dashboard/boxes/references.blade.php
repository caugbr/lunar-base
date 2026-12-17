<div class="dash-box">
    <div class="dash-panel dash-panel--row">
        Referências do sistema para usuários e desenvolvedores
    </div>

    {{-- @permission('manage-settings') --}}
    <div class="dash-actions">
        <a href="{{ route('admin.hooks') }}" class="dash-action-btn">
            <x-lucide-fishing-hook class="lucid-icon" />
            <span>Template Hooks</span>
        </a>

        <a href="{{ route('admin.php-hooks') }}" class="dash-action-btn">
            <x-lucide-code class="lucid-icon" />
            <span>PHP Hooks</span>
        </a>

        <a href="{{ route('admin.shortcodes') }}" class="dash-action-btn">
            <x-lucide-brackets class="lucid-icon" />
            <span>Shortcodes</span>
        </a>

        <a href="{{ route('admin.roles-permissions') }}" class="dash-action-btn">
            <x-lucide-user-key class="lucid-icon" />
            <span>Permissões</span>
        </a>

        <a href="{{ route('admin.logs') }}" class="dash-action-btn">
            <x-lucide-list-checks class="lucid-icon" />
            <span>Auditoria</span>
        </a>

        <a href="/tutorials/" target="_blank" rel="noopener noreferrer" class="dash-action-btn">
            <x-lucide-external-link class="lucid-icon" />
            <span>Tutoriais</span>
        </a>
    </div>
    {{-- @endpermission --}}
</div>
