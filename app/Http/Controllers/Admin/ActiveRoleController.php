<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

class ActiveRoleController extends Controller
{
    public function switch(Request $request)
    {
        $request->validate([
            'role' => 'required|string',
        ]);

        $user = auth()->user();
        $targetRole = $request->input('role');

        // Valida sempre contra os papéis REAIS no banco (nunca contra a sessão)
        if (!$user || !$user->hasAssignedRole($targetRole)) {
            return back()->with('error', 'Você não possui permissão para atuar com este papel.');
        }

        session(['active_role' => $targetRole]);

        $defaultUrl = Route::has('admin.dashboard.index')
            ? route('admin.dashboard.index')
            : (Route::has('admin.dashboard') ? route('admin.dashboard') : url('/admin'));

        $redirectTo = applyFilters('active_role_redirect', $defaultUrl, $targetRole, $user);

        $roleName = config("core.rolesPermissions.roles.{$targetRole}.name", ucfirst($targetRole));

        return redirect($redirectTo)->with('success', "Perfil ativo alterado para: {$roleName}.");
    }
}
