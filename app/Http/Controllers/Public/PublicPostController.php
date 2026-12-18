<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Post;
use App\Models\Term;
use Illuminate\Http\Request;
use App\Helpers\ContentHelper;
use App\Support\PreviewHelper;

class PublicPostController extends Controller
{
    /**
     * Feed/listagem de posts: /blog
     */
    public function index(Request $request)
    {
        // Identifica que é a listagem do blog
        request()->route()->setParameter('resolved_entity', 'blog');

        $query = Post::with('thumbnail')->published()->feedOrder();

        if ($request->filled('term')) {
            $query->whereHas('terms', fn($q) => $q->where('slug', $request->input('term')));
        }

        $posts = $query->paginate(setting('reading.posts_max_items'));

        return view('public.blog.index', compact('posts'));
    }

    /**
     * Post individual: /blog/{slug}
     */
    public function show(string $slug)
    {
        $canPreview = PreviewHelper::canPreview();

        $post = Post::with(['thumbnail', 'terms.taxonomy'])
            ->when(!$canPreview, fn($q) => $q->published())
            ->where('slug', $slug)
            ->firstOrFail();

        $isLive = $post->status === 'published'
            && (!$post->published_at || $post->published_at->isPast());

        // Se não estiver publicado no ar e não tiver assinatura temporária válida,
        // valida se o usuário logado realmente pode gerenciar ESTE post específico
        if (!$isLive && !PreviewHelper::hasValidSignature(request()) && !$post->canBeManagedBy()) {
            abort(404);
        }

        $isPreview = $canPreview && !$isLive;

        // Injeta o modelo de post e flag de preview na rota ativa
        request()->route()->setParameter('resolved_entity', $post);
        request()->route()->setParameter('is_preview', $isPreview);

        $post->content = ContentHelper::parseShortcodes($post->content);

        $template = $post->template ?? config('postTemplates.default', 'default');

        $response = response()->view('public.post-templates.' . $template, compact('post', 'isPreview'));

        if ($isPreview) {
            $response->header('X-Robots-Tag', 'noindex, nofollow')
                     ->header('Cache-Control', 'no-store, private');
        }

        return $response;
    }

    /**
     * Listagem filtrada por taxonomia: /blog/{taxonomy}/{term}
     */
    public function byTerm(string $taxonomySlug, string $termSlug)
    {
        // Identifica que é uma listagem de blog por termo
        request()->route()->setParameter('resolved_entity', 'blog');

        $term = Term::whereHas('taxonomy', fn($q) => $q->where('slug', $taxonomySlug))
            ->where('slug', $termSlug)
            ->firstOrFail();

        $posts = Post::with('thumbnail')
            ->published()
            ->byTerm($taxonomySlug, $termSlug)
            ->feedOrder()
            ->paginate(setting('reading.posts_max_items'));

        return view('public.blog.term', compact('posts', 'term'));
    }
}
