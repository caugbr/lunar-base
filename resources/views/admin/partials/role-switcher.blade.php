@php
    $user = auth()->user();
    $userRoles = $user ? $user->getRoleSlugs() : [];
    $isMultiple = setting('general.multiple_roles', false);
@endphp

@if($isMultiple && $user && count($userRoles) > 1)
    @php
        $definedRoles = config('core.rolesPermissions.roles', []);
        $activeRole = $user->activeRole();

        // Ordena da maior prioridade para a menor
        usort($userRoles, function (string $a, string $b) use ($definedRoles) {
            return ((int) ($definedRoles[$b]['priority'] ?? 30)) <=> ((int) ($definedRoles[$a]['priority'] ?? 30));
        });
    @endphp

    <form method="POST"
          action="{{ route('admin.active-role.switch') }}"
          class="role-switcher-form"
          style="display: inline-flex; align-items: center; gap: 6px; margin-right: 0.75rem;">
        @csrf
        <x-lucide-arrow-left-right class="lucid-icon" style="width: 15px; height: 15px; opacity: 0.75;" />
        <select name="role"
                aria-label="Alternar papel ativo"
                title="Alternar papel ativo"
                onchange="this.form.submit()"
                style="padding: 4px 8px; border-radius: 6px; border: 1px solid var(--color-border, #cbd5e1); background: var(--color-bg-card, #ffffff); color: var(--color-text, #1e293b); font-size: 0.85rem; font-weight: 500; cursor: pointer; padding: 0.3rem !important;">
            @foreach($userRoles as $slug)
                <option value="{{ $slug }}" {{ $activeRole === $slug ? 'selected' : '' }}>
                    {{ $definedRoles[$slug]['name'] ?? ucfirst($slug) }}
                </option>
            @endforeach
        </select>
    </form>
@endif
