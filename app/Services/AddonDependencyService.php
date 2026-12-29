<?php

namespace App\Services;

use App\Models\Plugin;
use App\Models\Theme;
use Composer\InstalledVersions;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class AddonDependencyService
{
    protected AddonMarketplaceService $marketplace;

    public function __construct(AddonMarketplaceService $marketplace)
    {
        $this->marketplace = $marketplace;
    }

    /**
     * Retorna a lista consolidada de dependências pendentes
     */
    public function getUnresolvedDependencies(): array
    {
        $unresolved = [];

        // Checa as dependências do tema ativo
        $activeTheme = Theme::where('is_active', true)->first();
        if ($activeTheme) {
            $unresolved = array_merge($unresolved, $this->checkThemeDependencies($activeTheme));
        }

        // Checa as dependências dos plugins ativos
        $activePlugins = Plugin::where('is_active', true)->get();
        foreach ($activePlugins as $plugin) {
            $unresolved = array_merge($unresolved, $this->checkPluginDependencies($plugin));
        }

        // Checa as dependências globais do projeto em config/addons.php
        $unresolved = array_merge($unresolved, $this->checkProjectRequirements());

        return $unresolved;
    }

    /**
     * Retorna apenas as dependências Composer pendentes de um plugin específico
     */
    public function getPluginComposerDependencies(Plugin $plugin): array
    {
        return $this->getAddonComposerDependencies(
            base_path("plugins/{$plugin->folder_name}/plugin.json"),
            'plugin',
            $plugin->name
        );
    }

    /**
     * Retorna apenas as dependências Composer pendentes de um tema específico
     */
    public function getThemeComposerDependencies(Theme $theme): array
    {
        return $this->getAddonComposerDependencies(
            base_path("themes/{$theme->folder_name}/theme.json"),
            'tema',
            $theme->name
        );
    }

    protected function getAddonComposerDependencies(string $manifestPath, string $sourceType, string $sourceName): array
    {
        $manifest = $this->readManifest($manifestPath);
        $composerDeps = $manifest['dependencies']['composer'] ?? [];

        return $this->resolveComposerDependencies($composerDeps, $sourceType, $sourceName);
    }

    /**
     * Gera um comando único `composer require` consolidando vários pacotes pendentes
     */
    public function buildComposerCommand(array $composerDeps): ?string
    {
        $packages = [];

        foreach ($composerDeps as $dep) {
            if (($dep['type'] ?? 'composer') !== 'composer') {
                continue;
            }

            $name = $dep['name'];
            $version = $dep['required_version'] ?? null;

            // Se aparecer duplicado, mantém o que tiver restrição de versão definida
            if (!isset($packages[$name]) || ($version && empty($packages[$name]))) {
                $packages[$name] = $version;
            }
        }

        if (empty($packages)) {
            return null;
        }

        $parts = [];
        foreach ($packages as $name => $version) {
            $spec = $version ? "{$name}:{$version}" : $name;
            $parts[] = "\"{$spec}\"";
        }

        return 'composer require ' . implode(' ', $parts);
    }

    /**
     * Valida as dependências declaradas no theme.json
     */
    protected function checkThemeDependencies(Theme $theme): array
    {
        $manifest = $this->readManifest(base_path("themes/{$theme->folder_name}/theme.json"));
        $dependencies = $manifest['dependencies'] ?? [];

        return $this->resolveDependencyList($dependencies, 'tema', $theme->name);
    }

    /**
     * Valida as dependências declaradas no plugin.json
     */
    protected function checkPluginDependencies(Plugin $plugin): array
    {
        $manifest = $this->readManifest(base_path("plugins/{$plugin->folder_name}/plugin.json"));
        $dependencies = $manifest['dependencies'] ?? [];

        return $this->resolveDependencyList($dependencies, 'plugin', $plugin->name);
    }

    /**
     * Valida as dependências declaradas no config/addons.php
     */
    protected function checkProjectRequirements(): array
    {
        $required = config('core.addons.required', []);
        return $this->resolveDependencyList($required, 'projeto', 'Sistema');
    }

    /**
     * Lê e decodifica um arquivo de manifesto JSON
     */
    protected function readManifest(string $manifestPath): array
    {
        if (!File::exists($manifestPath)) {
            return [];
        }

        return json_decode(File::get($manifestPath), true) ?? [];
    }

    /**
     * Processa e classifica a lista de dependências (plugins + composer)
     */
    protected function resolveDependencyList(array $dependencies, string $sourceType, string $sourceName): array
    {
        return array_merge(
            $this->resolvePluginDependencies($dependencies['plugins'] ?? [], $sourceType, $sourceName),
            $this->resolveComposerDependencies($dependencies['composer'] ?? [], $sourceType, $sourceName)
        );
    }

    /**
     * Processa dependências de plugins
     */
    protected function resolvePluginDependencies(array $requiredPlugins, string $sourceType, string $sourceName): array
    {
        $unresolved = [];
        $catalog = null;

        foreach ($requiredPlugins as $pluginName => $config) {
            $folderName = Str::studly($pluginName);
            $folderPath = base_path("plugins/{$folderName}");
            $existsOnDisk = File::exists($folderPath);
            $dbRecord = Plugin::where('folder_name', $folderName)->first();
            $isActive = $dbRecord ? (bool) $dbRecord->is_active : false;

            if ($existsOnDisk && $isActive) {
                continue;
            }

            $reason = is_array($config) ? ($config['reason'] ?? null) : null;
            $customUrl = is_array($config) ? ($config['url'] ?? null) : null;

            // Se não está no disco, busca a URL no marketplace
            $downloadUrl = $customUrl;
            if (!$existsOnDisk && !$downloadUrl) {
                if ($catalog === null) {
                    $catalog = $this->marketplace->fetchCatalog();
                }
                foreach ($catalog['plugins'] ?? [] as $remoteItem) {
                    if (Str::studly($remoteItem['name']) === $folderName) {
                        $downloadUrl = $remoteItem['download_url'] ?? null;
                        break;
                    }
                }
            }

            $unresolved[] = [
                'type'         => 'plugin',
                'name'         => $pluginName,
                'folder'       => $folderName,
                'source_type'  => $sourceType,
                'source_name'  => $sourceName,
                'reason'       => $reason,
                'status'       => $existsOnDisk ? 'inactive' : 'missing',
                'db_id'        => $dbRecord ? $dbRecord->id : null,
                'download_url' => $downloadUrl,
            ];
        }

        return $unresolved;
    }

    /**
     * Processa dependências de pacotes Composer
     */
    protected function resolveComposerDependencies(array $requiredComposer, string $sourceType, string $sourceName): array
    {
        $unresolved = [];

        foreach ($requiredComposer as $packageName => $config) {
            $requiredVersion = is_array($config)
                ? ($config['version'] ?? null)
                : (is_string($config) && $config !== '' ? $config : null);
            $reason = is_array($config) ? ($config['reason'] ?? null) : null;

            $isInstalled = class_exists(InstalledVersions::class)
                && InstalledVersions::isInstalled($packageName);

            $installedVersion = $isInstalled
                ? InstalledVersions::getPrettyVersion($packageName)
                : null;

            if ($isInstalled && $this->isComposerVersionSatisfied($installedVersion, $requiredVersion)) {
                continue;
            }

            $targetSpec = $requiredVersion ? "{$packageName}:{$requiredVersion}" : $packageName;

            $unresolved[] = [
                'type'              => 'composer',
                'name'              => $packageName,
                'source_type'       => $sourceType,
                'source_name'       => $sourceName,
                'reason'            => $reason,
                'status'            => $isInstalled ? 'version_mismatch' : 'missing',
                'required_version'  => $requiredVersion,
                'installed_version' => $installedVersion,
                'install_command'   => "composer require \"{$targetSpec}\"",
            ];
        }

        return $unresolved;
    }

    /**
     * Verifica compatibilidade de versão caso composer/semver esteja disponível no projeto
     */
    protected function isComposerVersionSatisfied(?string $installedVersion, ?string $constraint): bool
    {
        if (empty($constraint) || empty($installedVersion)) {
            return true;
        }

        if (class_exists(\Composer\Semver\Semver::class)) {
            try {
                return \Composer\Semver\Semver::satisfies($installedVersion, $constraint);
            } catch (\Throwable $e) {
                // Ex: versão dev-main; não bloqueia se já está instalado
                return true;
            }
        }

        return true;
    }
}
