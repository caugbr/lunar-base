# Changelog

## [2.38.0] 2026-12-28

### Added
- Suporte a scripts de atualização específicos por versão com hooks `before()` e `after()` para rotinas e transições automáticas.
- Suporte à diretiva `@aware` e prop `showErrors` no componente `<x-form>`, permitindo silenciar erros inline nos campos de formulários que já possuem alertas no topo.

### Changed
- Arquivos essenciais do sistema foram movidos para `/config/core/`, garantindo que arquivos na raiz de `/config` sejam preservados e dedicados a customizações do cliente
- Adicionamos o diretório app/Updates para arquivos de atualização específicos por versão
- Modernização do `CoreUpdateService`, que agora gerencia a pasta `/config/core/` integralmente e suporta execução sequencial de scripts mesmo em saltos de versões
- Interim Login compatível com 2FA - a reautenticação por inatividade agora suporta o desafio de duas etapas dentro do próprio modal/iframe, sem desviar para a página inicial e sem perder formulários não salvos
- Tela de verificação de código 2FA adaptada para estender o layout base de autenticação, herdando estilos, ícones e efeito translúcido (blur)

### Fixed
- Atualização no `ConfigTranslator`. Corrigida a leitura de regras de tradução para mesclar automaticamente as regras do núcleo com as personalizadas do cliente.
- Adicionadas mensagens de erro amigáveis em português ao digitar códigos 2FA com formato incorreto.

## [2.38.0] 2026-12-28

### Added
- Adicionamos o diretório app/Updates para arquivos de atualização específicos por versão

### Changed
- Os arquivos do core em config mudaram agora para /config/core
- O CoreUpdateService agora lê tudo da pasta /config/core em vez de ler uma lista de arquivos

## [2.37.2] 2026-12-28

### Fixed
- Ícones nos campos das telas de autenticação restaurados

## [2.37.1] 2026-12-28

### Added
- Propriedade 'icon' adicionada aos inputs de <x-form>, dentro do <label>

## [2.37.0] 2026-12-28

### Added
- 2FA persistente, com uma setting para configurar o tempo ou desligar
- 2FA no estilo "interim" para evitar perda de dados caso seja preciso digitar o código

### Changed
- Propriedade show-errors no <x-form> e show-error nos inputs
- Adicionada a opção de abrir em nova janela ao CTA Button no editor

## [2.36.0] 2026-12-22

### Added
- Plugin Chat Rooms
- Menu de contexto para uso geral, com o componente <x-context-menu>
- Arquivos context-menu.js e context-menu.css

### Changed
- Tutoriais atualizados com nova página sobre utilidades em JS

## [2.35.0] 2026-12-19

### Added
- Helper BodyClass - adminBodyClass() e bodyClass()
- Componente <x-form.select-tags> para substituir o select multiple
- Setting para liberar a rolagem do header no celular

### Changed
- A ferramenta de exportação / importação foi toda refeita e agora trabalha com o formato ZIP e inclui imagens
- Agora na edição de usuário, se configurado para múltiplos roles, carregamos um select-tags para setar os roles

### Fixed
- O role switcher no header agora só aparece se o sistema estiver configurado para múltiplos roles
- Ajustes no CSS do footer na admin (mobile)

## [2.34.1] 2026-12-18

### Fixed
- Ajustes no editor, bloco CTA Button
- Ajustes no CSS do editor

## [2.34.0] 2026-12-17

### Added
- Pré visualização para posts e páginas
- Criado App\Support\PreviewHelper com suporte a pré-visualização
- Criada a trait HasPreviewUrl - preview_url, temporaryPreviewUrl() e isPubliclyLive()
- Configurações para ligar/desligar a pré-visualização pública e definir o tempo de expiração dos links
- Plugin Sticky CTA para o editor de blocos

## [2.33.0] 2026-12-17

### Added
- Possibilidade de definir breakpoints para o dashboard em config/admin.php
- Arquivo skinHelper.php com adminSkins() para listar os skins disponíveis
- Componente <x-css-vars> para incluir o css de variáveis
- Helpers addonManifest($folderName) e addonVersion($folderName) em AddonHelper

### Changed
- Todo o esquema de boxes no dashboard foi reescrito
- Skins da admin removido de config/admin e adicionado em settings
- Componente <x-css-vars> substituiu todas as ocorrências de vars.css nas views
- Help text para o campo roles na edição de usuário

### Fixed
- CoreUpdateService atualizado para exibir o log priorizando o local quando a versão está instalada

## [2.32.3] 2026-12-16

### Added
- Box Referências no dashboard, se for excluído do menu

## [2.32.2] 2026-12-15

### Changed
- Ajustes visuais para mobile

## [2.32.1] 2026-12-15

## Added
- Componente <x-form.autofill-trap /> para evitar autofill equivocado

### Fixed
- Ajustes visuais em configurações

## [2.32.0] 2026-12-14

### Added
- README-DEV.md - voltado a desenvolvedores (eu mesmo rs)
- 2FA agora pode ser obrigatório, imediatamente ou após X logins na admin
- Função deleteOption em OptionHelper
- Helper hideFromRole.php para julgar se um item está escondido de certo role
- "hideConfigGroups" em config/admin - para esconder grupos de configurações por role

### Changed
- Tutoriais em HTML substituídos por um com base em MD (github.com/caugbr/lunar-base-docs)
- Ajustes visuais no _form de users
- Bloqueamos auto sugestions nos campos do _form de users

## [2.31.0] 2026-12-12

### Added
- Setting 'general.multiple_roles' permite escolher usar múltiplos roles ou não
- Setting 'general.default_role' - define o role padrão para novos users

### Changed
- View _form e controller de user modificados para permitir múltiplos roles ou não

## [2.30.1] 2026-12-11

### Fixed
- Componente form.warn-changes atualizado para evitar eventos :autofill

## [2.30.0] 2026-12-11

### Changed
- Admin Notices agora aceitam os parâmetros 'target_type' e 'target' na URL e já seta roles ou usuários automaticamente ao criar

## [2.29.0] 2026-12-09

### Added
- Arquivo editor-autosave.js para evitar perda de dados (setting 'editor.autosave_local')
- Novo role 'Visitante' (guest)

### Changed
- Múltiplos roles por user
- Mudança em AddonDependencyService para checar dependências de pacotes do composer e tirar esse peso dos plugins e temas
- Mudança no formato do item "dependencies" no manifesto dos plugins para documentar pacotes composer
- Mudanças no componente PluginDependencies para trabalhar com o novo formato do manifesto
- Heartbeat agora atualiza o CSRF no formulário, se existir, evitando 419 ao salvar

## [2.28.1] 2026-11-19

### Fixed
- Preserve search agora ignora parametros na URL que não pertençam ao form de busca
- Geração do link simbólico para plugins corrigida

### Changed
- Menu admin agora usa title e subtitle do config/admin: 'admin.menuTitle' e 'admin.menuSubtitle'

## [2.28.0] 2026-11-15

### Changed
- Componente editor agora pode carregar os modais de mídia
- Preserve search agora aceita um atributo no form para não agir em determinadas páginas
- URLs 404 na admin, para logados, agora levam para o dashboard com um aviso

### Fixed
- Componente <x-password-field> não usa mais readonly para evitar sugestões - bugava no celular

## [2.27.3] 2026-11-06

### Fixed
- CSS de botões adicionado a views de autenticação - corrige a aparência do botão
- Ajuste no CSS do botão Ok nos custom admin alerts
- Margens do primeiro e último elementos no editor que extrapolavam foram corrigidas

## [2.27.2] 2026-11-05

### Fixed
- Views de autenticação refeitas para lidar corretamente com os push

## [2.27.1] 2026-11-04

### Fixed
- Componente form.switch estava carregando o css com o caminho errado

## [2.27.0] 2026-11-03

### Added
- Componentes blade para formulários e seus elementos

### Changed
- Index de Referências mostra agora os PHP Hooks e não mostra mais o link para os tutoriais
- Substituição de forms e form elements por componentes em vários arquivos da admin

### Fixed
- Remoção do redirecionamento do erro 419 para o login (interim login nunca aparecia)
- Alertas na admin agora mostram mais de um alert por vez se for necessário

## [2.26.0] 2026-10-29

### Added
- Lidando com o loop no erro 419
    - JS para recarregar a página de login se carregou a partir do cache
    - Redirecionamento do erro 419 para a view de login
    - Middleware 'guest' aplicado à rota de login
    - Middleware NoCache para o login sempre buscar do site e ignorar o cache
- Helper QrCodeHelper.php adicionado ao core - qrCodeSvg() e saveQrCodeSvg()

### Changed
- Interim login agora com fundo semi-transparente

### Fixed
- Interim login agora tem uma trava pra não carregar a admin dentro do iframe

## [2.25.0] 2026-10-22

### Added
- Botão Sincronizar em Template Hooks e PHP Hooks, para atualizar a varredura
- Comando hooks:scan para escanear o sistema por hooks de template e de PHP
- Nova tela PHP Hooks em Referências, listando os hooks de PHP

### Changed
- Arquivo install.sh removido
- A tela de update agora mostra todos os logs de uma minor version, como 1.1.0, 1.1.1, 1.1.2
- Heartbeat agora tem um sensor de atividade que para as requisições quando não há atividade
- HookDiscoverer atualizado para trabalhar com hooks:scan

## Fixed
- Edição de usuários só aceitava editar admin ou editor, agora funciona para todos
- Modal de edição oculta os campos Alt e Alinhamento para arquivos que não são imagens
- Modal de edição de anexos agora só mostra dados de indexação de imagem em arquivos de imagem

## [2.24.0] 2026-10-21

### Added
- Novos hooks
    - Action 'plugin_activation' - depois do plugin ser ativado
    - Action 'plugin_deactivation' - depois do plugin ser desativado
    - Action 'plugin_removed' - depois do plugin ser removido
    - Filter 'should_remove_plugin' - antes do plugin ser removido (pode interromper a remoção)
    - Action 'theme_activation' - depois de um tema ser ativado
    - Action 'themes_deactivation' - depois de um tema ser desativado, sem ativar outro
    - Action 'theme_removed' - depois do tema ser removido
    - Filter 'should_remove_theme' - antes do tema ser removido (pode interromper a remoção)

## [2.23.1] 2026-10-20

### Fixed
- Ajustes no texto da view update

## [2.23.0] 2026-10-19

### Added
- Nova interface de atualização, mostrando as novidades do changelog
- Itens do menu agora podem usar, além de 'role' e 'permission', 'callback' para teste personalizado
- Novo arquivo top-scroll.js - adiciona uma barra de rolagem horizontal no topo de elementos
- Componente <x-image-field> para upload de imagens usando os modais do sistema ou input file

### Fixed
- Tabelas dentro de .table-wrap agora tem um min-width de 800px
- Menu admin perdia o botão toggle no mobile - corrigido
- Componente <x-modal> - botões não tinham o type=button e submetiam o formulário onde estivessem

## [2.22.0] 2026-10-17

### Added
- Plugin Telegram Notifier
- Plugin Frontend Login

### Changed
- Captcha agora tem parâmetros de configuração para tamanho e visibilidade
- Update agora atualiza alguns arquivos em config - apenas os exclusivos do core
- Definimos arquivos em /config que serão sobrescritos no update
- O aquivo translatable.php, em config, agora é coreTranslatable.php, deixando o original para edições do cliente

### Fixed
- Modo de gerar o nome das help views ajustado
- Captcha na view de login não carregava - corrigido

## [2.21.0] 2026-10-15

### Added
- Quando um plugin é deletado do disco, o link é apagado e um aviso é disparado na admin
- Habilitada a inicialização de Service Providers de plugins ativos no ambiente de console
- Opção de remover tabelas de plugins ao excluir, individualmente ou em lote
- Filter 'shortcodes_rendered' para filtrar o conteúdo depois dos shortcodes aplicados

### Changed
- Melhorias na interface do marketplace de plugins
- Dialog agora não interfere mais com o scroll do BODY

## [2.20.0] 2026-10-09

### Added
- Botão para maximizar o editor (escrita sem distrações)
- Função saveBase64Image() no ImageHelper
- Funções openModal e closeModal no componente <x-modal>
- Plugin VisualSnippets - versão 1
- Combinar botões de formatação inline do editor num dropdown, opcionalmente
- Compactar dropdowns na toolbar do editor, opcionalmente
- Possibilidade de usar o editor com toolbar fixa e scroll da página
- Parâmetros novos no componente <x-editor>: 'toolbarTop' e 'minHeight' 

### Changed
- Adicionado o parâmetro close_text para os avisos (AdminNotice)
- View _form usada por create e edit nos CRUD de page, post, notice, taxonomy, term e user

## [2.19.1] 2026-10-09

### Fixed
- Avisos personalizados - fix

## [2.19.0] 2026-10-09

### Added
- Agora podemos resetar um aviso, limpando as visualizações para reiniciar
- Avisos personalizados permitem definir cor e ícone
- Novo componente <x-input-color> - insere um campo para definir uma cor
- Novo componente <x-html-editor> - textarea com botões de formatação html
- Badges redondos para contagem nos itens do menu
- A global addRole agora aceita uma cor para os badges nas listagens da admin

### Fixed
- Role do usuário na listagem agora aparece corretamente

## [2.18.0] 2026-10-06

### Added
- Suporte para controle de indexação por buscadores (meta robots)
    - Controle dos valores nas configurações
    - Componente <x-set-robots> para definir os valores em uma publicação
    - Componente <x-print-robots> para o layout imprimir a tag meta com base nas definições
- Middleware InitHook dispara a action global 'init' com sessão e Auth 100% disponíveis a plugins
- Método PublicationTypes::bootHooks para geração automática de hooks de CRUD via Eloquent para tipos nativos e customizados ('type_creating', 'type_created', 'type_updating', 'type_updated', 'type_saving', 'type_saved', 'type_deleting', 'type_deleted'), onde 'type' é o slug do tipo (post, page, curso, etc)
- Suporte a Barreiras e Filtros: plugins agora podem transformar atributos via applyFilters ou cancelar operações no banco retornando false

## [2.17.0] 2026-10-02

### Added
- Novo método em EditorManager: editorBlocksMap()
- Nova função global em AddonHelper: allPluginsManifests()
- Novos hooks admin.page_properties e admin.post_properties em create e edit
- Novo bloco no editor para tratar sem erro elementos feitos em blocos desativados

### Changed
- Melhorias no modal de mídia
- Interface de plugins agora apontam o plugin se houver ?search=PluginName na URL
- Menu admin agora sabe lidar com parâmetros na URL (?a=1)
- Melhorias no plugin Comments

## [2.16.0] 2026-09-30

### Added
- Avisos persistentes na admin por role ou diretamente a usuários

### Changed
- Todas as funções globais de helpers agora seguem o padrão camelcase
- Admin alerts agora tem um botão para fechar as mensagens

## [2.15.0] 2026-09-29

### Changed
- Adicionado o helper AddonHelper, que inclui as funções globais:
  - activePlugins() - retorna os plugins ativos
  - activeTheme() - retorna o tema ativo
  - isPluginActive(folder_name) - testa se um plugin está ativo
  - isThemeActive(folder_name) - testa se um tema está ativo
  - isAddonActive(folder_name) - testa se um plugin ou tema está ativo
  - addonInfo(URL) - recebe uma URL ou path e retorna type e is_active
- Alpine.js agora está embarcado no projeto
- Chart.js agora está embarcado no projeto

### Changed
- Helper addImageSize para adicionar tamanhos de imagem em tempo de execução
- Modo de requisição para atualização do core e de plugins atualizado
- As views de ajuda contextual de plugins agora devem ficar em help-views
- Helpers de addons são incluídos apenas se os temas/plugins estiverem ativos

### Fixed
- CSS do botão VLibras corrigido

## [2.14.1] 2026-09-27

### Added
- View reset-password foi esquecida :/

## [2.14.0] 2026-09-27

### Added
- Recuperação de senha via email
- Melhoria em settings - botões agora só habilitam quando efetivamente utilizáveis

### Fixed
- Tipo 'publication_types' em settings dava erro ao salvar - corrigido

## [2.13.1] 2026-09-24

### Added
- "hideMenuItems" para esconder itens do menu admin por role em config/admin.php

## [2.13.0] 2026-09-23

### Added
- Hook admin.user_list_actions na listagem de usuários
- Plugin User Switcher - permite a um admin assumir a identidade de outro usuário
- Comando config:lang para gerar arquivos JSON a partir das strings encontradas
- Arquivo config/translatable.php com as regras para achar strings traduzíveis
- Chamada ao ConfigTranslator em AppServiceProvider
- Support/ConfigTranslator - tradução para itens de arquivos config em tempo de execução
- Componente de busca para o front <x-search />
- Controller para executar e view para exibir os resultados da busca

### Changed
- PublicationTypes atualizado para guardar campos de conteúdo para as buscas

## [2.12.1] 2026-09-21

### Added
- Admin favicon agora usa o hook 'admin.favicon' e pode ser substituída

## [2.12.0] 2026-09-20

### Added
- Botão no marketplace de plugin e temas para excluir todos os plugins inativos
- Função JS emit() - shorthand para emitir eventos

### Changed
- Os temas sem imagem agora assumem uma imagem padrão do sistema como screenshot
- O menu admin agora é feito via <x-render> e pode ser substituído no hook 'admin.menu'

### Fixed
- Nova página e novo post corrigidos (o hook tentava mandar um objeto que não existe)

## [2.11.1] 2026-09-18

### Fixed
- VERSION atualizado

## [2.11.0] 2026-09-18

### Changed
- Ao fazer upload de uma imagem, agora o user pode definir o ponto focal para o corte

## [2.10.0] 2026-09-17

### Added
- Novo Plugin RoleSwitcher - Sistema de alternância de papéis sem alterar o banco de dados
- Novas Diretivas Blade - @permission(...) e @isRole(...)
- Permissões Granulares de Mídia - Adicionadas manage-media e manage-own-media ao sistema de ACL
- Permissões Granulares de Taxonomia - Adicionadas manage-taxonomies e manage-tax-terms
- Migration em Mídia - Adicionado campo author_id à tabela media

### Changed
- O app/helpers.php do Core agora descobre e carrega automaticamente arquivos de plugins /HelperFunctions
- Sintaxe Avançada no Menu Administrativo: O parser de navegação agora suporta negações de permissão com prefixo ! (ex: manage-tax-terms,!manage-taxonomies) e lógica disjuntiva (OR) para listas de permissões
- Ajuste na Guarda Global da Admin: A entrada do prefixo /admin agora utiliza a guarda semântica escalável permission:view-dashboard em vez de papéis fixos
- Limpeza no Model Student: Adequação do $fillable para persistência correta de user_id, name, email e dados de vínculo com a tabela users

### Fixed
- Isolamento de Conteúdo para Autores (manage-own-*):
  - Implementação de scopeForCurrentUser() e canBeManagedBy() nos models Post, Page e Media
  - Correção das listagens, lixeiras e contadores nas abas para refletir apenas os registros pertencentes ao autor autenticado
- Correção do vazamento da variável de loop $page/$post que disparava indevidamente o modal de ContentLock em listagens
- O método User::hasPermission agora suporta também arrays e strings separadas por vírgula

## [2.9.0] 2026-09-15

### Added
- ContentLock - posts e páginas só podem ser editadas por 1 user
- Heartbeat pode ser usado por plugins
- Heartbeat na admin, com login para reconectar sem sair da página

### Fixed
- Update agora usa a global appVersion()
- Update inclui agora install.sh, usecomposer.sh, além app e providers em bootstrap

## [2.8.0] 2026-09-14

### Added
- Gerenciamento de dependências no core
- Plugin Revisions - revisões para posts e páginas

### Fixed
- Método once() movido de ContentHelper para AssetManager
- Admin alerts ajustado para usar flex / align-items center
- Plugins e temas agora geram os links corretamente, independente dos nomes
- Settings voltou a ter o tipo 'image'

## [2.7.0] 2026-09-13

### Added
- Plugin Archive Vault - preserva publicações deletadas
- Implementado o conceito de Lixeira para posts e páginas
- Filtros por tag na index de temas
- Comando para editar tags dos tema: php artisan theme:edit-tags
- Sistema de tags para os temas, permite selecionar por tag na admin
- Script persistenDialog adicionado

### Changed
- A classe Dialog agora conta com eventos Dialog.on('evName')

## [2.6.0] 2026-09-12

### Added
- Filtros por tag na index de plugins
- Comando para editar tags dos plugin: php artisan plugin:edit-tags
- Sistema de tags para os plugins, permite selecionar por tag na admin
- Novos blocos no editor: 'Citação em destaque', 'Mídia e Texto' e 'Capa / Banner'
- Novo botão no editor: 'Espaçador vertical'
- Novo plugin File Download para o editor de blocos

## Changed
- Tags em todos os plugins
- Comando plugin:create agora pergunta pelas tags do plugin
- Estilos para os novos blocos em editor-block.css
- Configurações só aparecem em abas, opção em settings removida

## [2.5.0] 2026-09-11

### Added
- Helper para Filters - addFilter() e applyFilters()
- Filters no PHP. Filtro para variáveis, abre para plugins modificarem
- Esconder item 'Temas' nas settings - 'navigation.hide_themes'
- Adicionado um form de busca na index de users, na admin

## [2.4.1] 2026-09-10

### Added
- Novo plugin Before After no editor de blocos
- Comando user:quick-create para criar um user pelo terminal
- Função JS para abrir a janela de  <x-media.grid-modal> com configurações (openGridModal)
- Novo componente <x-media.grid-modal> unificando grid + modal para mídia
- Janela de mídia: pré selecionadas, multiple, labels com eventos para mudar via Alpine

### Changed
- Views create e edit de posts e pages agora usam <x-media.grid-modal>
- Clicar no thumbnail agora abre a janela de mídia nas views de posts e pages

### Fixed
- Ajuste no CSS do plugin Before After
- Corrigido o z-index do header (9999)
- Correção no salvamento do json em posts e páginas

## [2.3.0] 2026-09-08

### Added
- Posição e duração do toast configuráveis via Settings
- Plugin Sitemap
- Componente Toasts na admin
- Plugin Redirects

## [2.2.0] 2026-09-07

### Added
- Plugin Countdown
- Plugin Article Reader

### Changed
- Comando plugin:create atualizado para gerar sempre a view help
- README atualizado

### Fixed
- Componente <x-lost-changes-warn> corrigido para funcionar com o novo editor

## [2.1.0] 2026-09-06

## Added
- Toolbar do editor totalmente configurável via Settings
- Dropdowns para cor de fonte e cor de fundo (marcação de texto) no editor

## [2.0.2] 2026-09-05

### Fixed
- Dashboard - erro na tradução

## [2.0.1] 2026-09-05

### Fixed
- editor-common.js faltando no componente x-editor

## [2.0.0] 2026-09-05

### Added
- Retrocompatibilidade com o TinyMCE, com aviso e conversão
- Novo plugin Table of Contents - ação direta, unicamente no novo editor
- Indrodução do EditorManager, que permite a temas e plugins interagir com o editor
- Componente <x-lost-changes-warn> integrado ao novo editor
- Novo componente <x-editor>
- Novo editor de blocos baseado em Vue 3 + Tiptap
- Plugin Tracker - subitens no menu
- Plugin Tracker - adicionada ajuda contextual

### Changed
- Ajuda contextual agora cobre os plugins também

## [1.17.1] 2026-09-02

### Added
- Help para as refrências na admin

### Fixed
- Ajuste no JS e no CSS das views de help

## [1.17.0] 2026-09-01

### Added
- Várias páginas de ajuda adicionadas na admin
- Plugin GTranslate
- Config site.loginFooterText - para personalizar o texto na tela de login

### Changed
- Alpine agora carrega uma única vez no head da admin e foi removido de outros locais

### Fixed
- Icon selector não usa mais classes conflitantes com o modal
- Modal agora não usa mais @push('styles')

## [1.16.0] 2026-08-30

### Added
- Componente x-plugin-dependencies mostra no help pacotes a serem instalados para o plugin

### Changed
- Plugin Tracker mais completo
- README inclui uma citação ao repositório de temas e plugins

## [1.15.0] 2026-08-29

### Added
- Toggle menu movido para o core, definido em Settings
- Seletor do componente text-size configurável via Settings

### Changed
- Plugin Space virou MaximizeEditor e apenas adiciona o botão no TinyMCE
- Componente Vlibras atualizado

## [1.14.0] 2026-08-29

### Added
- Theme preview
- Plugin Tracker
- Plugin Space
- Helpers addScript/addInlineScript, addStyle/addInlineStyle - assets sem repetição
- Comando migrate:fake - adiciona ao banco as migrations sem executar

### Changed

### Fixed
- Comandos plugin:link e theme:link com o parâmetro --unlink agora funcionam no windows

## [1.13.0] 2026-08-25

### Added
- Plugins com versões atualizadas agora mostram o changelog da nova, se existir

### Changed

### Fixed
- Criação / edição de taxonomias corrigidas. PublicationTypes retorna um array agora

## [1.12.0] 2026-08-13

### Added
- Versão do sistema agora fica em /VERSION
- Helper appVersion() para pegar a versão
- config('app.version') atualizada pra retornar a versão em VERSION

### Changed
- Update core agora elimina os arquivos originais antes de substituir, evitando órfãos
- Update não sobrescreve mais arquivos em /config, apenas adiciona se houver um novo
- Update agora checa o composer.lock e atualiza se houve mudança

### Fixed
- Helpers de plugins não carregavam arquivos com funções globais, só classes, agora carregam
- Marketplace de plugins agora mostra a versão local pra plugins instalados

## [1.10.0] 2026-08-10

### Added
- Plugins atualizados com valores configuráveis
- Componente ConfigurablePluginValues
- Adicionado arquivo config/pluginSettings.php para valores configuráveis de plugins
- Plugin Menus agora trabalha em conjunto com os extra domains
- Helper buildMenu agora trabalha com o parâmetro 'domains' (array)

### Changed
- Ajuste no CSS do campo de senha em configurações

## [1.9.0] 2026-08-09

### Added
- Componente Assessibility

### Changed
- Plugin Menus agora mostra o path das páginas como title
- Links para instalar na index de plugins e temas

### Fixed
- Funcionalidade de remover senha em configurações foi restaurada
- Algumas mensagens em inglês agora estão em potuguês

## [1.8.1] 2026-08-07

### Fixed
- Ajustes no sistema de domínios extra

## [1.8.0] 2026-08-07

### Added
- Campo repeater nas settings
- Site domains - gerenciar mais de um domínio no mesmo sistema
- Metadata nas páginas

### Fixed
- Componente meta-editor corrigido

## [1.6.0] 2026-08-06

### Added
- Opção (setting) para exigir verificação de email no cadastro

### Changed
- Emails agora tem um layout separado (emails.layout)

### Fixed
- Criação de links para temas e plugins agora usam o método interno do Laravel

## [1.5.0] 2026-08-05

### Changed
- PublicationTypes.php modificado para preparar tipos extra para exportação
- Plugin Backup agora adiciona seu link no menu sob Ferramentas
- Campos de senha nas configurações agora tem um toggle pra ver o texto digitado

### Added
- Plugins e temas agora tem link para atualizar quando a versão no github for superior
- View admin.tools.tool-card para adicionar um tool card em Ferramentas
- Área de ferramentas do sistema
- Exportar e importar páginas, posts, taxonomias e conteúdos registratos por plugins
- Adicionado o plugin Asaas para pagamentos com o banco Asaas

### Fixed
- Criação dos links para temas e plugins ajustada para usar Str::slug

## [1.4.1] 2026-08-01

### Changed
- Migrations limpas, geradas novamente a partir do banco

### Added
- Posts em destaque na home via <x-render name="featured_posts" />
- Componente Render para adicionar trechos de código nas views - exclusivo do core
- Taxonomias agora podem ser definidas para um tipo específico de publicação
- Plugin e temas podem registrar novos tipos de publicação e ter taxonomias exclusivas

### Fixed
- System update agora usa Dialog e o CSS carrega
- Sticky posts agora aparecem no início da listagem no blog
- Corrigida a validação do term_ids ao salvar posts e páginas

## [1.3.0] 2026-07-30

### Changed
- Menu admin agora abre submenu no clique da setinha
- AdinMenu.php agora tem métodos pra adicionar novos grupos ao menu
- README.md simplificado
- Comandos para criar plugins e temas modificados - substituímos kebab por slug

### Added
- Novas variáveis no .env: GIT_SYSTEM_REPO e GIT_ADDONS_REPO (update e marketplace)
- Plugin Backup
- Checagem de versão e atualização com um clique
- Adicionado o componente chart, usando o chart.js via CDN
- REST API genérica adicionada (readonly, expõe apenas o que já é público)

### Fixed
- Componente upload-area corrigido (attr accept não funcionava)
- Agora excerpts dos posts não mostram mais shortcodes

## [1.2.0] 2026-07-26

### Changed
- Comandos para criar plugins e temas não criam mais os links simbólicos
- Ativação e desativação de plugins e temas agora gerenciam os links simbólicos

### Added
- Plugins e temas agora ficam fora do projeto e são baixados direto do github
- Comandos plugin:link e theme:link agora também aceitam a flag --unlink
- DbHelper.php adicionado com a função global dbAvailable()
- O comando de criação de temas agora leva arquivos fora da pasta public
- Comando theme:create agora clona todas as views públicas para o tema
- Comando theme:create agora clona todos os arquivos css para o tema
- Plugin Prism Highlight adicionado

### Fixed
- Providers que davam problema na instalação consertados
- Arquivo routes/web.php que dava problema na instalação consertado
- Remover usuário consertado no controller

## [1.1.0] 2026-07-20

### Changed
- Paginação normalizada com custom view para toda a admin
- Menu admin reorganizado
- Popups corrigidos para abrir / fechar suavemente com transition
- Chamadas JS a alert() e confirm() agora usam Dialog
- Forms e links agora podem usar Dialog através do attr data-confirm
- Box Metadados em posts agora precisa de uma setting para aparecer
- Menu admin agora aceita subitens
- Plugin e temas podem adicionar subitens em itens existentes
- Plugin Comments agora tem uma interface de moderação na admin

### Added
- Plugin Shortcode do TinyMCE atualizado para mostrar nomes e atributos dos shortcodes
- Shortcodes agora são registrados com descrição, exemplo e atributos
- Shortcode [embed], usando embed/embed
- JS global dialog.js (alert, confirm, prompt)
- Filtro na visualização de hooks na admin
- Plugin Populator
- Plugin Galleries
- Comando para atualizar os tutoriais com nome e versão a cada atualização
- Imagens vinculadas agora mostram a publicação relacionada no popup de edição
- Thumbnails agora mostram a publicação relacionada no popup de edição
- Plugin Populate adicionado
- Descrição para todos os hooks do sistema adicionada à admin
- Interface de hooks adicionado à admin
- Plugin Banners adicionado
- Agora getSettingsDefinitions, settingsAll e settingsGroup tem a opção de pegar apenas settings do sistema, evitando as injetadas por plugins e temas

### Fix
- Arquivo de rotas que depende de setting() modificado pra não dar erro na instalação
- Providers que usam database atrapalhavam o composer install - corrigidos
- Componente select-input consertado
- Correção na ER em HookDiscoverer

## [1.0.0] 2026-07-12
- Definido um início arbitrário
