<?php

/**
 * =============================================================================
 * LUNAR BASE - CORE UPDATE SERVICE
 * =============================================================================
 *
 * Gerenciador autônomo de atualizações do núcleo da plataforma via GitHub Releases.
 *
 * Este serviço é responsável por baixar, verificar, extrair e aplicar novas versões
 * do sistema de forma segura, garantindo a integridade dos dados locais, a migração
 * de esquemas de banco e a execução de rotinas de transição entre versões.
 *
 * -----------------------------------------------------------------------------
 * FLUXO COMPLETO DO CICLO DE VIDA DE ATUALIZAÇÃO:
 * -----------------------------------------------------------------------------
 * 1. CHECAGEM E DOWNLOAD:
 *    - Consulta a API do GitHub Releases identificando a versão mais recente.
 *    - Baixa o pacote compactado (ZIP) e extrai em diretório temporário (`storage/app/temp`).
 *
 * 2. DESCOBERTA DE SCRIPTS DE TRANSIÇÃO (`app/Updates/`):
 *    - Analisa os scripts contidos no pacote baixado em `app/Updates/`.
 *    - Filtra as versões estritamente superiores à versão instalada e inferiores/iguais à alvo.
 *    - Ordena os scripts cronologicamente via `version_compare` para garantir suporte
 *      perfeito a saltos de versão (ex: atualizar da v2.20 direto para a v2.38).
 *
 * 3. GANCHO 'BEFORE' (Pré-instalação):
 *    - Executa o método `before()` de cada script pendente em ordem crescente.
 *    - Ocorre ANTES de qualquer arquivo em disco ser alterado.
 *
 * 4. BACKUP PREVENTIVO:
 *    - Realiza cópia de segurança do banco SQLite local (`database/database.sqlite`), se existir.
 *
 * 5. ATUALIZAÇÃO DO CORE (Substituição Estrutural):
 *    - Esvazia e substitui integralmente as pastas vitais: `app`, `routes`, `resources`,
 *      `database` e `lang`.
 *    - Restaura o banco SQLite após a sincronização da pasta `database`.
 *
 * 6. POLÍTICA DE CONFIGURAÇÕES (`/config` vs `/config/core`):
 *    - `config/core/`: Pertence 100% ao núcleo da plataforma. A pasta inteira é deletada
 *      e recriada com os arquivos novos da release a cada atualização.
 *    - `config/*` (raiz): Contém configurações do projeto e do Laravel (ex: `app.php`,
 *      `site.php`, `database.php`). Arquivos nesta raiz NUNCA são sobrescritos se já
 *      existirem na instalação local, preservando as edições e customizações do cliente.
 *
 * 7. SINCRONIZAÇÃO AUXILIAR:
 *    - Atualiza arquivos do Bootstrap (`providers.php`, `app.php`), utilitários da raiz
 *      (`VERSION`, `CHANGELOG.md`, etc.) e ativos públicos em `public/` (sem afetar uploads).
 *
 * 8. DEPENDÊNCIAS DO COMPOSER:
 *    - Compara o hash do `composer.lock`. Se houver alterações, dispara a instalação
 *      automática de pacotes sem dependências de desenvolvimento (`composer install --no-dev`).
 *
 * 9. BANCO DE DADOS:
 *    - Executa as migrações estruturais do Laravel (`migrate --force`).
 *
 * 10. GANCHO 'AFTER' (Pós-instalação):
 *     - Executa o método `after()` de cada script pendente em ordem crescente.
 *     - Ocorre com o código novo no lugar, dependências instaladas e banco migrado.
 *     - Ideal para: faxinas de arquivos obsoletos, reestruturação de tabelas e conversões.
 *
 * 11. FINALIZAÇÃO E LIMPEZA:
 *     - Limpa todos os caches (`optimize:clear`), recria symlink do storage se necessário
 *       e esvazia os diretórios temporários de download.
 *
 * -----------------------------------------------------------------------------
 * PADRÃO DE SCRIPTS VERSIONADOS (`app/Updates/`):
 * -----------------------------------------------------------------------------
 * Para versões que demandam ações programáticas de transição, deve ser criado um
 * arquivo na pasta `app/Updates/` seguindo a convenção de nome:
 *
 *   `Update_X.Y.Z.php`  (ex: `Update_2.38.0.php`)
 *
 * O arquivo deve retornar uma instância de CLASSE ANÔNIMA com métodos públicos opcionais:
 *
 *   return new class {
 *       public function before(): void {
 *           // Executado antes da substituição de arquivos (validações, backups adicionais)
 *       }
 *
 *       public function after(): void {
 *           // Executado após banco e código novos (remoção de arquivos órfãos, mutação de dados)
 *       }
 *   };
 *
 * - Idempotência: Todas as rotinas dentro desses scripts devem ser desenhadas para
 *   serem seguras caso executadas mais de uma vez (usando verificações como `File::exists`).
 * - Versões sem rotinas específicas: Não exigem a criação do arquivo em `app/Updates/`.
 * =============================================================================
 */

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Str;
use ZipArchive;
use Exception;
use Throwable;

class CoreUpdateService
{
    /**
     * Repositório oficial do GitHub para verificação e download de releases.
     */
    protected string $repo;

    public function __construct()
    {
        $this->repo = env('GIT_SYSTEM_REPO', 'caugbr/lunar-base');
    }

    /**
     * Retorna informações sobre a atualização do Core, incluindo o Changelog da versão alvo.
     */
    public function getUpdateInfo(): array
    {
        $githubData = Cache::remember('lunar_github_latest_release', now()->addDay(), function () {
            return $this->fetchFromGitHub();
        });

        $currentVersion = appVersion();
        $latestTag      = $githubData['latest_version'] ?? $currentVersion;
        $hasUpdate      = version_compare($currentVersion, $latestTag, '<');

        // Se houver update, a versão alvo é a mais recente; senão, é a instalada
        $targetVersion = $hasUpdate ? $latestTag : $currentVersion;

        // Busca a lista de versões da mesma família (ex: 2.23.1, 2.23.0...)
        $changelogEntries = $this->getChangelogForVersion($targetVersion, $currentVersion);

        return array_merge($githubData, [
            'current_version'   => $currentVersion,
            'has_update'        => $hasUpdate,
            'target_version'    => $targetVersion,
            'changelog_entries' => $changelogEntries,
        ]);
    }

    /**
     * Busca o CHANGELOG.md do GitHub e extrai todas as versões da mesma família (MAJOR.MINOR.*).
     */
    public function getChangelogForVersion(string $targetVersion, string $currentVersion): array
    {
        // Se for a versão já instalada (ou inferior), lê direto do CHANGELOG.md local
        if (version_compare($targetVersion, $currentVersion, '<=')) {
            $localChangelog = base_path('CHANGELOG.md');
            if (File::exists($localChangelog)) {
                $entries = $this->extractFamilyEntriesFromChangelog(
                    File::get($localChangelog),
                    $targetVersion,
                    $currentVersion
                );

                if (!empty($entries)) {
                    return $entries;
                }
            }
        }

        $cacheKey = "lunar_changelog_family_{$targetVersion}_{$currentVersion}";

        return Cache::remember($cacheKey, now()->addDay(), function () use ($targetVersion, $currentVersion) {
            try {
                $url = "https://raw.githubusercontent.com/{$this->repo}/main/CHANGELOG.md";

                $response = Http::timeout(10)
                    ->withHeaders(['User-Agent' => 'Lunar-Base-Updater'])
                    ->get($url);

                if (!$response->successful()) {
                    $response = Http::timeout(10)
                        ->withHeaders(['User-Agent' => 'Lunar-Base-Updater'])
                        ->get("https://raw.githubusercontent.com/{$this->repo}/master/CHANGELOG.md");
                }

                if ($response->successful()) {
                    $entries = $this->extractFamilyEntriesFromChangelog($response->body(), $targetVersion, $currentVersion);
                    if (!empty($entries)) {
                        return $entries;
                    }
                }
            } catch (Exception $e) {
                logger()->warning("Não foi possível carregar o CHANGELOG.md remoto: " . $e->getMessage());
            }

            // Fallback: lê do arquivo local se existir
            $localChangelog = base_path('CHANGELOG.md');
            if (File::exists($localChangelog)) {
                $entries = $this->extractFamilyEntriesFromChangelog(File::get($localChangelog), $targetVersion, $currentVersion);
                if (!empty($entries)) {
                    return $entries;
                }
            }

            return [[
                'version'      => $targetVersion,
                'date'         => '',
                'is_new'       => version_compare($targetVersion, $currentVersion, '>'),
                'content_html' => "<p class=\"text-muted\">Nenhum registro detalhado encontrado para a versão v{$targetVersion}.</p>",
            ]];
        });
    }

    /**
     * Extrai todas as versões que pertencem à mesma série MAJOR.MINOR (ex: 2.23.*)
     * e define se cada uma é novidade ou se o usuário já possui instalada.
     */
    protected function extractFamilyEntriesFromChangelog(string $markdown, string $targetVersion, string $currentVersion): array
    {
        // Descobre a série (ex: de '2.23.1' extrai '2.23')
        if (!preg_match('/^(\d+\.\d+)/', $targetVersion, $m)) {
            return [];
        }
        $familyPrefix = $m[1];
        $escapedFamily = preg_quote($familyPrefix, '/');

        // Captura todos os blocos: ## [2.23.X] Data ... até o próximo ## [
        $pattern = '/##\s*\[(?<version>' . $escapedFamily . '\.\d+)\][ \t]*(?<date>[^\r\n]*)\r?\n(?<body>.*?)(?=(?:\R##\s*\[|\z))/s';

        if (!preg_match_all($pattern, $markdown, $matches, PREG_SET_ORDER)) {
            return [];
        }

        $entries = [];

        foreach ($matches as $match) {
            $ver = trim($match['version']);
            $date = trim($match['date'], " -–\t\r\n");
            $body = trim($match['body']);

            // É novidade se for estritamente superior à versão instalada
            $isNew = version_compare($ver, $currentVersion, '>');

            $entries[] = [
                'version'      => $ver,
                'date'         => $date,
                'is_new'       => $isNew,
                'content_html' => Str::markdown($body, [
                    'html_input'         => 'escape',
                    'allow_unsafe_links' => false,
                ]),
            ];
        }

        return $entries;
    }

    /**
     * Extrai o bloco de texto entre "## [versao]" e a próxima ocorrência de "## ["
     */
    protected function extractVersionFromChangelog(string $markdown, string $version): string
    {
        $escapedVersion = preg_quote($version, '/');

        $pattern = "/##\s*\[" . $escapedVersion . "\].*?(?=(?:\R##\s*\[|\z))/s";

        if (preg_match($pattern, $markdown, $matches)) {
            $cleanContent = preg_replace('/^##\s*\[.*?\].*?\R+/m', '', trim($matches[0]));
            return trim($cleanContent);
        }

        return '';
    }

    public function checkForUpdates(): array
    {
        $currentVersion = appVersion();
        $cachedRelease = Cache::get('lunar_github_latest_release');
        $cachedLatest = $cachedRelease['latest_version'] ?? $currentVersion;

        Cache::forget('lunar_github_latest_release');
        Cache::forget("lunar_changelog_family_{$cachedLatest}_{$currentVersion}");
        Cache::forget("lunar_changelog_family_{$currentVersion}_{$currentVersion}");

        return $this->getUpdateInfo();
    }

    /**
     * Consulta a API de Releases do GitHub
     */
    protected function fetchFromGitHub(): array
    {
        $currentVersion = appVersion();

        try {
            $response = Http::timeout(15)
                ->withHeaders([
                    'User-Agent' => 'Lunar-Base-Updater',
                    'Accept'     => 'application/vnd.github.v3+json',
                ])
                ->withOptions([
                    'curl' => [
                        CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4,
                    ],
                ])
                ->get("https://api.github.com/repos/{$this->repo}/releases/latest");

            if ($response->successful()) {
                $data = $response->json();
                $latestTag = ltrim($data['tag_name'] ?? $currentVersion, 'v');

                $hasUpdate = version_compare($currentVersion, $latestTag, '<');

                return [
                    'success'         => true,
                    'has_update'      => $hasUpdate,
                    'current_version' => $currentVersion,
                    'latest_version'  => $latestTag,
                    'changelog'       => $data['body'] ?? '',
                    'download_url'    => $data['zipball_url'] ?? null,
                ];
            }
        } catch (Exception $e) {
            logger()->error("Erro ao verificar atualização do Core: " . $e->getMessage());
        }

        return [
            'success'         => false,
            'has_update'      => false,
            'current_version' => $currentVersion,
            'latest_version'  => $currentVersion,
            'changelog'       => '',
            'download_url'    => null,
        ];
    }

    /**
     * Localiza, filtra e instancia em ordem cronológica os scripts de atualização pendentes.
     *
     * @param string $sourcePath Caminho dos arquivos descompactados da release
     * @param string $currentVersion Versão instalada atualmente
     * @param string $targetVersion Versão alvo da release
     * @return array<string, object>
     */
    protected function getPendingUpdateScripts(string $sourcePath, string $currentVersion, string $targetVersion): array
    {
        $updatesDir = $sourcePath . '/app/Updates';
        if (!File::isDirectory($updatesDir)) {
            return [];
        }

        $scripts = [];

        foreach (File::files($updatesDir) as $file) {
            // Extrai a versão numérica do nome do arquivo (ex: Update_2.38.0.php ou 2.38.0.php)
            if (preg_match('/(\d+\.\d+\.\d+)/', $file->getFilename(), $matches)) {
                $version = $matches[1];

                // Filtra apenas versões estritamente superiores à instalada e até a versão alvo
                if (version_compare($version, $currentVersion, '>') && version_compare($version, $targetVersion, '<=')) {
                    $scripts[$version] = $file->getPathname();
                }
            }
        }

        // Ordena as versões em ordem crescente (ex: 2.21.0 -> 2.22.0 -> 2.38.0)
        uksort($scripts, 'version_compare');

        $instances = [];
        foreach ($scripts as $version => $path) {
            try {
                $instance = require $path;
                if (is_object($instance)) {
                    $instances[$version] = $instance;
                }
            } catch (Throwable $e) {
                logger()->error("Erro ao carregar script de atualização v{$version}: " . $e->getMessage());
            }
        }

        return $instances;
    }

    /**
     * Aplica a atualização do Core baixando e substituindo os arquivos de forma segura.
     *
     * @return bool
     * @throws Exception
     */
    public function applyUpdate(): bool
    {
        $info = $this->fetchFromGitHub();

        if (!$info['has_update'] || empty($info['download_url'])) {
            throw new Exception("Nenhuma atualização disponível.");
        }

        $currentVersion = appVersion();
        $targetVersion  = $info['latest_version'];

        $tempZip     = storage_path('app/temp/core_update.zip');
        $tempExtract = storage_path('app/temp/core_extracted');

        File::ensureDirectoryExists(storage_path('app/temp'));

        try {
            // Baixa o arquivo ZIP da release no GitHub
            $response = Http::timeout(120)
                ->withHeaders(['User-Agent' => 'Lunar-Base-Updater'])
                ->get($info['download_url']);

            if ($response->failed()) {
                throw new Exception("Falha ao baixar o arquivo de atualização do GitHub.");
            }

            File::put($tempZip, $response->body());

            // Extrai o arquivo ZIP
            $zip = new ZipArchive();
            if ($zip->open($tempZip) !== true) {
                throw new Exception("Não foi possível abrir o arquivo ZIP baixado.");
            }

            File::ensureDirectoryExists($tempExtract);
            $zip->extractTo($tempExtract);
            $zip->close();

            // Normaliza a subpasta interna criada automaticamente pelo GitHub
            $sourcePath = $tempExtract;
            foreach (File::directories($tempExtract) as $dir) {
                if (File::exists($dir . '/composer.json')) {
                    $sourcePath = $dir;
                    break;
                }
            }

            // -----------------------------------------------------------------
            // CICLO DE VIDA: Descobre os scripts pendentes e roda os hooks BEFORE
            // -----------------------------------------------------------------
            $pendingUpdates = $this->getPendingUpdateScripts($sourcePath, $currentVersion, $targetVersion);

            foreach ($pendingUpdates as $ver => $updateObj) {
                if (method_exists($updateObj, 'before')) {
                    logger()->info("[Update v{$ver}] Executando rotina 'before'...");
                    $updateObj->before();
                }
            }

            // Backup do banco SQLite se existir em database/database.sqlite
            $sqliteFile = base_path('database/database.sqlite');
            $sqliteBackup = storage_path('app/temp/database_sqlite_backup.sqlite');
            if (File::exists($sqliteFile)) {
                File::copy($sqliteFile, $sqliteBackup);
            }

            // Atualiza as pastas estruturais de código do Core esvaziando antes
            $coreFoldersToReplace = ['app', 'routes', 'resources', 'database', 'lang'];
            foreach ($coreFoldersToReplace as $folder) {
                $src  = $sourcePath . '/' . $folder;
                $dest = base_path($folder);

                if (File::exists($src)) {
                    File::deleteDirectory($dest);
                    File::copyDirectory($src, $dest);
                }
            }

            // Restaura o banco SQLite se ele existia
            if (File::exists($sqliteBackup)) {
                File::copy($sqliteBackup, $sqliteFile);
                File::delete($sqliteBackup);
            }

            // 1. Atualiza a pasta CONFIG DO CORE (config/core)
            if (File::exists($sourcePath . '/config/core')) {
                $targetCoreConfig = base_path('config/core');
                File::deleteDirectory($targetCoreConfig);
                File::copyDirectory($sourcePath . '/config/core', $targetCoreConfig);
            }

            // 2. Arquivos de config da raiz do projeto (app.php, database.php, site.php, pontes...)
            // Só são copiados da release se NÃO existirem localmente na instalação do cliente
            if (File::exists($sourcePath . '/config')) {
                foreach (File::files($sourcePath . '/config') as $file) {
                    $targetFile = base_path('config/' . $file->getFilename());
                    if (!File::exists($targetFile)) {
                        File::copy($file->getPathname(), $targetFile);
                    }
                }
            }

            // Atualiza arquivos essenciais do Bootstrap (providers.php e app.php)
            $bootstrapFiles = ['providers.php', 'app.php'];
            foreach ($bootstrapFiles as $bFile) {
                $sourceBFile = $sourcePath . '/bootstrap/' . $bFile;
                $targetBFile = base_path('bootstrap/' . $bFile);

                if (File::exists($sourceBFile)) {
                    File::ensureDirectoryExists(base_path('bootstrap'));
                    File::copy($sourceBFile, $targetBFile);
                }
            }

            // Sincroniza arquivos utilitários da raiz
            $rootFiles = ['VERSION', 'CHANGELOG.md', '.env.example', 'usecomposer.sh'];
            foreach ($rootFiles as $rFile) {
                $sourceRFile = $sourcePath . '/' . $rFile;
                if (File::exists($sourceRFile)) {
                    File::copy($sourceRFile, base_path($rFile));
                }
            }

            // Atualiza os assets da pasta public sem apagar uploads do usuário
            if (File::exists($sourcePath . '/public')) {
                File::copyDirectory($sourcePath . '/public', base_path('public'));
            }

            // Verifica e atualiza pacotes do Composer (Apenas se o lock mudou!)
            $oldLock = base_path('composer.lock');
            $newLock = $sourcePath . '/composer.lock';
            $needsComposerUpdate = false;

            if (File::exists($newLock)) {
                if (!File::exists($oldLock) || File::hash($oldLock) !== File::hash($newLock)) {
                    $needsComposerUpdate = true;
                }
                File::copy($newLock, $oldLock);
            }

            if (File::exists($sourcePath . '/composer.json')) {
                File::copy($sourcePath . '/composer.json', base_path('composer.json'));
            }

            if ($needsComposerUpdate) {
                logger()->info("Alteração no composer.lock detectada. Rodando atualização de pacotes...");

                $isExecDisabled = !function_exists('exec')
                    || in_array('exec', array_map('trim', explode(',', (string) ini_get('disable_functions'))));

                if ($isExecDisabled) {
                    logger()->warning("Função exec() desabilitada no servidor. O composer install não pôde ser executado automaticamente.");

                    if (request()->hasSession()) {
                        session()->flash('warning', "Atenção: A função <code>exec()</code> está desabilitada neste servidor. O <code>composer install</code> da nova versão precisa ser executado manualmente.");
                    }
                } else {
                    $output = [];
                    $returnCode = 0;

                    if (PHP_OS_FAMILY === 'Windows') {
                        exec("composer install --no-dev 2>&1", $output, $returnCode);
                    } else {
                        $useComposerScript = base_path('usecomposer.sh');

                        if (File::exists($useComposerScript)) {
                            exec("bash \"" . $useComposerScript . "\" install --no-dev 2>&1", $output, $returnCode);
                        } else {
                            exec("composer install --no-dev 2>&1", $output, $returnCode);
                        }
                    }

                    if ($returnCode !== 0) {
                        $errorOutput = implode("\n", $output);
                        logger()->error("Falha ao executar composer install. Código: {$returnCode}. Saída:\n{$errorOutput}");

                        if (request()->hasSession()) {
                            session()->flash('warning', "Atenção: A atualização de dependências via Composer retornou um erro. Verifique os logs do sistema.");
                        }
                    }
                }
            }

            // Roda migrações do banco
            Artisan::call('migrate', ['--force' => true]);

            // -----------------------------------------------------------------
            // CICLO DE VIDA: Roda os hooks AFTER (com código novo e banco prontos)
            // -----------------------------------------------------------------
            foreach ($pendingUpdates as $ver => $updateObj) {
                if (method_exists($updateObj, 'after')) {
                    logger()->info("[Update v{$ver}] Executando rotina 'after'...");
                    $updateObj->after();
                }
            }

            // Limpa os caches do Laravel e otimiza
            Artisan::call('optimize:clear');

            // Garante que o link simbólico do storage continue ativo
            if (!File::exists(public_path('storage'))) {
                Artisan::call('storage:link');
            }

            // Limpa a chave correta de cache da release para refletir na hora a nova versão
            Cache::forget('lunar_github_latest_release');

            return true;
        } catch (Exception $e) {
            logger()->error("Erro ao aplicar atualização do Core: " . $e->getMessage());
            throw $e;
        } finally {
            File::deleteDirectory($tempExtract);
            File::delete($tempZip);
        }
    }
}
