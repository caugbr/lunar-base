<div class="system-references">

    <div class="references-info">
        Referências do sistema para usuários e desenvolvedores
    </div>

    @permission('manage-settings')
    <div class="references-actions">
        <a href="{{ route('admin.hooks') }}" class="references-action-btn">
            <x-lucide-fishing-hook class="lucid-icon" />
            <span>Template Hooks</span>
        </a>

        <a href="{{ route('admin.php-hooks') }}" class="references-action-btn">
            <x-lucide-code class="lucid-icon" />
            <span>PHP Hooks</span>
        </a>

        <a href="{{ route('admin.shortcodes') }}" class="references-action-btn">
            <x-lucide-brackets class="lucid-icon" />
            <span>Shortcodes</span>
        </a>

        <a href="{{ route('admin.roles-permissions') }}" class="references-action-btn">
            <x-lucide-user-key class="lucid-icon" />
            <span>Permissões</span>
        </a>

        <a href="{{ route('admin.logs') }}" class="references-action-btn">
            <x-lucide-list-checks class="lucid-icon" />
            <span>Auditoria</span>
        </a>

        <a href="/tutorials/" target="_blank" class="references-action-btn">
            <x-lucide-external-link class="lucid-icon" />
            <span>Tutoriais</span>
        </a>
    </div>
    @endpermission
</div>

<style>
.references-info {
    display: flex;
    justify-content: space-around;
    flex-wrap: wrap;
    gap: 1.5rem;
    padding: 1rem;
    background: var(--color-bg-dark);
    border-radius: 8px;
    border: 1px solid var(--color-border);
    margin-bottom: 1.5rem;
}

.references-actions {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
    gap: 0.75rem;
}

.references-action-btn {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.5rem;
    padding: 0.75rem 1rem;
    background: var(--color-bg-card);
    border: 1px solid var(--color-border);
    border-radius: 8px;
    color: var(--color-text);
    text-decoration: none;
    font-size: 0.9rem;
    font-weight: 500;
    transition: all 0.2s ease;
}

.references-action-btn:hover {
    background: var(--color-bg-card-hover, var(--color-bg-dark));
    border-color: var(--color-primary);
    transform: translateY(-2px);
}

.references-action-btn .lucid-icon {
    width: 18px;
    height: 18px;
    color: var(--color-primary);
}
</style>
