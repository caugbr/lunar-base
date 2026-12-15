# Lunar Base

O **Lunar Base** é um Starter Kit híbrido para **Laravel 12**, projetado como um CMS modular, extensível e pronto para produção. Ele une a liberdade arquitetural do ecossistema Laravel à conveniência de um painel administrativo completo com editor em blocos, temas, plugins, API Headless e ferramentas avançadas de extensibilidade.

<p align="center">
  <img src="https://img.shields.io/badge/PHP-8.3+-777BB4?logo=php&logoColor=white" alt="PHP">
  <img src="https://img.shields.io/badge/Laravel-12.x-FF2D20?logo=laravel&logoColor=white" alt="Laravel">
  <img src="https://img.shields.io/badge/Editor-Vue%203%20%2B%20Tiptap-4FC08D?logo=vue.js&logoColor=white" alt="Vue 3 + Tiptap">
  <img src="https://img.shields.io/badge/License-MIT-green.svg" alt="License">
</p>

---

## Sumário

- [Ecossistema de Temas e Plugins (Addons)](#ecossistema-de-temas-e-plugins-addons)
- [Gestão de Conteúdo, Editor e Mídia](#gestão-de-conteúdo-editor-e-mídia)
- [Roteamento, Multidomínio, SEO e API Headless](#roteamento-multidomínio-seo-e-api-headless)
- [Segurança, Controle de Acesso (RBAC) e Auditoria](#segurança-controle-de-acesso-rbac-e-auditoria)
- [Guia de Extensibilidade para Desenvolvedores](#guia-de-extensibilidade-para-desenvolvedores)
- [Ferramentas CLI (Artisan)](#ferramentas-cli-artisan)
- [Módulos do Painel Administrativo](#módulos-do-painel-administrativo)
- [Atualização do Core (Self-Updater)](#atualização-do-core-self-updater)
- [Licença](#licença)

---

## Ecossistema de Temas e Plugins (Addons)

O Lunar Base gerencia complementos de forma desacoplada através do repositório oficial `caugbr/lunar-base-addons` (configurável via `GIT_ADDONS_REPO` no `.env`), atuando como marketplace nativo:

* **Marketplace e Gestão em Lote:** baixe, atualize (com comparativo de versão local vs. remota e visualização de changelog) e remova múltiplos plugins/temas inativos em lote (preservando addons locais que não pertencem ao catálogo).
* **Rollback Opcional de Banco:** ao excluir um plugin com migrations, o administrador pode optar pelo rollback automático das tabelas do plugin.
* **Gestor de Dependências (Plugins + Composer):** o `AddonDependencyService` e o middleware `CheckAddonDependencies` monitoram continuamente dependências declaradas em temas ativos, plugins ativos e `config/addons.php` (`addons.required`), validando:
  * **Plugins requeridos:** exibe atalhos diretos para ativação ou download pelo marketplace;
  * **Pacotes Composer:** valida instalação e versão via `Composer\InstalledVersions` / `Semver`, bloqueando a ativação de plugins incompatíveis e gerando o comando `composer require` consolidado.
* **Live Preview de Temas:** pré-visualize temas em tempo real via iframe diretamente no painel administrativo (validado por `Sec-Fetch-Dest` e `referer`) antes de ativá-los publicamente.
* **Asset Pipeline Isolado:** links simbólicos (`public/plugins/{slug}` e `public/themes/{slug}`) são criados e removidos automaticamente na ativação/desativação, com fallback automático por cópia em servidores que bloqueiam symlinks e limpeza compatível com Windows e Linux.
* **Auto-descoberta e Ajuda Contextual:**
  * Plugins ativos têm `routes.php` (admin), `routes-public.php` (público), `database/migrations`, `helper.php` / `Helpers/*.php` e `HelperFunctions/*.php` carregados automaticamente;
  * Views de ajuda em `resources/help-views` são registradas para **todos** os plugins instalados (mesmo inativos) para consulta na admin;
  * Plugins removidos fisicamente do disco são detectados, desativados com segurança e têm seus links limpos com aviso na admin.
* **Sistema de Tags:** categorização e filtragem de plugins e temas via `plugin.json` / `theme.json`.

---

## Gestão de Conteúdo, Editor e Mídia

* **Editor Visual em Blocos (Vue 3 + Tiptap):**
  * Armazenamento dual em Árvore JSON (`content_json`) + HTML higienizado (`content`);
  * **Auto-save local** (`editor-autosave.js`, configurável via `editor.autosave_local`) e alerta contra saída acidental com alterações pendentes (`form.warn-changes`);
  * Modo escrita sem distrações (maximizar editor), toolbar configurável via settings (paleta de cores, `toolbarTop` fixa no scroll, compactação de dropdowns e `minHeight`);
  * Blocos ricos nativos (*Citação em destaque*, *Mídia e Texto*, *Capa/Banner*, *Espaçador vertical*), modal de mídia integrado e retrocompatibilidade com conversão de conteúdo legado do TinyMCE;
  * **Bloco resiliente:** conteúdos que utilizam blocos de plugins desativados não quebram o editor e podem apontar para o plugin responsável via `EditorManager::editorBlocksMap()`.
* **Páginas, Posts e CPTs:**
  * **Páginas:** suporte a hierarquia (`parent_id`), templates (`config/pageTemplates.php`), namespaces por domínio, galeria de mídia polimórfica e metadados dinâmicos (`HasMeta`);
  * **Posts:** agendamento por data (`published_at`), destaques (`featured`), fixados (`sticky`), cálculo automático de tempo de leitura (`reading_time`), geração de resumo sem shortcodes (`stripShortcodes`) e `PostMeta` com scopes de consulta (`byMeta`, `byMetaWhere`, `orderByMeta`);
  * **Lixeira completa:** Soft Delete com abas de contagem, restauração individual, exclusão definitiva (`purge`) e esvaziamento em lote;
  * **Isolamento por autoria:** permissões `manage-own-posts`, `manage-own-pages` e `manage-own-media` restringem listagens, lixeira, edição e exclusão ao próprio autor (`scopeForCurrentUser`, `canBeManagedBy`).
* **Colaboração em Tempo Real (Content Lock + Heartbeat):**
  * Bloqueio de edição concorrente via cache (TTL de 60s renovado automaticamente pelo Heartbeat com sensor de inatividade), com suporte a tomada de controle (*Take Over*);
  * Renovação automática do token **CSRF** nos formulários ativos e suporte a **Interim Login** (reconexão sem sair da tela nem perder o trabalho em caso de sessão expirada).
* **Motor de Mídia e Imagens (`ImageHelper` & `ImageProcessor`):**
  * Compressão automática em WebP/JPEG/PNG com limite de largura de 2000px no original;
  * Suporte nativo a **SVG** (extração de dimensões via `viewBox` sem compressão destrutiva);
  * **Ponto Focal (`focal_x` / `focal_y`):** recorte inteligente e regeneração automática de variantes em cache (`thumb`, `large` e tamanhos customizados) ao atualizar o foco;
  * Rastreio de vínculos (indica se a mídia está órfã, em galeria ou como thumbnail de post/página);
  * Helpers adicionais: `addImageSize()` para registrar novos tamanhos em runtime e `saveBase64Image()`.
* **Importação e Exportação JSON:** migração de publicações, taxonomias, termos e relacionamentos via `ContentExportService` e `ContentImportService` com estratégias de conflito (`skip`, `overwrite`, `draft`).

---

## Roteamento, Multidomínio, SEO e API Headless

* **Orquestrador de Rotas Dinâmicas:** URLs limpas com prefixos configuráveis (`navigation.pages_base`, `posts_base`, `blog_base`) e injeção de rotas em runtime via `DynamicRoutes::register()`.
* **Multidomínio e Namespaces:** segmentação de páginas e menus por domínio ou subdomínio (`multisite.extra_domains`) com helpers dedicados (`currentSiteData()`, `currentSiteDomain()`, `currentNamespace()`, `isSiteNamespace()`, `siteDomains()`, `isExtraDomain()`).
* **Busca Unificada (`SearchController`):** pesquisa global multi-entidade baseada nos `PublicationTypes` registrados, configurável via settings (`navigation.searchable_types`) ou `?types=`, com componente pronto `<x-search />`.
* **SEO Resolver & Meta Robots:**
  * `SeoResolver` resolve automaticamente título, descrição, URL canônica, tipo (`website`/`article`) e imagem OpenGraph (`large_url` / `thumb_url` / `site_thumbnail`) a partir da entidade resolvida na rota;
  * Controle de diretivas `robots` (`index` / `follow`) globais e por publicação (`<x-set-robots>`, `<x-print-robots>`).
* **API REST Headless (`ApiRegistry` & `GenericApiController`):**
  * `GET /api/v1/site` — metadados globais e menu formatado;
  * `GET /api/v1/resolve?path=/...` — resolve URLs de páginas, posts e rotas dinâmicas de plugins para SPAs (Vue/Nuxt);
  * `GET /api/v1/{entity}` e `GET /api/v1/{entity}/{key}` — endpoints genéricos paginados com busca (`?search=`), *eager loading* e schemas declarativos. Suporta nativamente `posts`, `pages` e `taxonomies`, podendo ser expandido por plugins.

---

## Segurança, Controle de Acesso (RBAC) e Auditoria

* **RBAC Dinâmico & Múltiplos Papéis:**
  * Papéis e permissões integrados aos Gates do Laravel (`@permission(...)`, `@isRole(...)`, middlewares `CheckPermission` e `CheckRole`);
  * Suporte configurável a múltiplos papéis por usuário (`general.multiple_roles`, `general.default_role`), com prioridade de papel e **Role Switcher** nativo no cabeçalho da admin para alternar o papel ativo na sessão sem alterar o banco;
  * Parser de menu com suporte a lógica `OR` (vírgula), negação (`!permissao`) e `callback` customizado;
  * Ocultação de itens de menu (`hideMenuItems`) e grupos de configurações (`hideConfigGroups`) por papel via `hiddenForRole()`.
* **2FA Híbrido e Obrigatório (`EnforceTwoFactorRequired`):**
  * Autenticação em duas etapas via app autenticador (TOTP / QR Code SVG) ou OTP temporário por e-mail, protegida por `TwoFactorRateLimiter`;
  * Opção de **2FA obrigatório** imediato ou após *X* logins de carência (*grace logins*), bloqueando o painel até a configuração;
  * Desativação administrativa de 2FA (`TwoFactorManagementController`).
* **Proteção de Autenticação e Sessão:**
  * Integração nativa com **Cloudflare Turnstile** no login;
  * Verificação de e-mail configurável (`MustVerifyEmail`), recuperação de senha via e-mail (`ForgotPasswordController`) e middleware `NoCache` para evitar reuso de tokens em cache (erro 419).
* **Trilha de Auditoria (`AdminLog` / `logAdmin()`):** registro automático de ações com usuário, IP, User-Agent, referrer e diff de configurações alteradas (mascarando campos do tipo `password`).
* **Avisos Administrativos Persistentes (`AdminNotice`):** comunicados segmentados (`all`, `roles`, `users`), com ícone/cor customizáveis, data de expiração, texto de fechamento, reset de visualizações e pré-preenchimento via URL (`target_type`, `target`).

---

## Guia de Extensibilidade para Desenvolvedores

### 1. Barramento de Hooks (PHP & Blade)

```php
// PHP Actions & Filters (ex: no ServiceProvider de um plugin)
addAction('init', function () {
    // Executado quando sessão e Auth já estão disponíveis
});

addFilter('shortcodes_rendered', function (string $html) {
    return $html;
});

// Filtro de proteção antes de remover um plugin/tema
addFilter('should_remove_plugin', function (bool $canRemove, string $folderName) {
    return $folderName !== 'CorePlugin';
});
```

```blade
{{-- Template Hooks em views Blade --}}
<x-hook name="admin.post_properties" :params="['post' => $post]" />
```

```php
// Registrando conteúdo em um Template Hook
\App\Support\HookManager::register('admin.post_properties', function ($params) {
    return view('meu-plugin::fields', $params)->render();
}, 'MeuPlugin');
```

**Ciclo de vida automático de Publicações (`PublicationTypes::bootHooks`):**
Todo tipo registrado dispara automaticamente filters (podem modificar dados ou cancelar a operação retornando `false`) e actions no Eloquent:
* Genéricos: `publication_creating`, `publication_created`, `publication_updating`, `publication_updated`, `publication_saving`, `publication_saved`, `publication_deleting`, `publication_deleted`.
* Específicos por tipo: `{type}_creating`, `{type}_created`, `{type}_updating`, `{type}_updated`, `{type}_saving`, `{type}_saved`, `{type}_deleting`, `{type}_deleted`.

**Ciclo de vida de Addons:**
`plugin_activation`, `plugin_deactivation`, `plugin_activated`, `plugin_deactivated`, `plugin_removed`, `should_remove_plugin`, `plugin_helpers`, `theme_activation`, `themes_deactivation`, `theme_removed`, `should_remove_theme`.

---

### 2. Publication Types & API Registry

```php
use App\Support\PublicationTypes;
use App\Support\ApiRegistry;

// Registra um novo tipo para busca, exportação JSON, taxonomias e hooks Eloquent
PublicationTypes::register('course', [
    'label'         => 'Cursos',
    'model'         => \Plugins\Courses\Models\Course::class,
    'relations'     => ['terms'],
    'search_fields' => ['title', 'description'],
    'title_field'   => 'title',
]);

// Expõe a entidade automaticamente em GET /api/v1/courses e GET /api/v1/courses/{slug}
ApiRegistry::register('courses', [
    'model'      => \Plugins\Courses\Models\Course::class,
    'key_column' => 'slug',
    'searchable' => ['title'],
    'schema'     => [
        'id'    => 'id',
        'title' => 'title',
        'slug'  => 'slug',
    ],
]);
```

---

### 3. Menu Administrativo, Badges e Dashboard

```php
use App\Support\AdminMenu;
use App\Support\Dashboard;

// Injeta seção, item ou subitem relativo no menu lateral
AdminMenu::add([
    'label'      => 'Cursos',
    'icon'       => 'graduation-cap',
    'route'      => 'admin.courses.index',
    'permission' => 'manage-courses',
], afterLabel: 'Páginas');

AdminMenu::addSubItem('Ferramentas', [
    'label' => 'Meu Utilitário',
    'route' => 'admin.meu-plugin.tool',
]);

// Adiciona contador visual no menu
setMenuBadge('Cursos', 3, 'Novas matrículas');

// Adiciona widget ao Dashboard
Dashboard::add('courses-summary', [
    'title'      => 'Resumo de Cursos',
    'icon'       => 'book-open',
    'controller' => 'Plugins\\Courses\\Http\\Controllers\\WidgetController@summary',
    'span'       => 2,
    'priority'   => 10,
    'permission' => 'manage-courses',
]);
```

---

### 4. Settings, Options, Roles e Assets

```php
use App\Support\Settings;

// Novo grupo e campo (suporta text, textarea, switch, select, image, password, repeater, etc.)
Settings::addGroup('courses', [
    'title' => 'Cursos',
    'icon'  => 'graduation-cap',
]);

Settings::add([
    'key'     => 'enable_certificates',
    'label'   => 'Emitir certificados',
    'type'    => 'switch',
    'default' => true,
], 'courses');

// Options internas fora da tela de settings
setOption('meu_plugin_cache', ['ok' => true]);
$val = getOption('meu_plugin_cache');

// Roles e Permissões dinâmicas
addPermission('manage-courses', 'Gerenciar cursos', 'cursos');
addRole('instructor', 'Instrutor', 'Gerencia seus cursos', ['manage-courses'], '#3b82f6', priority: 40);

// Enfileiramento de Assets (com controle de duplicidade)
addStyle('meu-plugin-css', asset('plugins/meu-plugin/css/app.css'), version: '1.0.0');
addScript('meu-plugin-js', asset('plugins/meu-plugin/js/app.js'), inFooter: true, defer: true);
```

---

### 5. Shortcodes, RenderManager, Editor e Utilitários

```php
use App\Helpers\ContentHelper;
use App\Services\EditorManager;
use App\Support\RenderManager;

// Shortcode com metadados e atributos documentados na tela de Referências
ContentHelper::registerShortcode(
    tag: 'alert',
    callback: fn($attr, $content) => view('meu-plugin::shortcodes.alert', compact('attr', 'content'))->render(),
    description: 'Exibe uma caixa de destaque.',
    example: '[alert type="info"]Mensagem[/alert]',
    attributes: [
        'type' => ['label' => 'Tipo', 'type' => 'text', 'default' => 'info'],
    ]
);

// Scripts/estilos extras no editor em blocos
EditorManager::registerScript(asset('plugins/meu-plugin/js/editor-block.js'));

// Bloco renderizável via <x-render name="meu_bloco" />
RenderManager::register('meu_bloco', fn($params) => '<div>...</div>');

// Geração de QR Code em SVG ou arquivo no Storage
$svg = qrCodeSvg('https://lunar.example');
$path = saveQrCodeSvg('https://lunar.example', 'qrcodes');
```

**Outros helpers e recursos nativos disponíveis:**
* **AddonHelper:** `activePlugins()`, `activeTheme()`, `isPluginActive()`, `isThemeActive()`, `isAddonActive()`, `addonInfo()`, `allPluginsManifests()`.
* **ImageHelper:** `uploadImage()`, `deleteImage()`, `getImage()`, `addImageSize()`, `saveBase64Image()`.
* **EmbedService:** suporte oEmbed com cache de 30 dias via `[embed]` (YouTube, Vimeo, Spotify, SoundCloud, Google Maps, GitHub Gist).
* **Componentes UI e JS:** Alpine.js e Chart.js embarcados (`<x-chart>`), sistema global `Dialog` (`dialog.js` e atributo `data-confirm`), Toasts configuráveis, `<x-editor>`, `<x-image-field>`, `<x-media.grid-modal>`, `<x-input-color>`, `<x-html-editor>`, `<x-password-field>`, `<x-modal>` e `<x-render>`.
* **SMTP Dinâmico:** configurado em runtime pelo `MailConfigServiceProvider` a partir das settings de e-mail.
* **Tradução de Configs:** `ConfigTranslator` com separação entre regras do core (`config/coreTranslatable.php`) e do projeto (`config/translatable.php`).

---

## Ferramentas CLI (Artisan)

```bash
# Geração estruturada de complementos (inclui seleção interativa de tags)
php artisan plugin:create {nome}
php artisan theme:create {nome}

# Gestão de links simbólicos e tags de manifesto
php artisan plugin:link {nome} [--force] [--unlink]
php artisan theme:link {nome} [--force] [--unlink]
php artisan plugin:edit-tags [plugin]
php artisan theme:edit-tags [theme]

# Varredura de Hooks e Utilitários
php artisan hooks:scan             # Compila hooks Blade (<x-hook>) e PHP para bootstrap/cache/hooks.php
php artisan config:lang {locale}   # Extrai termos configuráveis para /lang/{locale}.json
php artisan user:quick-create {name} {email} {password} [role]
php artisan migrate:fake [--path=] # Marca migrations existentes como executadas sem rodá-las
php artisan tutorials:update       # Atualiza valores dinâmicos em tutoriais HTML estáticos
```

---

## Módulos do Painel Administrativo

| Módulo | Descrição |
| :--- | :--- |
| **Dashboard** | Métricas gerais do sistema e widgets extensíveis via API (`Dashboard`). |
| **Páginas** | Gerenciador de páginas com hierarquia, templates, metadados, namespaces e lixeira. |
| **Posts** | Artigos do blog, agendamentos, destaques, fixados, `PostMeta` e lixeira. |
| **Mídia** | Biblioteca de uploads com ponto focal, variantes responsivas, SVG e rastreio de vínculos. |
| **Taxonomias** | Categorias, tags e taxonomias personalizadas (hierárquicas ou únicas, globais ou por CPT). |
| **Usuários** | Contas, múltiplos papéis, alternância de papel ativo, isolamento de autoria e 2FA. |
| **Avisos** | Comunicados persistentes segmentados por role ou usuário, com personalização visual. |
| **Plugins** | Gerenciamento local, tags, rollback de migrations e Marketplace integrado. |
| **Temas** | Galeria com Live Preview em iframe, tags e ativação com 1 clique. |
| **Configurações** | Central declarativa com abas, upload de imagens, senhas criptografadas, repeaters, SMTP e multisite. |
| **Ferramentas** | Exportação e importação em JSON e cards extensíveis adicionados por plugins. |
| **Referências** | Guia interno sincronizável: Template Hooks, PHP Hooks, Shortcodes, Permissões e Logs de Auditoria. |
| **Atualização do Core** | Verificação de releases no GitHub, leitura do changelog da série e atualização com 1 clique. |

---

## Atualização do Core (Self-Updater)

O `CoreUpdateService` (configurável via `GIT_SYSTEM_REPO`) automatiza o ciclo de atualização pelo painel:

1. Consulta a release mais recente no GitHub e exibe todas as entradas da série `MAJOR.MINOR.*` do `CHANGELOG.md`;
2. Realiza backup automático de `database/database.sqlite` (quando aplicável);
3. Atualiza os diretórios do Core (`app/`, `routes/`, `resources/`, `database/`, `lang/`, `bootstrap/app.php` e `bootstrap/providers.php`);
4. Preserva arquivos `config/` customizados do cliente, sobrescrevendo apenas a lista de configurações estruturais do Core (`settings.php`, `rolesPermissions.php`, `addons.php`, `coreTranslatable.php`, `tutorials.php`, `defaultUsers.php`);
5. Detecta alterações no `composer.lock` e executa `composer install --no-dev` automaticamente (com suporte a `usecomposer.sh` e alerta caso `exec()` esteja desabilitado), rodando `migrate` e `optimize:clear` ao final.

---

## Licença

Desenvolvido por **Cau Guanabara** ([cauguanabar.com.br](https://cauguanabar.com.br)).
Distribuído sob a licença **MIT** ([mit-license.org](https://mit-license.org/)).
