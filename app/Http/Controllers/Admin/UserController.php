<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $users = User::query()
            // Filtro por Nome (busca parcial)
            ->when($request->filled('name'), function ($query) use ($request) {
                $query->where('name', 'like', '%' . $request->name . '%');
            })
            // Filtro por Email (busca parcial)
            ->when($request->filled('email'), function ($query) use ($request) {
                $query->where('email', 'like', '%' . $request->email . '%');
            })
            // Filtro por Perfil/Role (busca no array JSON de roles)
            ->when($request->filled('role'), function ($query) use ($request) {
                $query->withRole($request->role);
            })
            ->latest() // Equivalente a ->orderBy('created_at', 'desc')
            ->paginate(setting('reading.pagination_max_items', 15))
            ->withQueryString(); // Mantém os filtros ativos ao navegar entre as páginas

        $roles = config('core.rolesPermissions.roles', []);

        return view('admin.users.index', compact('users', 'roles'));
    }

    public function create()
    {
        $roles = config('core.rolesPermissions.roles');
        return view('admin.users.create')->with('roles', $roles);
    }

    public function store(Request $request)
    {
        $allowMultiple = (bool) setting('auth.allow_multiple_roles', false);
        $roles = config('core.rolesPermissions.roles', []);
        $validRoleKeys = array_keys($roles);

        $roleRules = $allowMultiple
            ? [
                'roles'   => 'required|array|min:1',
                'roles.*' => ['required', 'string', Rule::in($validRoleKeys)],
            ]
            : [
                'roles'   => ['required', 'string', Rule::in($validRoleKeys)],
            ];

        $validated = $request->validate(array_merge([
            'name'     => 'required|string|max:255',
            'email'    => 'required|email|unique:users',
            'password' => 'required|string|min:8',
        ], $roleRules), [
            'roles.required' => 'Selecione pelo menos um papel para o usuário.',
            'roles.min'      => 'Selecione pelo menos um papel para o usuário.',
        ]);

        if (!is_array($validated['roles'])) {
            $validated['roles'] = [$validated['roles']];
        }

        $user = User::create([
            'name'     => $validated['name'],
            'email'    => $validated['email'],
            'password' => $validated['password'], // A Model já faz o Hash pelo 'password' => 'hashed' no casts()
            'roles'    => array_values(array_unique($validated['roles'])),
        ]);

        logAdmin("Usuário criado: {$validated['name']}", "users");

        $successMsg = 'Usuário criado com sucesso!';

        if (setting('auth.verify_email', false)) {
            $successMsg = 'Usuário criado com sucesso! Um e-mail de verificação foi enviado.';
            // Dispara o e-mail de verificação oficial do Laravel
            $user->sendEmailVerificationNotification();
        } else {
            // Se a verificação está DESATIVADA no sistema, já marca como verificado imediatamente no banco
            $user->markEmailAsVerified();
        }

        return redirect()->route('admin.users.index')
            ->with('success', $successMsg);
    }

    public function edit($id)
    {
        $user = User::findOrFail($id);
        $roles = config('core.rolesPermissions.roles', []);

        return view('admin.users.edit', compact('user', 'roles'));
    }

    public function update(Request $request, $id)
    {
        $user = User::findOrFail($id);
        $allowMultiple = (bool) setting('general.multiple_roles', false);
        $validRoleKeys = array_keys(config('core.rolesPermissions.roles', []));

        $roleRules = $allowMultiple
            ? [
                'roles'   => 'required|array|min:1',
                'roles.*' => ['required', 'string', Rule::in($validRoleKeys)],
            ]
            : [
                'roles'   => ['required', 'string', Rule::in($validRoleKeys)],
            ];

        $validated = $request->validate(array_merge([
            'name'     => 'required|string|max:255',
            'email'    => 'required|email|unique:users,email,' . $id, // no store(): 'required|email|unique:users'
            'password' => 'nullable|string|min:8',                      // no store(): 'required|string|min:8'
        ], $roleRules), [
            'roles.required' => 'Selecione pelo menos um papel para o usuário.',
            'roles.min'      => 'Selecione pelo menos um papel para o usuário.',
        ]);

        if (!is_array($validated['roles'])) {
            $validated['roles'] = [$validated['roles']];
        }

        $newRoles = array_values(array_unique($validated['roles']));

        // Proteção para o usuário logado não remover o próprio acesso de Administrador
        if ($user->id === auth()->id() && $user->hasAssignedRole('admin') && !in_array('admin', $newRoles, true)) {
            return redirect()->back()
                ->withInput()
                ->withErrors(['roles' => 'Você não pode remover o seu próprio papel de Administrador.']);
        }

        $user->name = $validated['name'];
        $user->email = $validated['email'];
        $user->roles = $newRoles;

        if (!empty($validated['password'])) {
            $user->password = Hash::make($validated['password']);
        }

        $user->save();

        logAdmin("Usuário atualizado: {$validated['name']}", "users");

        return redirect()->route('admin.users.index')
            ->with('success', 'Usuário atualizado com sucesso!');
    }

    public function destroy($id)
    {
        $user = User::findOrFail($id);

        if ($user->id === auth()->id()) {
            return redirect()->route('admin.users.index')
                ->with('error', 'Você não pode excluir seu próprio usuário.');
        }

        $name = $user->name;

        $user->delete();

        logAdmin("Usuário removido: {$name}", "users");

        return redirect()->route('admin.users.index')
            ->with('success', 'Usuário removido com sucesso!');
    }
}
