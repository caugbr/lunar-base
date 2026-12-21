<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

if (!function_exists('adminBodyClass')) {
    /**
     * Gera a lista de classes CSS para o elemento <body> do painel administrativo.
     *
     * Inclui a classe base do tema ('lunar-base'), o estado de rolagem do cabeçalho
     * configurado em 'navigation.scrolling_header' e uma classe semântica baseada no
     * nome da rota atual (removendo o prefixo 'admin.' e o sufixo '.index', e
     * substituindo pontos por hífens). Caso a rota não possua nome, utiliza o path
     * da URL como fallback.
     *
     * Exemplos de saída:
     * - Rota 'admin.dashboard.index' -> 'lunar-base-admin dashboard'
     * - Rota 'admin.posts.edit'      -> 'lunar-base-admin posts-edit'
     * - URL '/admin/relatorios'      -> 'lunar-base-admin relatorios'
     *
     * @param  array<int, string>|string  $extra  Classes CSS adicionais (array ou string separada por espaços).
     * @return string String com as classes CSS únicas separadas por espaço.
     */
    function adminBodyClass(array|string $extra = []): string
    {
        $cls = ['lunar-base-admin'];

        $scrollingHeader = (bool) setting('navigation.scrolling_header', true);
        if ($scrollingHeader) {
            $cls[] = 'scrolling-header';
        }

        $routeName = Route::currentRouteName();

        if (!empty($routeName)) {
            $context = preg_replace('/^admin\./', '', $routeName);
            $context = preg_replace('/\.index$/', '', $context);
        } else {
            // Fallback para URL (já removendo o prefixo admin/ se houver)
            $path = trim(request()->path(), '/');
            $context = preg_replace('#^admin(?:/|$)#', '', $path) ?: 'admin';
        }

        $contextClass = Str::slug(str_replace(['.', '/'], '-', $context));
        if ($contextClass !== '') {
            $cls[] = $contextClass;
        }

        $extraClasses = is_array($extra)
            ? $extra
            : preg_split('/\s+/', trim($extra), -1, PREG_SPLIT_NO_EMPTY);

        foreach ($extraClasses as $class) {
            if (is_string($class) && $class !== '') {
                $cls[] = $class;
            }
        }

        return implode(' ', array_unique($cls));
    }
}

if (!function_exists('bodyClass')) {
    /**
     * Gera a lista de classes CSS para o elemento <body> do frontend público.
     *
     * Converte o path da URL atual em uma classe CSS semântica em formato slug
     * (substituindo barras e pontos por hífens). A raiz '/' é convertida para 'home'
     * e paths iniciados por dígitos recebem o prefixo 'n-' para garantir um
     * seletor CSS válido.
     *
     * Exemplos de saída:
     * - URL '/'                 -> 'lunar-base home'
     * - URL '/sobre'            -> 'lunar-base sobre'
     * - URL '/blog/meu-post'    -> 'lunar-base blog-meu-post'
     * - URL '/2026/lancamentos' -> 'lunar-base n-2026-lancamentos'
     *
     * @param  array<int, string>|string  $extra  Classes CSS adicionais (array ou string separada por espaços).
     * @return string String com as classes CSS únicas separadas por espaço.
     */
    function bodyClass(array|string $extra = []): string
    {
        $cls = ['lunar-base'];

        $path = trim(request()->path(), '/');
        $context = $path === '' ? 'home' : $path;

        $pathClass = Str::slug(str_replace(['.', '/'], '-', $context));
        if ($pathClass !== '') {
            // Protege caso uma URL pública comece com número (ex: /2026/meu-post)
            if (ctype_digit($pathClass[0])) {
                $pathClass = 'n-' . $pathClass;
            }
            $cls[] = $pathClass;
        }

        $extraClasses = is_array($extra)
            ? $extra
            : preg_split('/\s+/', trim($extra), -1, PREG_SPLIT_NO_EMPTY);

        foreach ($extraClasses as $class) {
            if (is_string($class) && $class !== '') {
                $cls[] = $class;
            }
        }

        return implode(' ', array_unique($cls));
    }
}
