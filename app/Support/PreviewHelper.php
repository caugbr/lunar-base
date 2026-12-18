<?php

namespace App\Support;

use Illuminate\Http\Request;

class PreviewHelper
{
    /**
     * Verifica se a requisição atual pode visualizar rascunhos/não publicados.
     */
    public static function canPreview(?Request $request = null): bool
    {
        $request ??= request();

        if (!$request->boolean('preview')) {
            return false;
        }

        // 1. Usuário autenticado com permissão
        if (auth()->check()) {
            $user = auth()->user();

            if ($user->hasPermission(['manage-posts', 'manage-own-posts', 'manage-pages', 'manage-own-pages'])) {
                return true;
            }
        }

        // 2. Link temporário assinado (para qualquer visitante, logado ou não)
        return self::hasValidSignature($request);
    }

    /**
     * Gera uma URL temporária de preview para compartilhar com terceiros.
     *
     * @param string $url URL completa ou caminho relativo (ex: url('/blog/meu-post'))
     * @param int $minutes Validade em minutos (padrão: 24 horas)
     */
    public static function makeTemporaryUrl(string $url, ?int $minutes = null): string
    {
        $minutes ??= max(1, (int) setting('navigation.public_preview_minutes', 1440));

        $path = self::normalizePath($url);
        $expires = now()->addMinutes($minutes)->timestamp;
        $signature = self::sign($path, $expires);

        $separator = str_contains($url, '?') ? '&' : '?';

        return $url . $separator . http_build_query([
            'preview'   => 1,
            'expires'   => $expires,
            'signature' => $signature,
        ]);
    }

    public static function hasValidSignature(Request $request): bool
    {
        // Se a configuração pública estiver desligada, nenhum link temporário funciona sem login
        if (!setting('reading.public_preview', false)) {
            return false;
        }

        $expires = (int) $request->query('expires', 0);
        $signature = (string) $request->query('signature', '');

        if ($expires <= 0 || $signature === '') {
            return false;
        }

        if (now()->timestamp > $expires) {
            return false;
        }

        $expected = self::sign(self::normalizePath($request->path()), $expires);

        return hash_equals($expected, $signature);
    }

    protected static function sign(string $path, int $expires): string
    {
        return hash_hmac('sha256', "{$path}|{$expires}", (string) config('app.key'));
    }

    protected static function normalizePath(string $urlOrPath): string
    {
        $path = parse_url($urlOrPath, PHP_URL_PATH) ?? $urlOrPath;

        return trim($path, '/');
    }
}
