<?php
/**
 * =============================================================================
 * LUNAR BASE - ARQUIVO ESTRUTURAL DO CORE
 * =============================================================================
 *
 * ATENÇÃO: NÃO EDITE ESTE ARQUIVO DIRETAMENTE!
 *
 * Este arquivo é parte integrante do núcleo do sistema e define esquemas,
 * regras e metadados oficiais da plataforma.
 *
 * Qualquer alteração manual feita aqui SERÁ SOBRESCRITA a cada atualização
 * de versão baixada pelo CoreUpdateService.
 *
 * Para personalizações de projeto:
 * - Valores de configuração: altere pelo Painel Administrativo ou banco de dados.
 * - Variáveis de ambiente: utilize o arquivo .env.
 * - Regras complementares: utilize os arquivos de projeto correspondentes.
 *
 * =============================================================================
 */

/**
 * =============================================================================
 * GUIA DE CONFIGURAÇÃO DE SETTINGS
 * =============================================================================
 *
 * Este arquivo define as configurações administráveis do sistema.
 * As configurações são organizadas em GRUPOS, que viram grupos ou abas na
 * interface, dependendo da configuração 'settings_in_tabs'.
 *
 * ESTRUTURA BÁSICA DE UM GRUPO:
 * --------------------------------
 * 'nome_do_grupo' => [
 *     'tab'       => 'Nome da Aba',      // Opcional. Define a aba onde o grupo aparece.
 *     'title'     => 'Título da Seção',   // Obrigatório. Título exibido na página.
 *     'description' => 'Descrição',       // Opcional. Texto explicativo abaixo do título.
 *     'icon'      => 'nome-do-icone',     // Opcional. Ícone Lucide (ex: 'settings', 'shield').
 *     'fields'    => [                    // Obrigatório. Array de campos.
 *         // ... campos aqui
 *     ],
 * ],
 *
 * A CHAVE DO CAMPO E A NOTAÇÃO DE PONTO:
 * ----------------------------------------
 * A função setting() usa o nome do grupo com notação de ponto:
 *     setting('grupo.chave')
 *
 * Isso permite ter campos com o mesmo nome em grupos diferentes, embora não
 * seja recomendado por questões de clareza.
 *
 * Exemplo: setting('general.site_name') ou setting('auth.2fa_enabled')
 *
 * TIPOS DE CAMPO E SUAS CONFIGURAÇÕES:
 * --------------------------------------
 *
 * 0. SUBTITLE (H3 - não é campo)
 *    [
 *        'type'  => 'subtitle',
 *        'label' => 'Título da sub seção'
 *    ]
 *
 * 1. TEXT (campo de texto simples)
 *    [
 *        'key'         => 'nome_da_chave', // Obrigatório. Usado em setting('grupo.chave').
 *        'type'        => 'text',          // Obrigatório.
 *        'label'       => 'Rótulo',        // Obrigatório. Nome exibido.
 *        'description' => 'Descrição',     // Opcional. Texto auxiliar.
 *        'default'     => 'valor padrão',  // Opcional. Valor inicial.
 *    ]
 *
 * 2. TEXTAREA (campo de texto longo)
 *    [
 *        'key'         => 'nome_da_chave',
 *        'type'        => 'textarea',
 *        'label'       => 'Rótulo',
 *        'description' => 'Descrição',
 *        'default'     => 'valor padrão',
 *    ]
 *
 * 3. NUMBER (campo numérico)
 *    [
 *        'key'         => 'nome_da_chave',
 *        'type'        => 'number',
 *        'label'       => 'Rótulo',
 *        'description' => 'Descrição',
 *        'default'     => 30,
 *        'attributes'  => [ // Opcional. Atributos HTML do input.
 *            'min'  => 15,
 *            'max'  => 120,
 *            'step' => 5,
 *        ],
 *    ]
 *
 * 4. EMAIL (campo de e-mail com validação)
 *    [
 *        'key'         => 'nome_da_chave',
 *        'type'        => 'email',
 *        'label'       => 'Rótulo',
 *        'description' => 'Descrição',
 *        'default'     => '',
 *    ]
 *
 * 5. URL (campo de URL com validação)
 *    [
 *        'key'         => 'nome_da_chave',
 *        'type'        => 'url',
 *        'label'       => 'Rótulo',
 *        'description' => 'Descrição',
 *        'default'     => '',
 *    ]
 *
 * 6. PASSWORD (campo de senha, mascara o valor)
 *    [
 *        'key'         => 'nome_da_chave',
 *        'type'        => 'password',
 *        'label'       => 'Rótulo',
 *        'description' => 'Descrição',
 *        'default'     => '',
 *    ]
 *
 * 7. IMAGE (upload de imagem)
 *    [
 *        'key'         => 'nome_da_chave',
 *        'type'        => 'image',
 *        'label'       => 'Rótulo',
 *        'description' => 'Descrição',
 *        'default'     => '',
 *    ]
 *
 * 8. SWITCH (ligar/desligar, booleano)
 *    [
 *        'key'         => 'nome_da_chave',
 *        'type'        => 'switch',
 *        'label'       => 'Rótulo',
 *        'description' => 'Descrição',
 *        'default'     => false,                    // true ou false.
 *        'active'      => 'Texto quando LIGADO',    // Opcional. Exibido ao lado do switch.
 *        'inactive'    => 'Texto quando DESLIGADO', // Opcional. Exibido ao lado do switch.
 *    ]
 *
 * 9. SELECT (dropdown de opções)
 *    [
 *        'key'         => 'nome_da_chave',
 *        'type'        => 'select',
 *        'label'       => 'Rótulo',
 *        'description' => 'Descrição',
 *        'default'     => 'valor_padrao',
 *        'options'     => [                 // Obrigatório. Opções do dropdown.
 *            'valor1' => 'Label 1',
 *            'valor2' => 'Label 2',
 *        ],
 *    ]
 *
 * 10. RADIO (botões de opção exclusiva)
 *     [
 *         'key'         => 'nome_da_chave',
 *         'type'        => 'radio',
 *         'label'       => 'Rótulo',
 *         'description' => 'Descrição',
 *         'default'     => 'valor_padrao',
 *         'options'     => [                 // Obrigatório.
 *             'valor1' => 'Label 1',
 *             'valor2' => 'Label 2',
 *         ],
 *     ]
 *
 * 11. CHECKBOX (caixas de seleção múltipla)
 *     [
 *         'key'         => 'nome_da_chave',
 *         'type'        => 'checkbox',
 *         'label'       => 'Rótulo',
 *         'description' => 'Descrição',
 *         'default'     => ['valor1'],      // Array de valores selecionados.
 *         'options'     => [                // Obrigatório.
 *             'valor1' => 'Label 1',
 *             'valor2' => 'Label 2',
 *         ],
 *     ]
 *
 * CONFIGURAÇÕES AVANÇADAS POR CAMPO:
 * ------------------------------------
 *
 * depends_on (habilita/desabilita campo baseado em outro):
 * ---------------------------------------------------------
 * Habilita este campo SOMENTE se outro campo tiver um valor específico.
 * Se a condição não for atendida, o campo fica desabilitado (não escondido).
 *
 *     'depends_on' => [
 *         'field'    => 'nome_do_outro_campo',  // Chave do campo que controla.
 *         'operator' => '===',                  // Operador: '===', '==', '!==', '!=', '>', '<', '>=' ou '<='.
 *         'value'    => true,                   // Valor esperado para HABILITAR este campo.
 *     ],
 *
 * Exemplo prático: habilitar chaves Turnstile apenas se CAPTCHA estiver ativo.
 *
 * warn_on_change (aviso ao alterar valor):
 * -----------------------------------------
 * Exibe um modal de confirmação quando o usuário tenta mudar o valor.
 *
 *     'warn_on_change' => 'Mensagem de aviso ao alterar este valor.',
 *
 * Exemplo prático: avisar que mudar a base de URLs quebra links antigos.
 *
 * COMO USAR AS SETTINGS NO CÓDIGO:
 * ----------------------------------
 *
 * No PHP (controllers, models, etc.):
 *     $valor = setting('grupo.chave', 'valor_padrao');
 *
 * No Blade (views):
 *     {{ setting('grupo.chave', 'valor_padrao') }}
 *
 * Exemplo real:
 *     if (setting('auth.use_captcha', false)) {
 *         // valida CAPTCHA...
 *     }
 *
 * DICAS:
 * ------
 * - Use uma 'key' descritiva e, se necessário, prefixada pelo contexto: '2fa_enabled'.
 * - 'default' é usado quando nenhum valor foi salvo no banco.
 * - 'tab' aparece no rótulo da aba, quando agrupado visualmente em abas, se 'settings_in_tabs' está ativo.
 * - 'icon' usa nomes do Lucide: 'settings', 'shield', etc. (https://lucide.dev/icons/)
 */

return [
    'definitions' => [

        // ========== GERAL ==========
        'general' => [
            'tab' => 'Geral',
            'title' => 'Configurações Gerais',
            'description' => 'Identidade e informações básicas do site',
            'icon' => 'settings',
            'fields' => [
                [
                    'key' => 'site_name',
                    'type' => 'text',
                    'label' => 'Nome do site',
                    'description' => 'Nome exibido no título da administração',
                    'default' => 'Lunar Base',
                ],
                [
                    'key' => 'site_description',
                    'type' => 'textarea',
                    'label' => 'Descrição do site',
                    'description' => 'Descrição mostrada abaixo no nome (SEO)',
                    'default' => 'Laravel Starter Kit',
                ],
                [
                    'key' => 'site_thumbnail',
                    'type' => 'image',
                    'label' => 'Imagem padrão',
                    'description' => 'Thumbnail padrão do site (SEO)',
                    'default' => '',
                ],
                [
                    'key' => 'site_theme',
                    'type' => 'select',
                    'label' => 'Tema padrão do site',
                    'description' => 'Tema inicial do site (o usuário pode escolher)',
                    'default' => 'dark',
                    'options' => ['light' => 'Claro', 'dark' => 'Escuro'],
                ],
                [
                    'key' => 'footer_text',
                    'type' => 'text',
                    'label' => 'Texto no footer',
                    'description' => 'Texto opcional no footer (ao lado do copyright). HTML não é permitido, mas URLs e emails viram links automaticamente.',
                    'default' => '',
                ],
                [
                    'key' => 'admin_theme',
                    'type' => 'select',
                    'label' => 'Tema da admin',
                    'description' => 'Tema claro ou escuro na administração?',
                    'default' => 'light',
                    'options' => ['light' => 'Claro', 'dark' => 'Escuro'],
                ],
                [
                    'key' => 'admin_footer_text',
                    'type' => 'text',
                    'label' => 'Texto no footer da administração',
                    'description' => 'Texto opcional no lado esquerdo do footer no painel administrativo.',
                    'default' => '',
                ],
                [
                    'type' => 'subtitle',
                    'label' => 'Permissões de usuário',
                    'icon' => 'user-shield',
                ],
                [
                    'key' => 'default_role',
                    'type' => 'select',
                    'label' => 'Perfil padrão',
                    'description' => 'Perfil padrão, sugerido (ou usado) ao adicionar um novo usuário.',
                    'default' => 'subscriber',
                    'options' => rolesOptions()
                ],
                [
                    'key' => 'multiple_roles',
                    'type' => 'switch',
                    'label' => 'Permitir múltiplos papéis',
                    'description' => 'Marque para permitir a um mesmo usuário ter mais de uma função no site.',
                    'default' => true,
                    'active' => 'Permitir',
                    'inactive' => 'Não permitir',
                ],
                [
                    'type' => 'subtitle',
                    'label' => 'Obrigações legais',
                    'icon' => 'scale',
                ],
                [
                    'type' => 'paragraph',
                    'text' => 'Detalhes exigidos por lei para o seu site',
                ],
                [
                    'key' => 'cookies_consent',
                    'type' => 'switch',
                    'label' => 'Consentimento para cookies',
                    'description' => 'Janela de consentimento de cookies. É preciso configurar os scripts que instalam cookies no navegador em config/scripts.php.',
                    'default' => true,
                    'active' => 'Usar',
                    'inactive' => 'Não usar',
                ],
                [
                    'key' => 'privacy_page_id',
                    'type' => 'page',
                    'label' => 'Política de privacidade',
                    'description' => 'Selecione a página usada para a política de privacidade do site',
                    'default' => 'Lunar Base',
                ],
                [
                    'key' => 'terms_page_id',
                    'type' => 'page',
                    'label' => 'Termos de uso',
                    'description' => 'Selecione a página usada para os termos de uso do site',
                    'default' => 'Lunar Base',
                ],
                [
                    'type' => 'subtitle',
                    'label' => 'Interação com sistemas de busca',
                    'icon' => 'search',
                ],
                [
                    'type' => 'paragraph',
                    'text' => 'Defina aqui de que modo os buscadores irão indexar o site. Essas configurações são gerais, mas podem ser sobrescritas em cada post ou página.',
                ],
                [
                    'key' => 'robots_index',
                    'type' => 'switch',
                    'label' => 'Indexar páginas?',
                    'description' => 'Defina se os buscadores devem ou não indexar as páginas.',
                    'default' => true,
                    'active' => 'Indexar',
                    'inactive' => 'Não indexar',
                ],
                [
                    'key' => 'robots_follow',
                    'type' => 'switch',
                    'label' => 'Seguir links?',
                    'description' => 'Defina se os buscadores devem ou não seguir os links da página para continuar a indexação.',
                    'default' => true,
                    'active' => 'Seguir',
                    'inactive' => 'Não seguir',
                ],
            ],
        ],

        // ========== NAVIGATION ==========
        'navigation' => [
            'tab' => 'Navegação',
            'title' => 'Navegação',
            'description' => 'Detalhes sobre a navegação no site',
            'icon' => 'signpost',
            'fields' => [
                [
                    'type' => 'subtitle',
                    'icon' => 'lock',
                    'label' => 'Administração'
                ],
                [
                    'type' => 'paragraph',
                    'text' => 'Detalhes da navegação na área administrativa'
                ],
                [
                    'key' => 'save_search_params',
                    'type' => 'switch',
                    'label' => 'Salvar busca',
                    'description' => 'Deixe marcado para preservar os parâmetros de busca ao navegar.',
                    'default' => true,
                    'active' => 'Salvar navegação',
                    'inactive' => 'Não salvar',
                ],
                [
                    'key' => 'show_meta_fields',
                    'type' => 'switch',
                    'label' => 'Metadados nos posts',
                    'description' => 'Marque para mostrar o box Metadados na edição de posts.',
                    'default' => false,
                    'active' => 'Mostrar',
                    'inactive' => 'Esconder',
                ],
                [
                    'key' => 'hide_themes',
                    'type' => 'switch',
                    'label' => 'Esconder Temas no menu',
                    'description' => 'Nem sempre a seção de temas é útil. Se você não pretende mudar o layout, esconda o item  no menu.',
                    'default' => false,
                    'active' => 'Esconder',
                    'inactive' => 'Mostrar',
                ],
                [
                    'key' => 'show_references',
                    'type' => 'switch',
                    'label' => 'Referências no menu',
                    'description' => 'Marque para mostrar referências na admin (para desenvolvedores).',
                    'default' => false,
                    'active' => 'Mostrar',
                    'inactive' => 'Esconder',
                ],
                [
                    'key' => 'use_toggle_menu',
                    'type' => 'switch',
                    'label' => 'Minimizar menu',
                    'description' => 'Marque para adicionar um botão que esconde o menu.',
                    'default' => false,
                    'active' => 'Usar',
                    'inactive' => 'Não usar',
                ],
                [
                    'key' => 'toast_position',
                    'type' => 'select',
                    'label' => 'Posição do Toast',
                    'description' => 'Selecione a posição que os avisos tipo toast devem aparecer.',
                    'default' => 'top-right',
                    'options' => [
                        'top-right' => 'Em cima, à direita',
                        'bottom-right' => 'Embaixo, à direita',
                        'top-left' => 'Em cima, à esquerda',
                        'bottom-left' => 'Embaixo, à esquerda',
                    ]
                ],
                [
                    'key' => 'toast_delay',
                    'type' => 'number',
                    'label' => 'Duração da mensagem (milissegundos)',
                    'description' => 'Tempo até a mensagem sumir sozinha.',
                    'default' => 5000,
                    'attributes' => ['min' => 2000, 'max' => 20000, 'step' => 1000]
                ],
                [
                    'key' => 'admin_skin',
                    'type' => 'select',
                    'label' => 'Skin da administração',
                    'description' => 'Mude as cores do layout na administração.',
                    'default' => 'default',
                    'options' => adminSkins(true)
                ],
                [
                    'key' => 'public_preview',
                    'type' => 'switch',
                    'label' => 'Pré visualizar de forma pública',
                    'description' => 'Marque para criar links públicos de pré visualização para posts e páginas (assim rascunhos podem ser compartilhados com não logados).',
                    'default' => false,
                    'active' => 'Links públicos',
                    'inactive' => 'Apenas usuários logados',
                ],
                [
                    'key' => 'public_preview_minutes',
                    'type' => 'select',
                    'label' => 'Duração dos links públicos',
                    'description' => 'Defina quanto tempo um link de pré visualização deve permanecer válido.',
                    'default' => '1440',
                    'options' => [
                        30    => '30 minutos',
                        60    => '1 hora',
                        360   => '6 horas',
                        1440  => '24 horas (1 dia)',
                        4320  => '3 dias',
                        10080 => '7 dias',
                    ],
                    'depends_on' => [
                        'field' => 'public_preview',
                        'operator' => '===',
                        'value' => true,
                    ],
                ],
                [
                    'key' => 'scrolling_header',
                    'type' => 'switch',
                    'label' => 'Header fixo no celular?',
                    'description' => 'Marque para liberar a rolagem do header no celular (ganhe espaço na tela).',
                    'default' => false,
                    'active' => 'Rola junto com a página',
                    'inactive' => 'Permanece fixo',
                ],
                [
                    'type' => 'subtitle',
                    'icon' => 'lock-open',
                    'label' => 'Frontend'
                ],
                [
                    'type' => 'paragraph',
                    'text' => 'Navegação no site'
                ],
                [
                    'key' => 'breadcrumbs',
                    'type' => 'switch',
                    'label' => 'Menu breadcrumbs',
                    'description' => 'Mostrar menu de trilha (breadcrumbs) para o usuário se localizar no site.',
                    'default' => false,
                    'active' => 'Mostrar',
                    'inactive' => 'Não mostrar',
                ],
                [
                    'key' => 'breadcrumbs_icon',
                    'type' => 'icon',
                    'label' => '',
                    'description' => 'Ícone exibido no menu de trilha.',
                    'default' => '',
                ],
                [
                    'key'     => 'searchable_types',
                    'label'   => 'Tipos incluídos na busca',
                    'type'    => 'publication_types',
                    'description' => 'Selecione os tipos de publicação que devem aparecer nos resultados de buscas no frontend.',
                    'unique'  => false,
                    // 'default' => ['post', 'page'],
                    'default' => 'post,page',
                ],
                [
                    'type' => 'subtitle',
                    'icon' => 'link',
                    'label' => 'Montagem dos links dinâmicos'
                ],
                [
                    'key' => 'pages_base',
                    'type' => 'text',
                    'label' => 'Namespace para páginas',
                    'description' => 'Prefixo de URL padrão para o carregamento das páginas públicas.',
                    'default' => '',
                    'warn_on_change' => 'Ao mudar este valor, as URLs de todas as páginas irão mudar e se algum de seus usuários favoritou, seus links deixarão de funcionar. Tem certeza?'
                ],
                [
                    'key' => 'posts_base',
                    'type' => 'text',
                    'label' => 'Namespace para posts',
                    'description' => 'Prefixo de URL padrão para o carregamento dos posts do blog.',
                    'default' => 'post',
                    'warn_on_change' => 'Ao mudar este valor, as URLs de todos os posts irão mudar e se algum de seus usuários favoritou, seus links deixarão de funcionar. Tem certeza?'
                ],
                [
                    'key' => 'blog_base',
                    'type' => 'text',
                    'label' => 'Namespace para o blog',
                    'description' => 'Prefixo de URL padrão para o carregamento do blog.',
                    'default' => 'blog',
                    'warn_on_change' => 'Ao mudar este valor, a URL do blog vai mudar e se algum de seus usuários favoritou, seu link deixará de funcionar. Tem certeza?'
                ],
            ],
        ],

        // ========== TWO FACTOR AUTHENTICATION ==========
        'auth' => [
            'tab' => 'Autenticação',
            'title' => 'Reforços na autenticação',
            'description' => 'Configurações de segurança no login',
            'icon' => 'shield',
            'fields' => [
                [
                    'key' => 'verify_email',
                    'type' => 'switch',
                    'label' => 'Validar emails',
                    'description' => 'Ao se cadastrar, usuários precisarão confirmar se o email fornecido é real.',
                    'default' => false,
                    'active' => 'Verificar',
                    'inactive' => 'Não verificar',
                ],
                [
                    'type' => 'subtitle',
                    'icon' => 'shield',
                    'label' => 'Captcha Turnstile'
                ],
                [
                    'key' => 'use_captcha',
                    'type' => 'switch',
                    'label' => 'Usar CAPTCHA',
                    'description' => 'CAPTCHA é um mecanismo que verifica se quem está fazendo login é uma pessoa. Requer conta Cloudflare e widget Turnstile (https://developers.cloudflare.com/turnstile/get-started).',
                    'default' => false,
                    'active' => 'Usar CAPTCHA no login.',
                    'inactive' => 'Não usar',
                ],
                [
                    'key' => 'turnstile_appearance',
                    'type' => 'select',
                    'label' => 'Modo de exibição do captcha',
                    'description' => 'Determina se o desafio deve aparecer de imediato ou rodar silenciosamente em segundo plano.',
                    'default' => 'always',
                    'options' => [
                        'always' => 'Sempre visível (exibe o widget desde o carregamento)',
                        'interaction-only' => 'Invisível (só aparece se exigir interação manual)',
                        // 'execute' => 'Sob demanda (acionado programaticamente via script)',
                    ],
                    'depends_on' => [
                        'field' => 'use_captcha',
                        'operator' => '===',
                        'value' => true,
                    ],
                ],
                [
                    'key' => 'turnstile_size',
                    'type' => 'select',
                    'label' => 'Dimensões do widget',
                    'description' => 'Define a proporção visual e o formato da caixa do Turnstile nos formulários.',
                    'default' => 'normal',
                    'options' => [
                        'normal' => 'Normal (formato retangular fixo de 300x65px)',
                        'flexible' => 'Flexível (largura 100% adaptável ao container)',
                        'compact' => 'Compacto (formato quadrado/vertical de 130x140px)',
                    ],
                    'depends_on' => [
                        'field' => 'use_captcha',
                        'operator' => '===',
                        'value' => true,
                    ],
                ],
                [
                    'key' => 'turnstile_site_key',
                    'type' => 'text',
                    'label' => 'Turnstile Site Key',
                    'description' => 'Chave pública do widget Cloudflare Turnstile.',
                    'default' => '',
                    'depends_on' => [
                        'field' => 'use_captcha',
                        'operator' => '===',
                        'value' => true,
                    ],
                ],
                [
                    'key' => 'turnstile_secret_key',
                    'type' => 'password',
                    'label' => 'Turnstile Secret Key',
                    'description' => 'Chave secreta para validação no servidor. Não compartilhe.',
                    'default' => '',
                    'depends_on' => [
                        'field' => 'use_captcha',
                        'operator' => '===',
                        'value' => true,
                    ],
                ],
                [
                    'type' => 'subtitle',
                    'icon' => 'fingerprint-pattern',
                    'label' => 'Autenticação em duas etapas'
                ],
                [
                    'key' => '2fa_enabled',
                    'type' => 'switch',
                    'label' => 'Ativar 2FA (Autenticação de dois fatores)',
                    'description' => 'Permite que usuários habilitem autenticação de dois fatores em seus perfis.',
                    'default' => false,
                    'active' => '2FA habilitado no sistema',
                    'inactive' => '2FA desabilitado',
                ],
                [
                    'key' => '2fa_required',
                    'type' => 'switch',
                    'label' => 'Exigir 2FA aos usuários',
                    'description' => 'Se habilitado, o sistema vai pedir que o usuário habilite o 2FA na sua conta.',
                    'default' => false,
                    'active' => 'Exigir 2FA',
                    'inactive' => '2FA opcional',
                    'depends_on' => [
                        'field' => '2fa_enabled',
                        'operator' => '===',
                        'value' => true,
                    ],
                ],
                [
                    'key' => '2fa_req_max_logins',
                    'type' => 'number',
                    'label' => 'Número de logins antes do bloqueio',
                    'description' => 'Define quantas vezes o usuário poderá fazer login sem habilitar o 2FA antes do bloqueio (1 ~ 10).',
                    'default' => 3,
                    'attributes' => ['min' => 0, 'max' => 10, 'step' => 1],
                    'depends_on' => [
                        'rules' => [
                            [
                                'field' => '2fa_enabled',
                                'operator' => '===',
                                'value' => true,
                            ],
                            [
                                'field' => '2fa_required',
                                'operator' => '===',
                                'value' => true,
                            ]
                        ],
                        "relation" => "AND"
                    ],
                ],
                [
                    'key' => 'remember_device_hours',
                    'type' => 'select',
                    'label' => 'Preservar autenticação em duas etapas',
                    'description' => 'A autenticação em duas etapas deve durar por quanto tempo antes de ser exigida novamente?.',
                    'default' => '0',
                    'options' => [
                        '0' => 'Pedir sempre',
                        '1' => '1 hora',
                        '4' => '4 horas',
                        '12' => '12 horas',
                        '24' => '1 dia',
                        '120' => '5 dias',
                        '240' => '10 dias'
                    ],
                    'depends_on' => [
                        'field' => '2fa_enabled',
                        'operator' => '===',
                        'value' => true
                    ],
                ],
                [
                    'key' => 'time_window',
                    'type' => 'number',
                    'label' => 'Duração do código (segundos)',
                    'description' => 'Tempo de validade de cada código TOTP. Padrão RFC 6238: 30 segundos.',
                    'default' => 30,
                    'attributes' => ['min' => 15, 'max' => 120, 'step' => 5],
                    'depends_on' => [
                        'field' => '2fa_enabled',
                        'operator' => '===',
                        'value' => true,
                    ],
                ],
                [
                    'key' => 'window_periods',
                    'type' => 'number',
                    'label' => 'Períodos de tolerância',
                    'description' => 'Quantos períodos de tempo anteriores/futuros aceitar. 1 = tolerante, 2 = muito tolerante a desvio de relógio.',
                    'default' => 1,
                    'attributes' => ['min' => 0, 'max' => 3, 'step' => 1],
                    'depends_on' => [
                        'field' => '2fa_enabled',
                        'operator' => '===',
                        'value' => true,
                    ],
                ],
                [
                    'key' => 'max_attempts_per_minute',
                    'type' => 'number',
                    'label' => 'Tentativas por minuto',
                    'description' => 'Máximo de tentativas de código antes do bloqueio temporário.',
                    'default' => 5,
                    'attributes' => ['min' => 3, 'max' => 20, 'step' => 1],
                    'depends_on' => [
                        'field' => '2fa_enabled',
                        'operator' => '===',
                        'value' => true,
                    ],
                ],
                [
                    'key' => 'partial_login_timeout',
                    'type' => 'number',
                    'label' => 'Tempo para completar 2FA (minutos)',
                    'description' => 'Quanto tempo o usuário tem para digitar o código após informar a senha.',
                    'default' => 5,
                    'attributes' => ['min' => 1, 'max' => 30, 'step' => 1],
                    'depends_on' => [
                        'field' => '2fa_enabled',
                        'operator' => '===',
                        'value' => true,
                    ],
                ],
                [
                    'key' => 'qr_code_size',
                    'type' => 'number',
                    'label' => 'Tamanho do QR code (px)',
                    'description' => 'Largura/altura do QR code exibido no perfil.',
                    'default' => 200,
                    'attributes' => ['min' => 100, 'max' => 500, 'step' => 50],
                    'depends_on' => [
                        'field' => '2fa_enabled',
                        'operator' => '===',
                        'value' => true,
                    ],
                ],
                [
                    'key' => 'issuer',
                    'type' => 'text',
                    'label' => 'Nome no app autenticador',
                    'description' => 'Nome que aparece no Google Authenticator/Authy ao escanear o QR code.',
                    'default' => config('app.name', 'Lunar Base'),
                    'depends_on' => [
                        'field' => '2fa_enabled',
                        'operator' => '===',
                        'value' => true,
                    ],
                ],
            ],
        ],

        // ========== LEITURA ==========
        'reading' => [
            'title' => 'Leitura',
            'description' => 'Configurações de leitura',
            'icon' => 'glasses',
            'fields' => [
                [
                    'key' => 'excerpt_size',
                    'type' => 'number',
                    'label' => 'Tamanho do resumo',
                    'description' => 'Quantidade máxima de caracteres para resumos de posts e páginas',
                    'default' => 160,
                    'attributes' => ['min' => 50, 'max' => 300, 'step' => 10],
                ],
                [
                    'key' => 'words_count',
                    'type' => 'number',
                    'label' => 'Palavras por minuto de leitura',
                    'description' => 'Quantidade de palavras por minuto para o cálculo de tempo de leitura',
                    'default' => 200,
                    'attributes' => ['min' => 50, 'max' => 400, 'step' => 10],
                ],
                [
                    'key' => 'pagination_max_items',
                    'type' => 'number',
                    'label' => 'Itens por página (administração)',
                    'description' => 'Quantidade máxima de itens para paginação em listagens na administração',
                    'default' => 15,
                    'attributes' => ['min' => 5, 'max' => 50],
                ],
                [
                    'key' => 'media_pagination_max_items',
                    'type' => 'number',
                    'label' => 'Itens de mídia por página (administração)',
                    'description' => 'Quantidade máxima de itens para paginação de mídia na administração',
                    'default' => 24,
                    'attributes' => ['min' => 6, 'max' => 60, 'step' => 6],
                ],
                [
                    'key' => 'featured_posts_title',
                    'type' => 'text',
                    'label' => 'Título para posts na home',
                    'description' => 'Título para o bloco de posts destacados na home',
                    'default' => '',
                ],
                [
                    'key' => 'max_features_posts',
                    'type' => 'number',
                    'label' => 'Quantidade de posts na home',
                    'description' => 'Quantidade máxima de posts destacados na home',
                    'default' => 5,
                    'attributes' => ['min' => 1, 'max' => 10],
                ],
                [
                    'key' => 'posts_max_items',
                    'type' => 'number',
                    'label' => 'Posts por página no blog (frontend)',
                    'description' => 'Quantidade máxima de posts na paginação do blog',
                    'default' => 15,
                    'attributes' => ['min' => 5, 'max' => 50],
                ],
                [
                    'type' => 'subtitle',
                    'icon' => 'accessibility',
                    'label' => 'Acessibilidade'
                ],
                [
                    'type' => 'paragraph',
                    'text' => 'Ajuste o elemento que mostra o bloco de acessibilidade'
                ],
                [
                    'key' => 'position',
                    'type' => 'select',
                    'label' => 'Posição do elemento',
                    'description' => 'Local para exibir o bloco de acessibilidade.',
                    'default' => 'right-middle',
                    'options' => [
                        'right-middle' => 'No meio da tela, à direita',
                        'right-top' => 'No topo da tela, à direita',
                        'right-bottom' => 'No fundo da tela, à direita',
                        'left-middle' => 'No meio da tela, à esquerda',
                        'left-top' => 'No topo da tela, à esquerda',
                        'left-bottom' => 'No fundo da tela, à esquerda',
                    ]
                ],
                [
                    'key' => 'switch_themes',
                    'type' => 'switch',
                    'label' => 'Seletor de temas',
                    'description' => 'Exibir seletor para o usuário decidir pelo tema claro ou o escuro.',
                    'default' => false,
                    'active' => 'Mostrar',
                    'inactive' => 'Não mostrar',
                ],
                [
                    'key' => 'vlibras',
                    'type' => 'switch',
                    'label' => 'VLibras',
                    'description' => 'Plugin para ler textos em linguagem de sinais (Vlibras).',
                    'default' => false,
                    'active' => 'Ativar',
                    'inactive' => 'Não ativar',
                ],
                [
                    'key' => 'increase_text_size',
                    'type' => 'switch',
                    'label' => 'Aumentar tamanho do texto',
                    'description' => 'Exibir links para aumentar o tamanho do texto.',
                    'default' => false,
                    'active' => 'Ativar',
                    'inactive' => 'Não ativar',
                ],
                [
                    'key' => 'text_size_selector',
                    'type' => 'text',
                    'label' => 'Seletor CSS',
                    'description' => 'Seletor que define que elementos terão seu texto aumentado.',
                    'default' => '.post-content, .page-content',
                    'depends_on' => [
                        'field' => 'increase_text_size',
                        'operator' => '===',
                        'value' => true,
                    ]
                ],
                [
                    'key' => 'text_size_steps',
                    'type' => 'number',
                    'label' => 'Quantidade de passos (Variações)',
                    'description' => 'Quantidade máxima de cliques para aumentar o texto antes de retornar ao tamanho original.',
                    'default' => 2,
                    'attributes' => [
                        'min' => 1,
                        'max' => 5,
                        'step' => 1,
                    ],
                    'depends_on' => [
                        'field' => 'increase_text_size',
                        'operator' => '===',
                        'value' => true,
                    ]
                ],
                [
                    'key' => 'text_size_step_value',
                    'type' => 'number',
                    'label' => 'Valor de cada passo (Pixels)',
                    'description' => 'Quantidade de pixels (px) adicionada ao tamanho do texto a cada clique.',
                    'default' => 4,
                    'attributes' => [
                        'min' => 1,
                        'max' => 12,
                        'step' => 1,
                    ],
                    'depends_on' => [
                        'field' => 'increase_text_size',
                        'operator' => '===',
                        'value' => true,
                    ]
                ],
            ],
        ],

        // ========== EDITOR DE CONTEÚDO ==========
        'editor' => [
            'tab' => 'Editor',
            'title' => 'Editor de Conteúdo (Tiptap)',
            'description' => 'Controle de ferramentas visíveis na barra e paleta de cores',
            'icon' => 'pencil',
            'fields' => [
                [
                    'key' => 'toolbar_tools',
                    'type' => 'checkbox',
                    'label' => 'Elementos Ativos na Barra',
                    'description' => 'Desmarque para ocultar itens específicos da barra de ferramentas.',
                    'default' => [
                        'heading',
                        'bold',
                        'italic',
                        'strike',
                        'underline',
                        'code',
                        'text_color',
                        'highlight',
                        'link',
                        'bullet_list',
                        'ordered_list',
                        'blockquote',
                        'hr',
                        'spacer',
                        'indent',
                        'table',
                        'blocks',
                        'media_upload',
                        'media_library',
                        'history',
                        'zen_mode'
                    ],
                    'options' => [
                        'heading'       => 'Seletor de Texto / Títulos (H1, H2, H3)',
                        'bold'          => 'Negrito (B)',
                        'italic'        => 'Itálico (I)',
                        'strike'        => 'Tachado (S)',
                        'underline'     => 'Sublinhado (U)',
                        'code'          => 'Fonte de tamanho fixo',
                        'text_color'    => 'Cor da Fonte (A)',
                        'highlight'     => 'Cor de Fundo / Marca-texto',
                        'link'          => 'Inserir / Editar Link',
                        'bullet_list'   => 'Lista com Marcadores',
                        'ordered_list'  => 'Lista Numerada',
                        'blockquote'    => 'Citação (Blockquote)',
                        'hr'            => 'Linha Divisória (HR)',
                        'spacer'        => 'Espaçador vertical',
                        'indent'        => 'Recuo / Indentação',
                        'table'         => 'Tabelas',
                        'blocks'        => 'Menu Inserir Bloco (+ Bloco)',
                        'media_upload'  => 'Botão Direto de Upload de Imagem',
                        'media_library' => 'Botão Direto da Biblioteca de Mídia',
                        'history'       => 'Desfazer / Refazer (Undo / Redo)',
                        'zen_mode'      => 'Modo de escrita sem distrações'
                    ],
                ],
                [
                    'key' => 'group_inline_tools',
                    'type' => 'switch',
                    'label' => 'Agrupar comandos inline',
                    'description' => 'Se marcado, 5 botões são agrupados em um dropdown: negrito, itálico, rsicado, sublinhado e código.',
                    'default' => true,
                    'active' => 'Sim',
                    'inactive' => 'Não',
                ],
                [
                    'key' => 'compact_dropdowns',
                    'type' => 'switch',
                    'label' => 'Compactar dropdowns',
                    'description' => 'Essa opção pode diminuir um pouco o tamanho dos dropdowns, removendo a setinha.',
                    'default' => true,
                    'active' => 'Sim',
                    'inactive' => 'Não',
                ],
                [
                    'key' => 'sticky_toolbar',
                    'type' => 'switch',
                    'label' => 'Fixar barra de ferramentas ao rolar',
                    'description' => 'Mantém os botões de formatação visíveis no topo da tela durante a rolagem, facilitando a edição de textos longos.',
                    'default' => true,
                    'active' => 'Sim',
                    'inactive' => 'Não',
                ],
                [
                    'type' => 'subtitle',
                    'icon' => 'palette',
                    'label' => 'Paleta do Seletor de Cores',
                ],
                [
                    'type' => 'paragraph',
                    'text' => 'Configure as cores pré-definidas da identidade visual exibidas no seletor de cores.',
                ],
                [
                    'key' => 'color_palette',
                    'type' => 'textarea',
                    'label' => 'Cores Pré-definidas (Hexadecimal)',
                    'description' => 'Insira os códigos hexadecimais das cores da sua marca separados por vírgula.',
                    'default' => '#0f172a, #64748b, #ef4444, #f97316, #eab308, #fffd80, #22c55e, #3b82f6, #a855f7, #ec4899',
                ],
                [
                    'key' => 'allow_custom_color',
                    'type' => 'switch',
                    'label' => 'Permitir cor personalizada livre',
                    'description' => 'Exibe o seletor de cor livre além das cores pré-definidas da paleta.',
                    'default' => true,
                    'active' => 'Permitir',
                    'inactive' => 'Apenas pré-definidas',
                ],
                [
                    'key' => 'autosave_local',
                    'type' => 'switch',
                    'label' => 'Salvar o conteúdo no navegador',
                    'description' => 'Salva o conteúdo do editor em localStorage para restaurar em caso de perda de dados.',
                    'default' => true,
                    'active' => 'Sim',
                    'inactive' => 'Não',
                ],
            ],
        ],

        // ========== MÍDIA ==========
        'media' => [
            'title' => 'Mídia e Imagens',
            'description' => 'Controle de uploads, thumbnails e compressão',
            'icon' => 'image',
            'fields' => [
                [
                    'key' => 'media_thumbnail_width',
                    'type' => 'number',
                    'label' => 'Largura do thumbnail',
                    'description' => 'Largura máxima do thumbnail',
                    'default' => 300,
                    'attributes' => ['min' => 50, 'max' => 600, 'step' => 10],
                ],
                [
                    'key' => 'media_thumbnail_height',
                    'type' => 'number',
                    'label' => 'Altura do thumbnail',
                    'description' => 'Altura máxima do thumbnail',
                    'default' => 300,
                    'attributes' => ['min' => 50, 'max' => 600, 'step' => 10],
                ],
                [
                    'key' => 'media_crop_thumbnail',
                    'type' => 'switch',
                    'label' => 'Cortar imagem?',
                    'description' => 'Cortar imagem para corresponder ao tamanho',
                    'default' => true,
                ],
                [
                    'key' => 'media_crop_position',
                    'type' => 'select',
                    'label' => 'Posição do corte vertical',
                    'description' => 'Define qual parte da imagem será priorizada ao cortar',
                    'default' => 'center',
                    'options' => [
                        'top' => 'Parte superior',
                        'center' => 'Centro (recomendado)',
                        'bottom' => 'Parte inferior',
                    ],
                    'depends_on' => [
                        'field' => 'media_crop_thumbnail',
                        'operator' => '===',
                        'value' => true,
                    ],
                ],
                [
                    'key' => 'media_quality',
                    'type' => 'number',
                    'label' => 'Qualidade das imagens',
                    'description' => 'Qualidade de compressão (1-100)',
                    'default' => 80,
                    'attributes' => ['min' => 1, 'max' => 100, 'step' => 1],
                ],
                [
                    'key' => 'media_auto_compress',
                    'type' => 'switch',
                    'label' => 'Compressão automática',
                    'description' => 'Comprimir imagens automaticamente no upload',
                    'default' => true,
                ],
                [
                    'key' => 'media_formats',
                    'type' => 'radio',
                    'label' => 'Formato preferido',
                    'description' => 'Formato padrão para uploads',
                    'default' => 'webp',
                    'options' => [
                        'jpeg' => 'JPEG',
                        'png' => 'PNG',
                        'webp' => 'WebP',
                    ],
                ],
            ],
        ],

        // ========== SOCIAL ==========
        'social' => [
            'tab' => 'Redes sociais',
            'title' => 'Redes Sociais',
            'description' => 'Links e comportamento de compartilhamento',
            'icon' => 'messages-square',
            'fields' => [
                [
                    'key' => 'facebook_url',
                    'type' => 'url',
                    'label' => 'Facebook',
                    'description' => 'URL da página do Facebook',
                    'default' => '',
                ],
                [
                    'key' => 'instagram_url',
                    'type' => 'url',
                    'label' => 'Instagram',
                    'description' => 'URL do perfil do Instagram',
                    'default' => '',
                ],
                [
                    'key' => 'youtube_url',
                    'type' => 'url',
                    'label' => 'Youtube',
                    'description' => 'URL do perfil do Youtube',
                    'default' => '',
                ],
                [
                    'key' => 'tiktok_url',
                    'type' => 'url',
                    'label' => 'TikTok',
                    'description' => 'URL do perfil do TikTok',
                    'default' => '',
                ],
            ],
        ],

        // ========== E-MAIL ==========
        'mail' => [
            'tab' => 'SMTP',
            'title' => 'Configurações de E-mail',
            'description' => 'Remetente e configurações para envio de emails via SMTP',
            'icon' => 'mail',
            'fields' => [
                [
                    'key' => 'mail_from_address',
                    'type' => 'email',
                    'label' => 'E-mail de envio',
                    'description' => 'E-mail que aparece como remetente',
                    'default' => '',
                ],
                [
                    'key' => 'mail_from_name',
                    'type' => 'text',
                    'label' => 'Nome do remetente',
                    'description' => 'Nome que aparece como remetente',
                    'default' => '',
                ],
                [
                    'key' => 'mail_host',
                    'type' => 'text',
                    'label' => 'Servidor SMTP',
                    'description' => 'Ex: smtp.gmail.com, smtp.mailgun.org',
                    'default' => '',
                ],
                [
                    'key' => 'mail_port',
                    'type' => 'number',
                    'label' => 'Porta SMTP',
                    'description' => 'Ex: 587 (TLS), 465 (SSL)',
                    'default' => 587,
                ],
                [
                    'key' => 'mail_encryption',
                    'type' => 'select',
                    'label' => 'Criptografia',
                    'description' => 'Protocolo de segurança',
                    'default' => 'tls',
                    'options' => [
                        'tls' => 'TLS',
                        'ssl' => 'SSL',
                        '' => 'Nenhuma',
                    ],
                ],
                [
                    'key' => 'mail_username',
                    'type' => 'text',
                    'label' => 'Usuário SMTP',
                    'description' => 'Geralmente é o próprio e-mail',
                    'default' => '',
                ],
                [
                    'key' => 'mail_password',
                    'type' => 'password',
                    'label' => 'Senha SMTP',
                    'description' => 'Senha ou app password do servidor de email',
                    'default' => '',
                ],
            ],
        ],
        'multisite' => [
            'tab' => 'Domínios',
            'title' => 'Multi-Site / Domínios',
            'description' => 'Mapeamento de domínios adicionais para namespaces do sistema',
            'icon' => 'globe',
            'fields' => [
                [
                    'key' => 'extra_domains',
                    'type' => 'repeater',
                    // 'label' => 'Domínios e Subdomínios Mapeados',
                    'description' => 'Adicione os domínios que apontam para namespaces específicos',
                    'default' => [],
                    'fields' => [
                        [
                            'key' => 'domain',
                            'type' => 'text',
                            'label' => 'Domínio',
                            'placeholder' => 'ex: parceiros.lunarapps.com.br',
                        ],
                        [
                            'key' => 'namespace',
                            'type' => 'text',
                            'label' => 'Namespace do Conteúdo',
                            'placeholder' => 'ex: parceiros',
                        ],
                    ],
                ],
            ],
        ],
    ],
];
