<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ForgotPasswordController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\PageController;
use App\Http\Controllers\Admin\PostController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\MediaController;
use App\Http\Controllers\Admin\TaxonomyController;
use App\Http\Controllers\Admin\TermController;
use App\Http\Controllers\Admin\ReferenceController;
use App\Http\Controllers\Admin\PluginController;
use App\Http\Controllers\Admin\PluginMarketplaceController;
use App\Http\Controllers\Admin\ThemeController;
use App\Http\Controllers\Admin\ThemeMarketplaceController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboard;
use App\Http\Controllers\ProfileController as EditorProfileController;
use App\Http\Controllers\Admin\UpdateController;
use App\Http\Controllers\Admin\ContentTransferController;
use App\Http\Controllers\Admin\HeartbeatController;
use App\Http\Controllers\Admin\ContentLockController;
use App\Http\Controllers\Admin\NoticeController;
use App\Models\Theme;
use Illuminate\Support\Facades\Artisan;

// ========== ROTAS PÚBLICAS ==========
Route::get('/login', [AuthController::class, 'showLogin'])
    // ->middleware(['guest', \App\Http\Middleware\NoCache::class])
    // ->middleware(\App\Http\Middleware\NoCache::class)
    ->name('login');
Route::post('/login', [AuthController::class, 'login']);
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Recuperação de Senha
Route::get('/forgot-password', [ForgotPasswordController::class, 'showLinkRequestForm'])->name('password.request');
Route::post('/forgot-password', [ForgotPasswordController::class, 'sendResetLinkEmail'])->name('password.email');
Route::get('/reset-password/{token}', [ForgotPasswordController::class, 'showResetForm'])->name('password.reset');
Route::post('/reset-password', [ForgotPasswordController::class, 'reset'])->name('password.update');

// Theme preview
Route::post('/admin/themes/clear-preview', function () {
    $previewThemeFolder = session('preview_theme');

    if ($previewThemeFolder) {
        // Verifica se esse tema NÃO é o tema oficial ativo (para não deslinkar o tema principal por engano)
        $isActiveOfficial = Theme::where('folder_name', $previewThemeFolder)
            ->where('is_active', true)
            ->exists();

        if (!$isActiveOfficial) {
            try {
                // REMOVE O LINK SIMBÓLICO
                Artisan::call('theme:link', [
                    'theme' => $previewThemeFolder,
                    '--unlink' => true
                ]);
            } catch (\Throwable $e) {
                \Log::error('O link do tema temporário não pôde ser removido', ["tema" => $previewThemeFolder, "erro" => $e]);
            }
        }

        // Limpa a sessão
        session()->forget('preview_theme');
    }

    return response()->json(['success' => true]);
})->name('admin.themes.clear_preview');

$middlewares = ['auth', 'permission:view-dashboard'];
if (dbAvailable('settings') && setting('auth.verify_email', false)) {
    $middlewares[] = 'verified';
}

// ========== ROTAS PROTEGIDAS DA ADMIN ==========
Route::middleware($middlewares)->prefix('admin')->name('admin.')->group(function () {
    // Perfil (ambos editam seu próprio perfil)
    Route::get('/profile', [EditorProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [EditorProfileController::class, 'update'])->name('profile.update');

    // ========== AVISOS DO SISTEMA (NOTICES) ==========
    // Rota de descarte pelo botão "X" (Acessível por qualquer usuário logado no painel)
    Route::post('/notices/{id}/dismiss', [NoticeController::class, 'dismiss'])
        ->name('notices.dismiss');
    Route::post('notices/{id}/reset-dismissals', [NoticeController::class, 'resetDismissals'])
        ->name('notices.reset-dismissals');

    // CRUD Administrativo (Apenas para quem gerencia o sistema / admin)
    Route::middleware(['permission:manage-settings'])->prefix('notices')->name('notices.')->group(function () {
        Route::get('/', [NoticeController::class, 'index'])->name('index');
        Route::get('/create', [NoticeController::class, 'create'])->name('create');
        Route::post('/', [NoticeController::class, 'store'])->name('store');
        Route::get('/{id}/edit', [NoticeController::class, 'edit'])->name('edit');
        Route::put('/{id}', [NoticeController::class, 'update'])->name('update');
        Route::delete('/{id}', [NoticeController::class, 'destroy'])->name('destroy');
    });

    // Plugins (Apenas Admin)
    Route::middleware(['role:admin'])->group(function () {
        Route::get('plugins', [PluginController::class, 'index'])->name('plugins.index');
        Route::post('plugins/{plugin}/toggle', [PluginController::class, 'toggle'])->name('plugins.toggle');
        Route::post('plugins/toggle-all/{status}', [PluginController::class, 'toggleAll'])
            ->name('plugins.toggle_all')
            ->where('status', '0|1');

        // Marketplace de Plugins
        Route::get('plugins/marketplace', [PluginMarketplaceController::class, 'index'])->name('plugins.marketplace.index');
        Route::post('plugins/marketplace/install', [PluginMarketplaceController::class, 'installBatch'])->name('plugins.marketplace.install');
        Route::post('plugins/marketplace/refresh', [PluginMarketplaceController::class, 'refresh'])->name('plugins.marketplace.refresh');
        Route::delete('plugins/marketplace/remove/{folder}', [PluginMarketplaceController::class, 'remove'])->name('plugins.marketplace.remove');
        Route::delete('plugins/marketplace/remove-inactive', [PluginMarketplaceController::class, 'removeInactive'])
            ->name('plugins.marketplace.remove-inactive');

        // Temas
        Route::get('themes', [ThemeController::class, 'index'])->name('themes.index');
        Route::post('themes/{theme}/toggle', [ThemeController::class, 'toggle'])->name('themes.toggle');
        Route::get('themes/{theme}/screenshot', [ThemeController::class, 'screenshot'])->name('themes.screenshot');

        // Marketplace de Temas
        Route::get('themes/marketplace', [ThemeMarketplaceController::class, 'index'])->name('themes.marketplace.index');
        Route::post('themes/marketplace/install', [ThemeMarketplaceController::class, 'installBatch'])->name('themes.marketplace.install');
        Route::post('themes/marketplace/refresh', [ThemeMarketplaceController::class, 'refresh'])->name('themes.marketplace.refresh');
        Route::delete('themes/marketplace/remove/{folder}', [ThemeMarketplaceController::class, 'remove'])->name('themes.marketplace.remove');
        Route::delete('themes/marketplace/remove-inactive', [PluginMarketplaceController::class, 'removeInactive'])
            ->name('themes.marketplace.remove-inactive');
    });

    // Dashboard
    Route::get('/dashboard', [AdminDashboard::class, 'index'])->name('dashboard.index');

    // Update
    Route::prefix('system')->name('system.')->middleware(['role:admin'])->group(function () {
        Route::post('update/apply', [UpdateController::class, 'apply'])->name('update.apply');
        Route::post('update/check', [UpdateController::class, 'check'])->name('update.check');
    });

    // Tools
    Route::middleware(['role:admin'])->group(function () {
        Route::view('tools', 'admin.tools.index')->name('tools.index');
        Route::get('tools/content-transfer', [ContentTransferController::class, 'index'])->name('tools.content-transfer.index');
        Route::post('tools/content-transfer/export', [ContentTransferController::class, 'export'])->name('tools.content-transfer.export');
        Route::post('tools/content-transfer/import', [ContentTransferController::class, 'import'])->name('tools.content-transfer.import');
    });

    // Heartbeat
    Route::post('/heartbeat', [HeartbeatController::class, 'pulse'])->name('heartbeat');

    // Rotas de controle de bloqueio de conteúdo
    Route::post('/content-lock/takeover', [ContentLockController::class, 'takeOver'])->name('content-lock.takeover');
    Route::post('/content-lock/release', [ContentLockController::class, 'release'])->name('content-lock.release');

    // Referências (Apenas Admin)
    Route::middleware(['role:admin'])->group(function () {
        Route::get('reference', [ReferenceController::class, 'index'])
            ->name('reference.index');
        Route::get('reference/shortcodes', [ReferenceController::class, 'shortcodes'])
            ->name('shortcodes');
        Route::get('reference/hooks', [ReferenceController::class, 'hooks'])
            ->name('hooks');
        Route::get('reference/php-hooks', [ReferenceController::class, 'phpHooks'])
            ->name('php-hooks');
        Route::get('reference/roles-permissions', [ReferenceController::class, 'permissions'])
            ->name('roles-permissions');
        Route::get('admin/reference/hooks/sync', [ReferenceController::class, 'syncHooks'])->name('hooks.sync');
        Route::get('reference/logs', [ReferenceController::class, 'logs'])->name('logs');

        Route::prefix('system/update')->name('system.update.')->group(function () {
            Route::get('/', [UpdateController::class, 'index'])->name('index');
            Route::post('/apply', [UpdateController::class, 'apply'])->name('apply');
            Route::get('/check', [UpdateController::class, 'check'])->name('check');
        });
    });

    // Rotas da Lixeira de Páginas
    Route::post('pages/{id}/restore', [PageController::class, 'restore'])->name('pages.restore');
    Route::delete('pages/{id}/purge', [PageController::class, 'purge'])->name('pages.purge');
    Route::delete('pages/empty-trash', [PageController::class, 'emptyTrash'])->name('pages.empty_trash');

    // Páginas
    Route::resource('pages', PageController::class)
        ->middleware('permission:manage-pages,manage-own-pages');

    // Rotas da Lixeira de Posts
    Route::post('posts/{id}/restore', [PostController::class, 'restore'])->name('posts.restore');
    Route::delete('posts/{id}/purge', [PostController::class, 'purge'])->name('posts.purge');
    Route::delete('posts/empty-trash', [PostController::class, 'emptyTrash'])->name('posts.empty_trash');

    // Posts
    Route::resource('posts', PostController::class)
        ->middleware('permission:manage-posts,manage-own-posts');

    // Media Manager
    Route::get('media/data', [MediaController::class, 'data'])
        ->name('media.data')
        ->middleware('permission:manage-media,manage-own-media');
    Route::resource('media', MediaController::class)->except(['create', 'show'])
        ->parameters(['media' => 'media'])
        ->middleware('permission:manage-media,manage-own-media');

    // Taxonomias
    Route::resource('taxonomies', TaxonomyController::class)
        ->middleware('permission:manage-taxonomies');
    Route::resource('terms', TermController::class)
        ->middleware('permission:manage-taxonomies,manage-tax-terms');

    // Dependency management
    Route::post('addons/install-dependency', [App\Http\Controllers\Admin\AddonDependencyController::class, 'install'])
        ->name('addons.install_dependency')
        ->middleware('auth');

    // Rotas restritas ao Administrador
    Route::middleware(['role:admin'])->group(function () {
        // CRUD de usuários (só admin)
        Route::resource('users', UserController::class);

        // Configurações
        Route::get('settings', [SettingController::class, 'index'])->name('settings.index');
        Route::post('settings', [SettingController::class, 'update'])->name('settings.update');
    });

    // Switch roles
    Route::post('/active-role/switch', [\App\Http\Controllers\Admin\ActiveRoleController::class, 'switch'])
        ->name('active-role.switch');
});
