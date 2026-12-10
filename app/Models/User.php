<?php

namespace App\Models;

use App\Traits\HasTwoFactor;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable, HasTwoFactor;

    protected $fillable = [
        'name', 'email', 'password', 'role', 'roles',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected static function booted(): void
    {
        // Mantém 'roles' e 'role' sincronizados durante a transição
        static::saving(function (User $user) {
            if ($user->isDirty('roles')) {
                $roles = array_values(array_unique(array_filter((array) $user->roles)));
                $user->roles = $roles;
                $user->role = $roles[0] ?? null;
            } elseif ($user->isDirty('role') && !empty($user->role)) {
                $user->roles = [$user->role];
            } elseif (empty($user->roles) && !empty($user->role)) {
                $user->roles = [$user->role];
            }
        });
    }

    public function getRoleSlugs(): array
    {
        if (!empty($this->roles) && is_array($this->roles)) {
            return $this->roles;
        }

        return !empty($this->role) ? [$this->role] : [];
    }

    public function hasRole(string|array $roles): bool
    {
        if (is_string($roles)) {
            $roles = array_map('trim', explode(',', $roles));
        }

        $userRoles = $this->getRoleSlugs();

        foreach ($roles as $role) {
            if (in_array($role, $userRoles, true)) {
                return true;
            }
        }

        return false;
    }

    public function hasAllRoles(array $roles): bool
    {
        $userRoles = $this->getRoleSlugs();

        foreach ($roles as $role) {
            if (!in_array($role, $userRoles, true)) {
                return false;
            }
        }

        return true;
    }

    public function addRole(string $role, bool $save = true): self
    {
        $roles = $this->getRoleSlugs();

        if (!in_array($role, $roles, true)) {
            $roles[] = $role;
            $this->roles = $roles;

            if ($save) {
                $this->save();
            }
        }

        return $this;
    }

    public function removeRole(string $role, bool $save = true): self
    {
        $this->roles = array_values(array_diff($this->getRoleSlugs(), [$role]));

        if ($save) {
            $this->save();
        }

        return $this;
    }

    public function syncRoles(array $roles, bool $save = true): self
    {
        $this->roles = array_values(array_unique(array_filter($roles)));

        if ($save) {
            $this->save();
        }

        return $this;
    }

    public function scopeWithRole($query, string|array $roles)
    {
        if (is_string($roles)) {
            $roles = array_map('trim', explode(',', $roles));
        }

        return $query->where(function ($q) use ($roles) {
            foreach ($roles as $role) {
                $q->orWhereJsonContains('roles', $role);
            }
        });
    }

    public function getPermissionsAttribute(): array
    {
        $config = config('rolesPermissions');

        if ($this->hasRole('admin')) {
            return array_keys(array_merge(...array_values($config['permissionGroups'] ?? [])));
        }

        $permissions = [];
        foreach ($this->getRoleSlugs() as $role) {
            $permissions = array_merge($permissions, $config['permissionsByRole'][$role] ?? []);
        }

        return array_values(array_unique($permissions));
    }

    public function hasPermission(string|array $permissions): bool
    {
        if (is_string($permissions)) {
            $permissions = array_map('trim', explode(',', $permissions));
        }

        if ($this->hasRole('admin')) {
            return true;
        }

        $userPermissions = $this->permissions;

        foreach ($permissions as $permission) {
            if (in_array($permission, $userPermissions, true)) {
                return true;
            }
        }

        return false;
    }

    public function isAdmin(): bool
    {
        return $this->hasRole('admin');
    }

    public function isEditor(): bool
    {
        return $this->hasRole('editor');
    }

    public function isAuthor(): bool
    {
        return $this->hasRole('author');
    }

    public function isSubscriber(): bool
    {
        return $this->hasRole('subscriber');
    }

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password'          => 'hashed',
            'roles'             => 'array',
        ];
    }

    public function getRoleNames(): array
    {
        $definedRoles = config('rolesPermissions.roles', []);

        return array_map(function (string $slug) use ($definedRoles) {
            return $definedRoles[$slug]['name'] ?? ucfirst($slug);
        }, $this->getRoleSlugs());
    }

    public function rolesAsString(bool $translated = true, string $separator = ', '): string
    {
        $list = $translated ? $this->getRoleNames() : $this->getRoleSlugs();

        return implode($separator, $list);
    }

    public function getRolesLabelAttribute(): string
    {
        return $this->rolesAsString(true);
    }

    public function scopeWithPermission($query, string|array $permissions)
    {
        if (is_string($permissions)) {
            $permissions = array_map('trim', explode(',', $permissions));
        }

        $permissions = array_filter($permissions);
        if (empty($permissions)) {
            return $query->whereRaw('1 = 0');
        }

        $permissionsByRole = config('rolesPermissions.permissionsByRole', []);
        $matchingRoles = ['admin']; // Admin sempre possui todas as permissões

        foreach ($permissionsByRole as $role => $rolePermissions) {
            if (!empty(array_intersect($permissions, (array) $rolePermissions))) {
                $matchingRoles[] = $role;
            }
        }

        return $query->withRole(array_values(array_unique($matchingRoles)));
    }
}
