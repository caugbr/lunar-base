@php
    $user = $user ?? new \App\Models\User();
    $isEdit = $user->exists;

    $roleOptions = collect($roles ?? config('core.rolesPermissions.roles', []))->mapWithKeys(function ($roleData, $roleKey) {
        return [$roleKey => $roleData['name'] ?? ucfirst($roleKey)];
    })->all();
@endphp

<x-form
    :action="$action"
    :method="$isEdit ? 'PUT' : 'POST'"
    id="user_form"
    :warn-changes="$isEdit"
>
    <div class="form-row">
        <x-form.text
            name="name"
            id="name"
            label="Nome"
            :value="$user->name"
            required
        />

        <x-form.text
            type="email"
            name="email"
            id="email"
            label="Email"
            :value="$user->email"
            required
            autocomplete="new-email"
        />
    </div>

    <div class="form-row">
        <x-form.password
            name="password"
            id="password"
            :label="$isEdit ? 'Nova senha' : 'Senha'"
            :required="!$isEdit"
            :help="$isEdit ? 'Deixe em branco para manter a senha atual' : null"
            autocomplete="new-password"
        />

        @php
            $allowMultipleRoles = (bool) setting('general.multiple_roles', false);
            $defaultRole = setting('general.default_role', 'subscriber');
            $isEdit = isset($user) && $user->exists;

            if ($allowMultipleRoles) {
                $roleValue = $isEdit ? ($user->getRoleSlugs() ?: [$defaultRole]) : [$defaultRole];
            } else {
                $roleValue = $isEdit ? ($user->getDefaultRole() ?? $defaultRole) : $defaultRole;
            }
        @endphp

        @if($allowMultipleRoles)
        <x-form.select-tags
            name="roles"
            id="roles"
            label="Perfis"
            :options="$roleOptions"
            :value="$roleValue"
            help="Selecione os perfis deste usuário"
            :allow-empty="false"
            required
        />
        @else
        <x-form.select
            name="roles"
            id="roles"
            label="Perfil"
            :options="$roleOptions"
            :value="$roleValue"
            :placeholder="false"
            help="Selecione o perfil deste usuário"
            required
        />
        @endif
    </div>

    <div class="buttons">
        <x-form.button type="submit" variant="primary" icon="save">
            {{ $isEdit ? 'Atualizar' : 'Salvar' }}
        </x-form.button>
    </div>
</x-form>
