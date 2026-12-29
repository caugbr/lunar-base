<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\File;

return new class extends Migration
{
    /**
     * Executado pelo updater antigo via Artisan::call('migrate')
     */
    public function up(): void
    {
        // Se o script de atualização da 2.38.0 existir, executa o after() dele!
        $updateScript = app_path('Updates/Update_2.38.0.php');

        if (File::exists($updateScript)) {
            $update = require $updateScript;
            if (is_object($update) && method_exists($update, 'after')) {
                $update->after();
            }
        }
    }

    public function down(): void
    {
        // Não requer rollback
    }
};
