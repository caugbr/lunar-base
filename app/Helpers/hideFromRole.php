<?php

if (!function_exists('hiddenForRole')) {
    /**
     * Retorna os labels que devem ser ocultados para o papel atual (ou para todos).
     */
    function hiddenForRole(string $configKey, ?string $role = null): array
    {
        $config = config($configKey, []);

        if (!is_array($config) || empty($config)) {
            return [];
        }

        // 1. Itens globais: lista simples (chaves numéricas) como ['Domínios']
        $hidden = [];
        foreach ($config as $key => $value) {
            if (is_int($key) && is_string($value)) {
                $hidden[] = $value;
            }
        }

        // Opcional: suporte também à chave curinga '*'
        if (isset($config['*'])) {
            $hidden = array_merge($hidden, (array) $config['*']);
        }

        // 2. Itens específicos do papel ativo
        $resolvedRole = $role ?? auth()->user()?->activeRole();

        if ($resolvedRole && isset($config[$resolvedRole])) {
            $hidden = array_merge($hidden, (array) $config[$resolvedRole]);
        }

        return array_values(array_unique(array_filter($hidden, 'is_string')));
    }
}

if (!function_exists('isHiddenForRole')) {
    /**
     * Verifica se um item (pelo label) está oculto na config informada.
     */
    function isHiddenForRole(string $configKey, string $label, ?string $role = null): bool
    {
        return in_array($label, hiddenForRole($configKey, $role), true);
    }
}
