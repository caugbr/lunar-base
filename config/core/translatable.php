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

return [
    /*
    |--------------------------------------------------------------------------
    | Regras de tradução para arquivos em /config
    |--------------------------------------------------------------------------
    |
    | Caminhos com dot-notation e curingas (*) que apontam para
    | textos humanos que devem ser traduzidos em tempo de execução.
    */
    'rules' => [
        // core.addons
        'core.addons.tags.*.*.name',
        'core.addons.tags.*.*.description',

        // admin (continua na raiz)
        'admin.menu.*.title',
        'admin.menu.*.items.label',
        'admin.dashboard.title',
        'admin.dashboard.subtitle',
        'admin.dashboard.cardTitle',

        // core.rolesPermissions
        'core.rolesPermissions.roles.*.name',
        'core.rolesPermissions.roles.*.description',
        'core.rolesPermissions.permissionGroups.*.*',

        // core.settings
        'core.settings.definitions.*.tab',
        'core.settings.definitions.*.title',
        'core.settings.definitions.*.description',
        'core.settings.definitions.*.fields.*.label',
        'core.settings.definitions.*.fields.*.description',
        'core.settings.definitions.*.fields.*.options.*',

        // site (continua na raiz)
        'site.mainMenu.*.label',
        'site.loginFooterText',
    ],
];
