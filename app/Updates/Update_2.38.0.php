<?php

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;

/**
 * Atualização v2.38.0 - Lunar Base
 *
 * Responsável por:
 * 1. Limpeza de arquivos de configuração do Core que residiam na raiz de /config
 *    e foram migrados em definitivo para /config/core/.
 */
return new class {
    /**
     * Executado ANTES da cópia dos novos arquivos da release.
     */
    public function before(): void
    {
        // Nenhuma ação prévia necessária para esta versão.
    }

    /**
     * Executado DEPOIS que os novos arquivos e o banco de dados já foram atualizados.
     */
    public function after(): void
    {
        // Lista de arquivos estruturais legados que ficavam na raiz de /config
        $legacyConfigFiles = [
            'settings.php',
            'rolesPermissions.php',
            'addons.php',
            'coreTranslatable.php',
            'defaultUsers.php',
        ];

        foreach ($legacyConfigFiles as $fileName) {
            $filePath = base_path("config/{$fileName}");

            if (File::exists($filePath)) {
                File::delete($filePath);
                Log::info("[Update v2.38.0] Arquivo legado removido da raiz de config: {$fileName}");
            }
        }
    }
};
