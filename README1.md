# Lunar Base

O Lunar Base é um Starter Kit híbrido para Laravel 12, projetado como um CMS modular, extensível e pronto para produção. Une a flexibilidade de desenvolvimento do ecossistema Laravel à conveniência de um painel administrativo com temas, plugins e edição visual.

<p align="center">
  <img src="https://img.shields.io/badge/PHP-8.3+-777BB4?logo=php&logoColor=white" alt="PHP">
  <img src="https://img.shields.io/badge/Laravel-12.x-FF2D20?logo=laravel&logoColor=white" alt="Laravel">
  <img src="https://img.shields.io/badge/License-MIT-green.svg" alt="License">
</p>

---

## Ecossistema de Temas e Plugins (Addons)

O Lunar Base gerencia complementos de forma desacoplada por meio de repositórios GitHub configuráveis via `.env` (`GIT_ADDONS_REPO` — padrão `caugbr/lunar-base-addons`), funcionando como marketplace nativo:

* **Instalação e Atualização em 1 Clique:** Baixe, atualize e gerencie complementos direto pelo painel, com exibição do changelog das novas versões.
* **Gestor de Dependências Automático:** Detecta extensões exigidas por temas ou plugins com atalhos para download e ativação imediata, além de validar pacotes do Composer declarados no manifesto via `AddonDependencyService` e `<x-plugin-dependencies>`.
* **Catálogo com Tags e Busca:** Filtros por tags e busca rápida na listagem de plugins e temas.
* **Live Preview de Temas:** Teste temas visuais em tempo real via iframe antes de ativá-los publicamente.
* **Asset Pipeline Isolado e Remoção Limpa:** Links simbólicos automáticos (`public/plugins/` e `public/themes/`) gerenciados na ativação/desativação, limpeza de links órfãos e opção de remover tabelas de plugins do banco ao excluir (individualmente ou em lote).

---

## Principais Funcionalidades

### Gestão de Conteúdo, Editor e Colaboração

* **Páginas, Posts e CPTs:** Gestão de conteúdo estruturado, rascunhos, agendamento de publicações, Lixeira (*Trash*) e taxonomias hierárquicas ou simples.
* **Editor em Blocos (Tiptap / Vue 3):** Edição moderna baseada em árvore JSON + HTML com barra de ferramentas e paleta de cores configuráveis, modo maximizado sem distrações, toolbar fixa opcional (`toolbarTop`), **autosave local** (`editor-autosave.js`) e bloco de fallback seguro para conteúdos de plugins desativados.
* **Bloqueio de Concorrência & Sessão Resiliente:** Proteção em tempo real via Heartbeat API (`ContentLock` com suporte a *Take Over*), sensor de inatividade, atualização automática de token CSRF nos formulários (prevenindo erros `419`) e *Interim Login* para reconexão sem sair da página.
* **Motor de Imagens Avançado:** Upload com compressão automática (WebP/JPEG), recorte inteligente centrado em Ponto Focal (*Focal Point*), registro dinâmico de tamanhos (`addImageSize`) e modal unificado de mídia (`<x-media.grid-modal>`, `<x-image-field>`).
* **SEO & Busca Pública:** Controle nativo de indexação por buscadores (`meta robots` via `<x-set-robots>` e `<x-print-robots>`) e componente `<x-search />` integrado aos campos indexáveis de `PublicationTypes`.
* **Shortcodes, Embeds e Migração:** Suporte nativo a `[embed]`, `[script]`, `[style]`, `[link]`, shortcodes customizados com filtro `shortcodes_rendered`, além de importação e exportação completa de conteúdos, taxonomias e vínculos via JSON.

### Roteamento e Multidomínio

* **Orquestrador de Rotas Dinâmicas:** URLs limpas com bases personalizáveis (`/blog`, `/pagina`, `/taxonomia`) e suporte a rotas injetadas dinamicamente em tempo de execução.
* **Suporte a Múltiplos Domínios e Namespaces:** Segmentação de páginas e menus por domínio ou subdomínio configurado nas settings.
* **Headless Ready (Resolve API):** Endpoint universal (`/api/v1/resolve?path=...`) capaz de resolver páginas, posts e rotas de plugins para consumo em SPAs (Nuxt/Vue), além de REST API *readonly* para conteúdos públicos.

### Extensibilidade para Desenvolvedores

* **Barramento Completo de Hooks:**
  * **PHP Actions & Filters:** `addAction()`, `doAction()`, `addFilter()`, `applyFilters()` e action global `init` com sessão e `Auth` disponíveis.
  * **Ciclo de Vida de Addons:** Hooks nativos para plugins e temas (`plugin_activation`, `plugin_deactivation`, `plugin_removed`, `should_remove_plugin` e equivalentes para temas).
  * **Template Hooks:** Injeção e substituição de blocos no Blade com `<x-hook name="..." />`.
  * **Hooks Scanner CLI:** Varredura estática de hooks PHP e Blade com compilação de cache em `bootstrap/cache/hooks.php`.
* **Biblioteca de Componentes Blade (`<x-form.*>` e UI):** Suíte padronizada para formulários administrativos (`text`, `textarea` com mini-editor HTML, `select` com criação inline, `checkbox`, `radio`, `switch`, `range`, `color`, `date`, `password` com medidor de força, `upload` com *drag-and-drop*, prevenção de duplo clique e `warn-changes` imune a `:autofill`), além de `<x-modal>`, `Dialog` e `Toasts`.
* **Publication Types API:** Registre novos tipos de conteúdo (cursos, produtos, portfólios) com geração automática de hooks Eloquent (`BootHooks`), barreiras via filtros e campos de busca.
* **Settings & Options API:** Interface declarativa para criar campos (`switches`, cores, `repeaters`, `selects`) persistidos com suporte a tipagem e criptografia nativa.
* **AssetManager & Auto-Helpers:** Enfileiramento ordenado sem repetição (`addStyle`, `addScript`, `addInlineStyle`, `addInlineScript`) e carregamento automático de arquivos em `/HelperFunctions` nos plugins ativos.

### Segurança, Acesso & Comunicação

* **Controle de Acesso (RBAC):** Suporte a múltiplos papéis (*roles*) por usuário (incluindo `guest`), permissões granulares integradas aos Gates do Laravel (`@permission`, `@isRole`), isolamento de autoria (`manage-own-*` em posts, páginas e mídia) e regras avançadas no menu (`!negação`, lógica `OR` e *callbacks*).
* **2FA Híbrido:** Autenticação em duas etapas via aplicativo autenticador (TOTP) ou código temporário por e-mail (OTP), com limitador de tentativas (*Rate Limiter*).
* **Trilha de Auditoria (Admin Logs):** Registro automático de ações sensíveis (criação, edição, exclusão, acessos com IP e User-Agent).
* **Proteção contra Bots:** Suporte integrado ao Cloudflare Turnstile na tela de autenticação.
* **Avisos Administrativos Persistentes:** Comunicados segmentados por papel (*role*) ou usuário, com personalização visual (cor, ícone e texto de fechamento), reset de visualizações e pré-preenchimento de destinatários via URL (`target_type` e `target`).

---

## Instalação Rápida

```bash
composer install
cp .env.example .env
php artisan key:generate
```

Configure o banco de dados e, se desejar apontar para repositórios próprios de núcleo e addons, defina no `.env`:

```env
GIT_SYSTEM_REPO=seu-usuario/lunar-base
GIT_ADDONS_REPO=seu-usuario/lunar-base-addons
```

Em seguida, execute as migrations:

```bash
php artisan migrate
```

---

## Ferramentas CLI (Artisan)

O Lunar Base traz geradores e utilitários específicos para acelerar o desenvolvimento de extensões:

```bash
# Criação estruturada de complementos
php artisan plugin:create {nome}
php artisan theme:create {nome}

# Gestão de links simbólicos e tags
php artisan plugin:link {nome}     # Aceita --unlink para remover o link
php artisan theme:link {nome}      # Aceita --unlink para remover o link
php artisan plugin:edit-tags
php artisan theme:edit-tags

# Varredura de Hooks e Utilitários
php artisan hooks:scan             # Compila todos os hooks Blade e PHP para cache
php artisan config:lang {locale}   # Extrai termos configuráveis para JSON em /lang
php artisan user:quick-create      # Criação rápida de usuários pelo terminal
php artisan migrate:fake           # Marca migrations como executadas sem rodá-las
```

---

## Módulos do Painel Administrativo

| Módulo | Descrição |
| :--- | :--- |
| **Dashboard** | Métricas gerais do sistema e suporte a widgets adicionados via API. |
| **Páginas** | Gerenciador de páginas estáticas, dinâmicas, com namespace, lixeira e meta robots. |
| **Posts** | Artigos do blog, agendamentos, autores, destaques fixados e lixeira. |
| **Mídia** | Biblioteca de uploads, ponto focal, gerenciamento de variantes e controle por autoria. |
| **Taxonomias** | Categorias, tags e taxonomias personalizadas (hierárquicas ou simples, por tipo). |
| **Usuários** | Contas, múltiplos papéis (*roles*), permissões granulares e gestão de 2FA. |
| **Avisos** | Comunicados persistentes personalizáveis e direcionados no topo da administração. |
| **Plugins** | Gerenciamento local, dependências e catálogo de instalação direta via Marketplace. |
| **Temas** | Galeria de temas com preview interativo, filtros por tag e ativação com 1 clique. |
| **Configurações** | Central declarativa de opções visuais, editor, leitura, e-mail SMTP e multidomínio. |
| **Ferramentas** | Importação e exportação de dados em lote no formato JSON. |
| **Referências** | Guia interno de auditoria: Template Hooks e PHP Hooks (sincronizáveis), Shortcodes, Permissões e Logs. |
| **Atualização do Core** | Verificação de releases, leitura de changelog e atualização completa do núcleo com 1 clique. |

---

## Licença

Desenvolvido por Cau Guanabara (https://cauguanabara.com.br).  
Distribuído sob a licença MIT (https://mit-license.org/).
