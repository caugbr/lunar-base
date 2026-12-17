<?php

return [
    /**
     * =============================================================================
     * GUIA DE CONFIGURAÇÃO DO MENU DA ADMIN
     * =============================================================================
     *
     * Este arquivo define a estrutura do menu lateral da área administrativa.
     * O menu é organizado em SEÇÕES, e cada seção contém ITENS de navegação.
     *
     * ESTRUTURA BÁSICA:
     * -----------------
     *
     * 'menu' => [
     *     [
     *         'title' => 'Nome da Seção',     // Obrigatório. Título do grupo de itens.
     *         'items' => [                     // Obrigatório. Array de links do menu.
     *             // ... itens aqui
     *         ],
     *     ],
     * ],
     *
     * CONFIGURAÇÕES DE CADA ITEM:
     * -----------------------------
     *
     * [
     *     'label'      => 'Nome do Link',         // Obrigatório. Texto exibido no menu.
     *     'icon'       => 'nome-do-icone',        // Obrigatório. Ícone Lucide (ex: 'settings', 'users').
     *     'route'      => 'nome.da.rota',         // Obrigatório. Rota Laravel ao clicar.
     *     'active'     => 'prefixo.*',            // Obrigatório. Padrão que define se item está ativo.
     *                                              // Use '*' como wildcard (ex: 'admin.pages.*').
     *     'permission' => 'nome-da-permissao',    // Opcional. Exibe apenas se usuário tiver permissão.
     *     'role'       => 'nome-do-role',         // Opcional. Exibe apenas se usuário tiver role.
     *     'items'      => [...],                  // Opcional. Array de sub-itens (submenu).
     * ],
     *
     * SUBMENUS:
     * ---------
     *
     * Um item pode conter um array 'items' com sub-itens. No desktop, o submenu
     * aparece ao passar o mouse (hover) sobre o item pai. No mobile, os sub-itens
     * são sempre visíveis abaixo do item pai.
     *
     * Exemplo de item com submenu:
     * [
     *     'label'  => 'Páginas',
     *     'icon'   => 'file',
     *     'route'  => 'admin.pages.index',
     *     'active' => 'admin.pages.*',
     *     'items'  => [
     *         [
     *             'label'  => 'Nova página',
     *             'icon'   => 'file-plus',
     *             'route'  => 'admin.pages.create',
     *             'active' => 'admin.pages.create',
     *         ],
     *     ],
     * ],
     *
     * CONTROLE DE ACESSO:
     * -------------------
     *
     * 'permission' => Filtra por permissão específica do usuário.
     *                  Exemplo: 'manage-media', 'manage-pages'.
     *
     * 'role'       => Filtra por role do usuário.
     *                  Exemplo: 'admin', 'editor'.
     *
     * Se ambos forem omitidos, o item aparece para todos os usuários autenticados.
     *
     * ÍCONES:
     * -------
     *
     * Use nomes do Lucide: https://lucide.dev/icons/
     * Exemplos comuns: 'layout-dashboard', 'file', 'files', 'image', 'tags',
     * 'form', 'users', 'user-pen', 'user-key', 'settings', 'list-checks'.
     *
     * ROTAS E ACTIVE:
     * ---------------
     *
     * 'route'  => Nome completo da rota Laravel. Usado em route('nome.da.rota').
     *
     * 'active' => Prefixo que marca o item como ativo. Use '*' para corresponder
     *             a qualquer sub-rota. Exemplo: 'admin.pages.*' ativa para
     *             admin.pages.index, admin.pages.create, admin.pages.edit, etc.
     *
     * EXEMPLO COMPLETO:
     * -----------------
     *
     * [
     *     'label'      => 'Mídia',
     *     'icon'       => 'image',
     *     'route'      => 'admin.media.index',
     *     'active'     => 'admin.media.*',
     *     'permission' => 'manage-media',
     * ],
     *
     * DICAS:
     * ------
     * - Comente itens temporariamente com '//' em vez de remover.
     * - Ordene os itens na ordem desejada de exibição no menu.
     * - Agrupe logicamente por seções ('title') para organização visual.
     * - Use 'role' => 'admin' para itens restritos ao administrador.
     * - Submenus são úteis para ações rápidas (ex: "Nova página" dentro de "Páginas").
     *
     * =============================================================================
     */
    'menu' => [
        [
            'items' => [
                [
                    'label' => 'Dashboard',
                    'icon' => 'layout-dashboard',
                    'route' => 'admin.dashboard.index',
                    'active' => 'admin.dashboard.index',
                    'permission' => 'view-dashboard',
                ]
            ]
        ],
        [
            'title' => 'Sistema',
            'items' => [
                [
                    'label' => 'Páginas',
                    'icon' => 'file',
                    'route' => 'admin.pages.index',
                    'active' => 'admin.pages.*',
                    'permission' => 'manage-pages,manage-own-pages',
                    'items' => [
                        [
                            'label' => 'Nova página',
                            'icon' => 'file-plus',
                            'route' => 'admin.pages.create',
                            'active' => 'admin.pages.create',
                        ]
                    ]
                ],
                [
                    'label' => 'Posts',
                    'icon' => 'files',
                    'route' => 'admin.posts.index',
                    'active' => 'admin.posts.*',
                    'permission' => 'manage-posts,manage-own-posts',
                    'items' => [
                        [
                            'label' => 'Novo post',
                            'icon' => 'file-plus',
                            'route' => 'admin.posts.create',
                            'active' => 'admin.posts.create',
                        ]
                    ]
                ],
                [
                    'label' => 'Mídia',
                    'icon' => 'image',
                    'route' => 'admin.media.index',
                    'active' => 'admin.media.*',
                    'permission' => 'manage-media,manage-own-media',
                ],
                [
                    'label' => 'Termos',
                    'icon' => 'tags',
                    'route' => 'admin.terms.index',
                    'active' => 'admin.terms.*',
                    'permission' => 'manage-tax-terms,!manage-taxonomies',
                ],
                [
                    'label' => 'Taxonomias',
                    'icon' => 'tags',
                    'route' => 'admin.taxonomies.index',
                    'active' => 'admin.taxonomies.*',
                    'permission' => 'manage-taxonomies',
                    'items' => [
                        [
                            'label'  => 'Nova Taxonomia',
                            'icon'   => 'tag-plus',
                            'route'  => 'admin.taxonomies.create',
                            'active' => 'admin.taxonomies.create',
                            'permission' => 'manage-taxonomies',
                        ],
                        [
                            'label'  => 'Novo Termo',
                            'icon'   => 'plus',
                            'route'  => 'admin.terms.create',
                            'active' => 'admin.terms.create',
                            'permission' => 'manage-taxonomies',
                        ]
                    ]
                ],
                [
                    'label' => 'Usuários',
                    'icon' => 'users',
                    'route' => 'admin.users.index',
                    'active' => 'admin.users.*',
                    'role'   => 'admin',
                    'items' => [
                        [
                            'label'  => 'Novo usuário',
                            'icon'   => 'user-plus',
                            'route'  => 'admin.users.create',
                            'active' => 'admin.users.create',
                            'role'   => 'admin',
                        ]
                    ]
                ],
                [
                    'label'  => 'Avisos',
                    'icon'   => 'bell',
                    'route'  => 'admin.notices.index',
                    'active' => 'admin.notices.*',
                    'role'   => 'admin',
                    'items'  => [
                        [
                            'label'  => 'Novo aviso',
                            'icon'   => 'bell-plus',
                            'route'  => 'admin.notices.create',
                            'active' => 'admin.notices.create',
                            'role'   => 'admin',
                        ]
                    ]
                ],
                [
                    'label' => 'Plugins',
                    'icon' => 'puzzle',
                    'route' => 'admin.plugins.index',
                    'active' => 'admin.plugins.*',
                    'role'   => 'admin',
                    'items' => [
                        [
                            'label'  => 'Instalar plugin',
                            'icon'   => 'plus',
                            'route'  => 'admin.plugins.marketplace.index',
                            'active' => 'admin.plugins.marketplace.index',
                            'role'   => 'admin',
                        ]
                    ]
                ],
                [
                    'label' => 'Temas',
                    'icon' => 'palette',
                    'route' => 'admin.themes.index',
                    'active' => 'admin.themes.*',
                    'role'   => 'admin',
                    'items' => [
                        [
                            'label'  => 'Instalar tema',
                            'icon'   => 'plus',
                            'route'  => 'admin.themes.marketplace.index',
                            'active' => 'admin.themes.marketplace.index',
                            'role'   => 'admin',
                        ]
                    ]
                ],
                [
                    'label' => 'Configurações',
                    'icon' => 'settings',
                    'route' => 'admin.settings.index',
                    'active' => 'admin.settings.*',
                    'role' => 'admin',
                ],
                [
                    'label'      => 'Ferramentas',
                    'icon'       => 'wrench',
                    'route'      => 'admin.tools.index',
                    'active'     => 'admin.tools.*',
                    'role' => 'admin',
                    'items'      => [
                        [
                            'label'      => 'Exportar / Importar',
                            'icon'       => 'combine',
                            'route'      => 'admin.tools.content-transfer.index',
                            'active'     => 'admin.tools.content-transfer.*',
                        ],
                    ]
                ],
                [
                    'label' => 'Referências',
                    'icon' => 'terminal',
                    'route' => 'admin.reference.index',
                    'active' => 'admin.reference.*',
                    'role' => 'admin',
                    'items' => [
                        [
                            'label' => 'Template Hooks',
                            'icon' => 'fishing-hook',
                            'route' => 'admin.hooks',
                            'active' => 'admin.hooks',
                            'role' => 'admin'
                        ],
                        [
                            'label' => 'PHP Hooks',
                            'icon' => 'code',
                            'route' => 'admin.php-hooks',
                            'active' => 'admin.php-hooks',
                            'role' => 'admin'
                        ],
                        [
                            'label' => 'Shortcodes',
                            'icon' => 'brackets',
                            'route' => 'admin.shortcodes',
                            'active' => 'admin.shortcodes',
                            'role' => 'admin'
                        ],
                        [
                            'label' => 'Permissões',
                            'icon' => 'user-key',
                            'route' => 'admin.roles-permissions',
                            'active' => 'admin.roles-permissions',
                            'role' => 'admin',
                        ],
                        [
                            'label' => 'Logs',
                            'icon' => 'list-checks',
                            'route' => 'admin.logs',
                            'active' => 'admin.logs.*',
                            'role' => 'admin',
                        ],
                        [
                            'label' => 'Tutoriais',
                            'icon' => 'external-link',
                            'href' => '/tutorials',
                            'target' => '_blank',
                            'role' => 'admin',
                        ],
                    ]
                ],
            ]
        ]
    ],

    // Podemos esconder certos itens no menu por role, independente de
    // permissões definidas nos itens do menu acima. Use o label.
    // Pensado para ser temporário.
    "hideMenuItems" => [
        "admin" => [],
        "editor" => [],
        "author" => []
    ],

    // Esconder grupos de configurações por role
    "hideConfigGroups" => [
        "admin" => [],
        "editor" => [],
        "author" => []
    ],

    "dashboard" =>  [
        "icon" => "layout-dashboard",
        "title" => "Dashboard",
        "subtitle" => "Visão geral do sistema",
        "cardTitle" => "Visão geral",
        "columns" => 12,
        "breakpoints" => [
            // largura_disponivel_px => ['columns' => total_colunas, 'min_span' => largura_minima_do_box]
            1050 => ['columns' => 12, 'min_span' => 6], // abaixo de 1050px: no mínimo 6 cols (2 boxes por linha / 50%)
            640  => ['columns' => 1,  'min_span' => 1], // abaixo de 640px: 1 coluna (1 box por linha / 100%)
        ],
    ]
];
