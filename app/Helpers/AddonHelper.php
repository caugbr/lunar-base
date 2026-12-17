<?php

use App\Models\Plugin;
use App\Models\Theme;
use Illuminate\Support\Facades\Schema;

if (! function_exists('activePlugins')) {
    /**
     * Retorna a lista com os nomes das pastas de todos os plugins ativos.
     *
     * @return array<string>
     */
    function activePlugins(): array
    {
        static $pluginsList = null;

        if ($pluginsList === null) {
            try {
                if (Schema::hasTable('plugins')) {
                    $pluginsList = Plugin::where('is_active', true)
                        ->pluck('folder_name')
                        ->toArray();
                } else {
                    $pluginsList = [];
                }
            } catch (\Throwable $e) {
                $pluginsList = [];
            }
        }

        return $pluginsList;
    }
}

if (! function_exists('activeTheme')) {
    /**
     * Retorna o nome da pasta do tema ativo atual (ou null se nenhum ativo).
     *
     * @return string|null
     */
    function activeTheme(): ?string
    {
        static $themeFolder = false;

        if ($themeFolder === false) {
            try {
                if (Schema::hasTable('themes')) {
                    $theme = Theme::where('is_active', true)->first();
                    $themeFolder = $theme ? $theme->folder_name : null;
                } else {
                    $themeFolder = null;
                }
            } catch (\Throwable $e) {
                $themeFolder = null;
            }
        }

        return $themeFolder;
    }
}

if (! function_exists('isPluginActive')) {
    /**
     * Verifica se um plugin está ativo pelo nome da sua pasta.
     *
     * @param string $folderName
     * @return bool
     */
    function isPluginActive(string $folderName): bool
    {
        static $activePluginsMap = null;

        if ($activePluginsMap === null) {
            // Reutiliza activePlugins() e usa array_flip para checagem instantânea (O(1))
            $activePluginsMap = array_flip(activePlugins());
        }

        return isset($activePluginsMap[$folderName]);
    }
}

if (! function_exists('isThemeActive')) {
    /**
     * Verifica se um tema está ativo pelo nome da sua pasta.
     *
     * @param string $folderName
     * @return bool
     */
    function isThemeActive(string $folderName): bool
    {
        return activeTheme() === $folderName;
    }
}

if (! function_exists('isAddonActive')) {
    /**
     * Verifica se um addon (tema ou plugin) está ativo pelo nome da sua pasta.
     *
     * @param string $folderName
     * @return bool
     */
    function isAddonActive(string $folderName): bool
    {
        return isPluginActive($folderName) || isThemeActive($folderName);
    }
}

if (! function_exists('addonInfo')) {
    /**
     * Identifica o tipo (plugin|theme) e a pasta a partir de um caminho de arquivo ou URL.
     *
     * @param string $pathOrUrl
     * @param string $returnType 'array' | 'object'
     * @return array|object|null
     */
    function addonInfo(string $pathOrUrl, string $returnType = 'array')
    {
        $normalizedPath = str_replace('\\', '/', $pathOrUrl);

        if (preg_match('#(?:^|/)(plugins|themes)/([^/]+)#i', $normalizedPath, $matches)) {
            $type = rtrim(strtolower($matches[1]), 's');
            $folderName = $matches[2];

            $ret = [
                'type'        => $type,
                'folder_name' => $folderName,
            ];

            return $returnType === 'object' ? (object) $ret : $ret;
        }

        $empty = [
            'type'        => null,
            'folder_name' => null,
        ];

        return $returnType === 'object' ? (object) $empty : $empty;
    }
}

if (! function_exists('allPluginsManifests')) {
    /**
     * Retorna os manifestos (plugin.json) de TODOS os plugins instalados no disco,
     * indexados pelo nome da pasta (folder_name).
     *
     * @return array<string, array>
     */
    function allPluginsManifests(): array
    {
        static $manifests = null;

        if ($manifests !== null) {
            return $manifests;
        }

        $manifests = [];
        $files = glob(base_path('plugins/*/plugin.json')) ?: [];

        foreach ($files as $file) {
            try {
                $content = json_decode(file_get_contents($file), true);
                if (!is_array($content)) {
                    continue;
                }

                // Captura o nome da pasta (ex: "plugins/BeforeAfter/plugin.json" -> "BeforeAfter")
                $normalized = str_replace('\\', '/', $file);
                preg_match('#plugins/([^/]+)/plugin\.json$#i', $normalized, $matches);
                $folderName = $matches[1] ?? ($content['name'] ?? null);

                if ($folderName) {
                    $content['folder_name'] = $folderName;
                    $manifests[$folderName] = $content;
                }
            } catch (\Throwable $e) {
                // ignora arquivo json corrompido
            }
        }

        return $manifests;
    }
}

if (! function_exists('addonManifest')) {
    /**
     * Retorna o manifesto (plugin.json ou theme.json) de um addon específico.
     *
     * @param string $addon Nome da pasta do addon (ou caminho/URL dentro de plugins/ ou themes/)
     * @param string|null $type 'plugin' | 'theme' | null (detecta automaticamente)
     * @return array|null
     */
    function addonManifest(string $addon, ?string $type = null): ?array
    {
        static $cache = [];

        $folderName = trim($addon);
        if ($folderName === '') {
            return null;
        }

        // Se receber um caminho ou URL (ex: __FILE__, __DIR__), extrai type e folder_name via addonInfo()
        if (str_contains($folderName, '/') || str_contains($folderName, '\\')) {
            $info = addonInfo($folderName);
            $folderName = $info['folder_name'] ?? '';
            $type = $type ?? ($info['type'] ?? null);

            if ($folderName === '') {
                return null;
            }
        }

        // Evita path traversal caso venha de input dinâmico
        $folderName = basename($folderName);

        $normalizedType = $type !== null ? rtrim(strtolower(trim($type)), 's') : null;
        $cacheKey = ($normalizedType ?? 'auto') . ':' . $folderName;

        if (array_key_exists($cacheKey, $cache)) {
            return $cache[$cacheKey];
        }

        $candidates = match ($normalizedType) {
            'plugin' => [['type' => 'plugin', 'path' => base_path("plugins/{$folderName}/plugin.json")]],
            'theme'  => [['type' => 'theme',  'path' => base_path("themes/{$folderName}/theme.json")]],
            default  => [
                ['type' => 'plugin', 'path' => base_path("plugins/{$folderName}/plugin.json")],
                ['type' => 'theme',  'path' => base_path("themes/{$folderName}/theme.json")],
            ],
        };

        foreach ($candidates as $candidate) {
            if (!is_file($candidate['path'])) {
                continue;
            }

            try {
                $content = json_decode(file_get_contents($candidate['path']), true);
                if (!is_array($content)) {
                    continue;
                }

                $content['folder_name'] = $folderName;
                $content['type'] = $candidate['type'];

                return $cache[$cacheKey] = $content;
            } catch (\Throwable $e) {
                continue;
            }
        }

        return $cache[$cacheKey] = null;
    }
}

if (! function_exists('addonVersion')) {
    /**
     * Retorna a versão declarada no manifesto de um addon específico.
     *
     * @param string $addon Nome da pasta do addon (ou caminho/URL dentro de plugins/ ou themes/)
     * @param string|null $type 'plugin' | 'theme' | null
     * @return string|null
     */
    function addonVersion(string $addon, ?string $type = null): ?string
    {
        return addonManifest($addon, $type)['version'] ?? null;
    }
}
