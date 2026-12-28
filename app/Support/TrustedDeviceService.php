<?php

namespace App\Support;

use App\Models\User;
use App\Models\UserTrustedDevice;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Cookie;

class TrustedDeviceService
{
    public const COOKIE_NAME = 'trusted_device_token';

    /**
     * Verifica se o dispositivo atual possui um token de 2FA válido.
     */
    public static function isDeviceTrusted(Request $request, User $user): bool
    {
        $hours = (int) setting('auth.remember_device_hours', 0);
        if ($hours <= 0) {
            return false;
        }

        $plainToken = $request->cookie(self::COOKIE_NAME);
        if (!$plainToken) {
            return false;
        }

        $tokenHash = hash('sha256', $plainToken);

        // Busca o token válido para este usuário
        $trusted = UserTrustedDevice::where('user_id', $user->id)
            ->where('token_hash', $tokenHash)
            ->where('expires_at', '>', now())
            ->exists();

        return $trusted;
    }

    /**
     * Cria um novo token no banco e retorna o Cookie HTTP correspondente.
     */
    public static function createDeviceCookie(User $user, int $hours): Cookie
    {
        // 1. Limpa tokens expirados desse usuário para evitar acúmulo
        UserTrustedDevice::where('user_id', $user->id)
            ->where('expires_at', '<=', now())
            ->delete();

        // 2. Gera o token puro (que vai pro cookie) e o hash (que vai pro banco)
        $plainToken = Str::random(64);
        $tokenHash = hash('sha256', $plainToken);
        $expiresAt = now()->addHours($hours);

        UserTrustedDevice::create([
            'user_id' => $user->id,
            'token_hash' => $tokenHash,
            'expires_at' => $expiresAt,
        ]);

        // 3. Laravel espera o tempo de vida do cookie em MINUTOS
        $minutes = $hours * 60;

        return cookie(
            self::COOKIE_NAME,
            $plainToken,
            $minutes,
            null,
            null,
            config('session.secure', false),
            true, // HttpOnly
            false,
            'lax'
        );
    }
}
