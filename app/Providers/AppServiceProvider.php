<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\View;
use App\View\Composers\SiteComposer;
use Illuminate\Support\Facades\Blade;
use Illuminate\Pagination\Paginator;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Http\Request;
use Illuminate\Auth\Notifications\VerifyEmail; // Adicionado
use Illuminate\Notifications\Messages\MailMessage; // Adicionado
use App\Services\AssetManager;
use App\Services\ContentLockService;
use App\Models\AdminNotice;
use App\Models\Plugin;
use App\Services\AddonDependencyService;
// use Illuminate\Support\Facades\Event;
// use Illuminate\Routing\Events\RouteMatched;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Registra como Singleton para manter a fila durante todo o ciclo de vida da requisição
        $this->app->singleton(AssetManager::class, function () {
            return new AssetManager();
        });
    }

    public function boot(): void
    {
        // O "if" garante que o Laravel não quebre quando você rodar comandos no terminal (como php artisan migrate)
        if (!app()->runningInConsole() || app()->runningUnitTests()) {

            Paginator::defaultView('vendor.pagination.custom');

            // Adiciona menu e legal pages
            View::composer('public.*', SiteComposer::class);

            /**
             * Diretiva @onceAsset($id)
             */
            Blade::if('onceAsset', function (string $id) {
                return app(AssetManager::class)->once($id);
            });

            RateLimiter::for('api', function (Request $request) {
                return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
            });

            // Personaliza o e-mail nativo de verificação para usar a sua view Blade (emails.verify-email)
            VerifyEmail::toMailUsing(function (object $notifiable, string $url) {
                return (new MailMessage)
                    ->subject('Confirme seu e-mail - ' . setting('general.site_name', config('app.name')))
                    ->view('emails.verify-email', [
                        'url'  => $url,
                        'user' => $notifiable,
                    ]);
            });

            // Configura o SMTP dinamicamente usando os seus dados de settings
            try {
                if (function_exists('setting')) {
                    $mailHost = setting('mail.mail_host');

                    if (!empty($mailHost)) {
                        Config::set('mail.default', 'smtp');
                        Config::set('mail.mailers.smtp.host', $mailHost);
                        Config::set('mail.mailers.smtp.port', setting('mail.mail_port', 587));
                        Config::set('mail.mailers.smtp.encryption', setting('mail.mail_encryption', 'tls'));
                        Config::set('mail.mailers.smtp.username', setting('mail.mail_username'));
                        Config::set('mail.mailers.smtp.password', setting('mail.mail_password'));
                        Config::set('mail.from.address', setting('mail.mail_from_address'));
                        Config::set('mail.from.name', setting('mail.mail_from_name'));
                    }
                }
            } catch (\Throwable $e) {
                // Evita quebrar comandos Artisan caso o banco ainda não tenha sido migrado
            }

            // Conecta o ContentLock ao barramento do Heartbeat
            addFilter('heartbeat_pulse', function ($response, $clientData, $user) {
                return ContentLockService::handleHeartbeat($response, $clientData, $user);
            });


            // Check plugin / theme dependencies
            addFilter('plugin_activation', function ($canActivate, Plugin $plugin) {
                if ($canActivate === false) {
                    return false;
                }

                $missing = app(AddonDependencyService::class)->getPluginComposerDependencies($plugin);

                return empty($missing);
            });

            addFilter('plugin_activation_blocked_msg', function ($message, Plugin $plugin) {
                $service = app(AddonDependencyService::class);
                $missing = $service->getPluginComposerDependencies($plugin);

                // Se o bloqueio não foi por pacote Composer, mantém a mensagem original/de outros filtros
                if (empty($missing)) {
                    return $message;
                }

                $command = $service->buildComposerCommand($missing);

                return view('admin.addons.partials.composer-blocked-alert', [
                    'plugin'  => $plugin,
                    'missing' => $missing,
                    'command' => $command,
                ])->render();
            });
        }

        // Diretivas Blade estilo WordPress
        Blade::directive('headerAssets', function () {
            return "<?php
            echo app(\\App\Services\\AssetManager::class)->renderStyles();
            echo app(\\App\Services\\AssetManager::class)->renderScripts(false);
            ?>";
        });

        Blade::directive('footerAssets', function () {
            return "<?php echo app(\\App\Services\\AssetManager::class)->renderScripts(true); ?>";
        });

        // Registra a diretiva @permission(...)
        Blade::if('permission', function ($permissions) {
            return auth()->check() && auth()->user()->hasPermission($permissions);
        });

        // Registra a diretiva @isRole(...)
        Blade::if('isRole', function ($role) {
            return auth()->check() && auth()->user()->hasRole($role);
        });

        // // Aplica a tradução para o idioma atual do site
        // ConfigTranslator::apply();

        // Notificações na admin
        View::composer('components.admin-alert', function ($view) {
            if (!auth()->check() || !dbAvailable('admin_notices')) {
                $view->with('persistentNotices', collect());
                return;
            }

            $user = auth()->user();

            $activeNotices = AdminNotice::where('is_active', true)
                ->where(function ($query) {
                    $query->whereNull('expires_at')
                        ->orWhere('expires_at', '>', now());
                })
                ->whereDoesntHave('dismissals', function ($query) use ($user) {
                    $query->where('user_id', $user->id);
                })
                ->get()
                ->filter(function ($notice) use ($user) {
                    if ($notice->target_type === 'all') return true;
                    // if ($notice->target_type === 'roles') return in_array($user->role, $notice->target_values ?? [], true);
                    if ($notice->target_type === 'roles') return $user->hasAssignedRole($notice->target_values ?? []);
                    if ($notice->target_type === 'users') return in_array($user->id, $notice->target_values ?? [], true);
                    return false;
                });

            $view->with('persistentNotices', $activeNotices);
        });

        // Salva opções de robots para qualquer tipo
        addAction('publication_saved', function ($model, $type) {
            if (request()->has('robots_index')) {
                $payload = [
                    'index'  => (bool) request('robots_index'),
                    'follow' => (bool) request('robots_follow'),
                ];

                setOption("robots_{$type}_{$model->id}", $payload, 'json');
            }
        });

        $this->loadAddonsHelpers();

        // Switch roles
        \App\Support\HookManager::register('admin.header_user_start', function () {
            return view('admin.partials.role-switcher')->render();
        }, 'Core Role Switcher');
    }

    protected function loadAddonsHelpers(): void
    {
        $projectRoot = base_path();

        $pluginsHelpers = glob($projectRoot . '/plugins/*/HelperFunctions/*.php') ?: [];
        $themesHelpers  = glob($projectRoot . '/themes/*/HelperFunctions/*.php') ?: [];
        $helpers        = array_merge($pluginsHelpers, $themesHelpers);

        foreach ($helpers as $helperFile) {
            $info = addonInfo($helperFile);

            // Só dá require se o plugin ou tema estiver de fato ATIVO no banco!
            if ($info['type'] === 'plugin' && ! isPluginActive($info['folder_name'])) {
                continue;
            }

            if ($info['type'] === 'theme' && ! isThemeActive($info['folder_name'])) {
                continue;
            }

            if (is_file($helperFile)) {
                require_once $helperFile;
            }
        }

        // Ponto em que os arquivos helper de plugins estão carregados
        doAction('plugin_helpers');
    }
}
