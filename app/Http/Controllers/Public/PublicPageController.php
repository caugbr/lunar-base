<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Page;
use App\Helpers\ContentHelper;
use App\Support\PreviewHelper;

class PublicPageController extends Controller
{
    /**
     * Exibe uma página a partir do slug.
     */
    public function show($slug, ?Page $prefetchedPage = null)
    {
        $canPreview = PreviewHelper::canPreview();

        $page = $prefetchedPage ?? Page::where('slug', $slug)
            ->whereNull('namespace')
            ->when(!$canPreview, fn($q) => $q->published())
            ->first();

        if ($page) {
            return $this->renderPage($page, $canPreview);
        }

        abort(404);
    }

    /**
     * Exibe uma página com namespace.
     * URL: /page/namespace/page_slug
     */
    public function showNamespaced($namespace, $slug, ?Page $prefetchedPage = null)
    {
        $canPreview = PreviewHelper::canPreview();

        $page = $prefetchedPage ?? Page::where('slug', $slug)
            ->where('namespace', $namespace)
            ->when(!$canPreview, fn($q) => $q->published())
            ->firstOrFail();

        return $this->renderPage($page, $canPreview);
    }

    /**
     * Renderiza a página com os elementos do site.
     */
    protected function renderPage(Page $page, bool $canPreview = false)
    {
        $isLive = $page->isPubliclyLive();

        if (!$isLive && !PreviewHelper::hasValidSignature(request()) && !$page->canBeManagedBy()) {
            abort(404);
        }

        $isPreview = $canPreview && !$isLive;

        // Injeta o modelo de página e flag de preview na rota ativa
        request()->route()->setParameter('resolved_entity', $page);
        request()->route()->setParameter('is_preview', $isPreview);

        $page->content = ContentHelper::parseShortcodes($page->content);

        $page->load(['children' => fn($q) => $q->published()]);

        $templateName = $page->template ?? config('pageTemplates.default');
        $template = 'public.page-templates.' . $templateName;

        $response = response()->view($template, compact('page', 'isPreview'));

        if ($isPreview) {
            $response->header('X-Robots-Tag', 'noindex, nofollow')
                     ->header('Cache-Control', 'no-store, private');
        }

        return $response;
    }
}
