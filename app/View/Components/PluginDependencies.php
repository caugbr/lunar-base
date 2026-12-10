<?php

namespace App\View\Components;

use Composer\InstalledVersions;
use Illuminate\Support\Facades\File;
use Illuminate\View\Component;

class PluginDependencies extends Component
{
    public string $plugin;
    public array $composerDeps = [];
    public array $composerDetails = [];
    public array $pluginDeps = [];
    public ?string $phpVersion = null;

    public function __construct(string $plugin)
    {
        $this->plugin = $plugin;
        $this->loadRequirements();
    }

    protected function loadRequirements(): void
    {
        $jsonPath = base_path("plugins/{$this->plugin}/plugin.json");

        if (!File::exists($jsonPath)) {
            return;
        }

        $data = json_decode(File::get($jsonPath), true) ?? [];
        $dependencies = $data['dependencies'] ?? [];
        $requirements = $data['requirements'] ?? [];

        // Prioriza o novo formato (dependencies), mantendo compatibilidade com requirements
        $rawComposer = array_merge(
            $requirements['composer'] ?? [],
            $dependencies['composer'] ?? []
        );

        foreach ($rawComposer as $package => $config) {
            $version = is_array($config)
                ? ($config['version'] ?? '')
                : (string) $config;

            $reason = is_array($config) ? ($config['reason'] ?? null) : null;

            // Mantém ['pacote' => 'versão'] (string) para compatibilidade com a view atual
            $this->composerDeps[$package] = $version;

            // Dados completos caso queira usar na view de ajuda
            $this->composerDetails[$package] = [
                'version'   => $version ?: null,
                'reason'    => $reason,
                'installed' => class_exists(InstalledVersions::class) && InstalledVersions::isInstalled($package),
            ];
        }

        $this->pluginDeps = $dependencies['plugins'] ?? [];
        $this->phpVersion = $dependencies['php'] ?? $requirements['php'] ?? null;
    }

    public function render()
    {
        return view('components.plugin-dependencies');
    }
}
