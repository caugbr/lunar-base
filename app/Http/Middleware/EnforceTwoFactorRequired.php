<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnforceTwoFactorRequired
{
    public function handle(Request $request, Closure $next): Response
    {
        // Só atua em rotas sob /admin
        if (!$request->is('admin', 'admin/*')) {
            return $next($request);
        }

        $user = Auth::user();

        // Não logado ou sem permissão de admin (ex: guest): deixa auth / CheckPermission agir normalmente
        if (!$user || !$user->hasPermission('view-dashboard')) {
            return $next($request);
        }
        // dd(['ok', $user, $user->hasPermission('view-dashboard')]);

        if (
            !dbAvailable('settings')
            || !setting('auth.2fa_enabled', false)
            || !setting('auth.2fa_required', false)
            || $user->hasTwoFactorEnabled()
        ) {
            return $next($request);
        }

        // Rotas internas de background que nunca devem ser bloqueadas nem contar acesso
        if ($request->routeIs('admin.heartbeat', 'admin.themes.clear_preview', 'admin.notices.dismiss')) {
            return $next($request);
        }

        $maxLogins = max(0, (int) setting('auth.2fa_req_max_logins', 3));
        $counts = getOption('two_factor_grace_logins', []);
        $counts = is_array($counts) ? $counts : [];
        $userKey = (string) $user->id;
        $currentCount = (int) ($counts[$userKey] ?? 0);

        // Conta 1 vez por sessão (e respeita reconexões via interim login)
        if (!session('2fa_grace_counted', false)) {
            if ($currentCount <= $maxLogins) {
                $currentCount++;
                $counts[$userKey] = $currentCount;
                setOption('two_factor_grace_logins', $counts);
            }

            session(['2fa_grace_counted' => true]);
        }

        $isBlocked = $currentCount > $maxLogins;

        if ($isBlocked) {
            // Se não está no /admin/profile, bloqueia e redireciona para lá
            if (!$request->routeIs('admin.profile.*')) {
                if ($request->expectsJson()) {
                    return response()->json([
                        'message' => 'É obrigatório ativar a autenticação em dois fatores (2FA) para continuar.',
                    ], 403);
                }

                return redirect()->route('admin.profile.edit');
            }

            // Já está no /admin/profile: mantém aviso fixo em todo GET até ativar
            if ($request->isMethod('GET') && !session()->has('warning')) {
                $setupUrl = route('two-factor.setup');
                session()->now(
                    'warning',
                    "Seu prazo para configurar a autenticação em dois fatores (2FA) expirou. Ative o 2FA abaixo para liberar o acesso ao painel."
                );
            }

            return $next($request);
        }

        // Dentro da carência: exibe o aviso em qualquer tela GET da admin até ativar o 2FA
        if ($request->isMethod('GET') && !$request->expectsJson() && !session()->has('warning')) {
            $remaining = $maxLogins - $currentCount;
            $link = '';

            if (!$request->routeIs('admin.profile.*')) {
                $profileUrl = route('admin.profile.edit');
                $link = " <a href=\"{$profileUrl}\">Configurar 2FA</a>";
            }

            if ($remaining > 0) {
                $vezes = $remaining === 1 ? 'mais <strong>1 vez</strong>' : "mais <strong>{$remaining} vezes</strong>";
                $msg = "A autenticação em dois fatores (2FA) é obrigatória. Você ainda poderá acessar o painel {$vezes} antes do bloqueio.{$link}";
            } else {
                $msg = "Este é o seu <strong>último acesso</strong> antes do bloqueio. Configure o 2FA agora para não perder o acesso ao painel.{$link}";
            }

            session()->now('warning', $msg);
        }

        return $next($request);
    }
}
