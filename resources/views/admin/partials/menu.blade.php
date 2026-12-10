<nav class="admin-nav">
    @php
        $user = auth()->user();

        // Função universal de checagem de permissão e role
        $canAccess = function(array $node) use ($user): bool {
            if (!$user) return false;

            // Checagem personalizada
            if (isset($node['callback']) && is_callable($node['callback'])) {
                if (!call_user_func($node['callback'], $user, $node)) {
                    return false;
                }
            }

            // // Checagem por role (se houver)
            // if (isset($node['role'])) {
            //     $allowedRoles = is_array($node['role'])
            //         ? $node['role']
            //         : array_map('trim', explode(',', $node['role']));

            //     if (!in_array($user->role, $allowedRoles, true)) {
            //         return false;
            //     }
            // }
            // Checagem por role (se houver)
            if (isset($node['role']) && !$user->hasRole($node['role'])) {
                return false;
            }

            if (isset($node['permission'])) {
                $perms = is_array($node['permission'])
                    ? $node['permission']
                    : array_map('trim', explode(',', $node['permission']));

                $positivePerms = [];
                $negativePerms = [];

                foreach ($perms as $p) {
                    if (str_starts_with($p, '!')) {
                        $negativePerms[] = substr($p, 1);
                    } else {
                        $positivePerms[] = $p;
                    }
                }

                // REGRA NEGATIVA: Se o usuário tiver qualquer uma das permissões com '!', bloqueia imediatamente
                foreach ($negativePerms as $cleanPerm) {
                    if ($user->hasPermission($cleanPerm)) {
                        return false;
                    }
                }

                // REGRA POSITIVA (OR): Se foram informadas permissões positivas, ele precisa ter ao menos UMA
                if (!empty($positivePerms)) {
                    if (!$user->hasPermission($positivePerms)) {
                        return false;
                    }
                }
            }

            return true;
        };

        $menuGroups = config('admin.menu', []);
        // $hiddenItems = config('admin.hideMenuItems', []);
        // if (!empty($hiddenItems)) {
        //     $currentRole = auth()->user()->role;
        // }
        $hiddenItems = config('admin.hideMenuItems', []);
        // $hiddenForUser = [];

        // if (!empty($hiddenItems) && $user) {
        //     $userRoles = $user->getRoleSlugs();

        //     if (count($userRoles) === 1) {
        //         $hiddenForUser = $hiddenItems[$userRoles[0]] ?? [];
        //     } elseif (count($userRoles) > 1) {
        //         $roleHiddenLists = array_map(
        //             fn ($role) => $hiddenItems[$role] ?? [],
        //             $userRoles
        //         );
        //         $hiddenForUser = array_values(array_intersect(...$roleHiddenLists));
        //     }
        // }
        $hiddenForUser = ($user && $user->activeRole())
            ? ($hiddenItems[$user->activeRole()] ?? [])
            : [];

        $injectedSections = \App\Support\AdminMenu::getInjectedSections();
        $injectedItems = \App\Support\AdminMenu::getInjectedItems();
        $injectedSubItems = \App\Support\AdminMenu::getInjectedSubItems();

        // Processa novas seções (grupos) injetadas
        foreach ($injectedSections as $section) {
            $title = $section['title'];
            $items = $section['items'] ?? [];
            $index = $section['index'];

            $existingIndex = collect($menuGroups)->search(function($g) use ($title) {
                return strtolower($g['title'] ?? '') === strtolower($title);
            });

            if ($existingIndex !== false) {
                $menuGroups[$existingIndex]['items'] = array_merge($menuGroups[$existingIndex]['items'] ?? [], $items);
            } else {
                $newGroup = [
                    'title'      => $title,
                    'items'      => $items,
                    'role'       => $section['role'] ?? null,
                    'permission' => $section['permission'] ?? null,
                ];

                if ($index !== null && $index >= 0 && $index <= count($menuGroups)) {
                    array_splice($menuGroups, $index, 0, [$newGroup]);
                } else {
                    $menuGroups[] = $newGroup;
                }
            }
        }

        // Helper: insere itens por posição relativa (após ou antes, com clamping seguro)
        $injectIntoItems = function(array $baseItems, array $injections) {
            $items = $baseItems;

            foreach ($injections as $injection) {
                $refLabel = $injection['after'];
                $steps    = (int) ($injection['steps'] ?? 1);
                $newItem  = $injection['item'];

                if ($refLabel !== null) {
                    $index = collect($items)->search(function($item) use ($refLabel) {
                        return strtolower($item['label'] ?? '') === strtolower($refLabel);
                    });

                    if ($index !== false) {
                        // Se steps >= 0: insere após (steps = 1 -> $index + 1)
                        // Se steps < 0:  insere antes (steps = -1 -> $index + 0 = antes do item)
                        $insertAt = $steps >= 0 ? ($index + $steps) : ($index + $steps + 1);

                        // Garante que o índice nunca seja menor que 0 ou maior que o total de itens
                        $insertAt = max(0, min(count($items), $insertAt));

                        array_splice($items, $insertAt, 0, [$newItem]);
                        continue;
                    }
                }

                // Se não informou referência ou ela não foi encontrada, joga para o fim
                $items[] = $newItem;
            }

            return $items;
        };

        // Helper para validar se o item está ativo (checa rota E params da query string)
        $isItemActive = function(array $item): bool {
            if (!request()->routeIs($item['active'] ?? '')) {
                return false;
            }

            // Se o item tem 'params' definidos, a URL atual precisa ter esses parâmetros exatos
            if (!empty($item['params']) && is_array($item['params'])) {
                foreach ($item['params'] as $key => $val) {
                    if (request()->query($key) != $val) {
                        return false;
                    }
                }
            }

            return true;
        };

        $hasActiveChild = function($items) use ($isItemActive): bool {
            if (empty($items)) return false;
            foreach ($items as $subItem) {
                if ($isItemActive($subItem)) {
                    return true;
                }
            }
            return false;
        };

        // Injeta itens de primeiro nível nas seções
        foreach ($injectedItems as $injection) {
            $gIndex = $injection['groupIndex'] ?? 0;

            if (isset($menuGroups[$gIndex])) {
                $menuGroups[$gIndex]['items'] = $injectIntoItems($menuGroups[$gIndex]['items'] ?? [], [$injection]);
            } else {
                $lastIdx = count($menuGroups) - 1;
                if ($lastIdx >= 0) {
                    $menuGroups[$lastIdx]['items'] = $injectIntoItems($menuGroups[$lastIdx]['items'] ?? [], [$injection]);
                }
            }
        }

        // Permite alterar os itens do menu
        $menuGroups = applyFilters('admin_menu_groups', $menuGroups);
    @endphp

    @foreach($menuGroups as $group)
        @php
            if (!$canAccess($group)) {
                continue;
            }

            $groupItems = array_filter($group['items'] ?? [], function($item) use ($canAccess) {
                if (($item['label'] ?? '') === 'Referências' && !setting('navigation.show_references')) {
                    return false;
                }
                if (($item['label'] ?? '') === 'Temas' && setting('navigation.hide_themes')) {
                    return false;
                }

                return $canAccess($item);
            });

            if (empty($groupItems)) {
                continue;
            }
        @endphp

        {{-- Título da seção --}}
        @if(!empty($group['title']))
            <div class="admin-nav-section">
                <span class="section-title">{{ $group['title'] }}</span>
            </div>
        @endif

        {{-- Itens da seção --}}
        @foreach($groupItems as $item)
            @php
                $parentLabel = $item['label'];
                $subInjections = $injectedSubItems[$parentLabel] ?? [];
                $allSubItems = $injectIntoItems($item['items'] ?? [], $subInjections);

                $visibleSubItems = array_filter($allSubItems, function($sub) use ($canAccess) {
                    return $canAccess($sub);
                });

                $isActive = $isItemActive($item);
                $hasChildren = !empty($visibleSubItems);
                $childrenActive = $hasChildren ? $hasActiveChild($visibleSubItems) : false;
                $isOpen = $isActive || $childrenActive;
                $childCount = count($visibleSubItems);

                // if (!empty($hiddenItems)) {
                //     $hidden = $hiddenItems[$currentRole] ?? [];
                //     if (!empty($hidden) && in_array($item['label'], $hidden, true)) {
                //         continue;
                //     }
                // }
                if (!empty($hiddenForUser) && in_array($item['label'], $hiddenForUser, true)) {
                    continue;
                }
            @endphp

            @if($hasChildren)
                {{-- Item com submenu --}}
                <div class="admin-nav-dropdown {{ $isOpen ? 'open' : '' }}" style="--submenu-items: {{ $childCount }}">
                    <a href="{{ route($item['route'], $item['params'] ?? []) }}"
                       class="admin-nav-item admin-nav-parent {{ $isOpen ? 'active' : '' }}">
                        <x-dynamic-component :component="'lucide-' . $item['icon']" class="lucid-icon" />
                        <div>
                            <span class="label">
                                {{ $item['label'] }}

                                @if(!empty($item['badgeCount']) && $item['badgeCount'] > 0)
                                    @php
                                        $bTitle = '';
                                        if (!empty($item['badgeTitle'])) {
                                            $bTitle = " title='{$item['badgeTitle']}'";
                                        }
                                    @endphp
                                    <span class="admin-nav-badge"{{ $bTitle }}>{{ $item['badgeCount'] }}</span>
                                @endif
                            </span>
                        </div>

                        <span class="dropdown-arrow">
                            <x-lucide-chevron-down class="lucid-icon" />
                        </span>
                    </a>
                    <div class="admin-nav-submenu">
                        @foreach($visibleSubItems as $subItem)
                            @php
                                $isSubActive = $isItemActive($subItem);
                            @endphp
                            <a href="{{ route($subItem['route'], $subItem['params'] ?? []) }}"
                               class="admin-nav-subitem {{ $isSubActive ? 'active' : '' }}">
                                <x-dynamic-component :component="'lucide-' . $subItem['icon']" class="lucid-icon" />
                                <span>
                                    <span class="label">
                                        {{ $subItem['label'] }}
                                    </span>
                                </span>
                            </a>
                        @endforeach
                    </div>
                </div>
            @else
                {{-- Item simples --}}
                <a href="{{ route($item['route'], $item['params'] ?? []) }}"
                   class="admin-nav-item {{ $isActive ? 'active' : '' }}">
                    <x-dynamic-component :component="'lucide-' . $item['icon']" class="lucid-icon" />
                    <div>
                        <span class="label">
                            {{ $item['label'] }}

                            @if(!empty($item['badgeCount']) && $item['badgeCount'] > 0)
                                @php
                                    $bTitle = '';
                                    if (!empty($item['badgeTitle'])) {
                                        $bTitle = " title=\"{$item['badgeTitle']}\"";
                                    }
                                @endphp
                                <span class="admin-nav-badge"{!! $bTitle !!}>{{ $item['badgeCount'] }}</span>
                            @endif
                        </span>
                    </div>
                </a>
            @endif
        @endforeach
    @endforeach
</nav>
