<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use App\Traits\HasPreviewUrl;

class Post extends Model
{
    use HasFactory, SoftDeletes, HasPreviewUrl;

    protected $table = 'posts';

    protected $fillable = [
        'title',
        'slug',
        'content',
        'content_json',
        'excerpt',
        'author_id',
        'status',
        'template',
        'featured',
        'sticky',
        'published_at',
        'thumbnail_id',
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
        'published_at' => 'datetime',
        'featured' => 'boolean',
        'sticky' => 'boolean',
    ];


    /**
     * Escopo que filtra automaticamente posts visíveis pelo usuário logado
     */
    public function scopeForCurrentUser(Builder $query): Builder
    {
        $user = auth()->user();

        // Se não tiver logado ou se tiver permissão plena, não filtra nada
        if (!$user || $user->hasPermission('manage-posts')) {
            return $query;
        }

        // Se só gerencia os próprios posts, isola pelo autor
        if ($user->hasPermission('manage-own-posts')) {
            return $query->where('author_id', $user->id);
        }

        // Se não tiver nenhuma permissão, barra tudo
        return $query->whereRaw('1 = 0');
    }

    /**
     * Helper para saber se o usuário pode gerenciar este post específico
     */
    public function canBeManagedBy(?User $user = null): bool
    {
        $user = $user ?? auth()->user();
        if (!$user) return false;

        if ($user->hasPermission('manage-posts')) return true;
        if ($user->hasPermission('manage-own-posts')) return $this->author_id === $user->id;

        return false;
    }

    // ==========================================
    // RELACIONAMENTOS
    // ==========================================

    public function author()
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function thumbnail()
    {
        return $this->belongsTo(Media::class, 'thumbnail_id');
    }

    // Galeria polimórfica (mesmo padrão das páginas)
    public function images()
    {
        return $this->morphMany(Media::class, 'mediaable');
    }

    // Taxonomias polimórficas (mesmo padrão das páginas)
    public function terms()
    {
        return $this->morphToMany(Term::class, 'termable', 'term_relationships');
    }

    public function meta()
    {
        return $this->hasMany(PostMeta::class, 'post_id');
    }

    // ==========================================
    // SCOPES
    // ==========================================

    /**
     * Apenas publicados E com published_at no passado (ou agora)
     */
    public function scopePublished($query)
    {
        return $query->where('status', 'published')
                     ->where(function ($q) {
                         $q->whereNull('published_at')
                           ->orWhere('published_at', '<=', now());
                     });
    }

    public function scopeDraft($query)
    {
        return $query->where('status', 'draft');
    }

    public function scopeScheduled($query)
    {
        return $query->where('status', 'published')
                     ->where('published_at', '>', now());
    }

    public function scopeFeatured($query)
    {
        return $query->where('featured', true);
    }

    public function scopeSticky($query)
    {
        return $query->where('sticky', true);
    }

    /**
     * Filtra posts que possuem um meta_key com meta_value específico
     * Uso: Post::byMeta('seo_title', 'Meu Título')->get()
     */
    public function scopeByMeta($query, string $metaKey, string $metaValue)
    {
        return $query->whereHas('meta', function ($q) use ($metaKey, $metaValue) {
            $q->where('meta_key', $metaKey)
            ->where('meta_value', $metaValue);
        });
    }

    /**
     * Filtra posts que possuem o meta_key (independente do valor)
     * Uso: Post::byMetaKey('seo_title')->get()
     */
    public function scopeByMetaKey($query, string $metaKey)
    {
        return $query->whereHas('meta', function ($q) use ($metaKey) {
            $q->where('meta_key', $metaKey);
        });
    }

    /**
     * Filtra posts por meta com operador customizado
     * Uso: Post::byMetaWhere('views', '>', '100')->get()
     */
    public function scopeByMetaWhere($query, string $metaKey, string $operator, string $metaValue)
    {
        return $query->whereHas('meta', function ($q) use ($metaKey, $operator, $metaValue) {
            $q->where('meta_key', $metaKey)
            ->where('meta_value', $operator, $metaValue);
        });
    }

    /**
     * Ordena posts por um meta_value (cast para decimal)
     * Uso: Post::orderByMeta('views', 'desc')->get()
     */
    public function scopeOrderByMeta($query, string $metaKey, string $direction = 'asc')
    {
        return $query->leftJoin('post_meta', function ($join) use ($metaKey) {
                $join->on('posts.id', '=', 'post_meta.post_id')
                    ->where('post_meta.meta_key', '=', $metaKey);
            })
            ->orderByRaw("CAST(post_meta.meta_value AS UNSIGNED) $direction")
            ->select('posts.*'); // evita colunas duplicadas no select
    }

    /**
     * Ordenação padrão do feed: sticky primeiro, depois published_at desc
     */
    public function scopeFeedOrder($query)
    {
        return $query->orderBy('sticky', 'desc')
                     ->orderBy('published_at', 'desc');
    }

    /**
     * Filtra posts por slug de taxonomia + slug de termo
     * Ex: Post::byTerm('categories', 'laravel')
     */
    public function scopeByTerm($query, string $taxonomySlug, string $termSlug)
    {
        return $query->whereHas('terms', function ($q) use ($taxonomySlug, $termSlug) {
            $q->where('slug', $termSlug)
              ->whereHas('taxonomy', function ($tq) use ($taxonomySlug) {
                  $tq->where('slug', $taxonomySlug);
              });
        });
    }

    // ==========================================
    // ACESSORS
    // ==========================================

    /**
     * URL pública do Post individual: ex: /post/meu-post (ou /blog/meu-post)
     */
    public function getUrlAttribute(): string
    {
        $postBase = setting('navigation.posts_base', 'post');
        return url("/{$postBase}/" . $this->slug);
    }

    /**
     * URL de listagem por termo: ex: /blog/categoria/laravel
     */
    public function getTermUrlAttribute(): ?string
    {
        $blogBase = setting('navigation.blog_base', 'blog');

        $firstTerm = $this->terms->first();
        if (!$firstTerm || !$firstTerm->taxonomy) {
            return null;
        }

        return url("/{$blogBase}/" . $firstTerm->taxonomy->slug . '/' . $firstTerm->slug);
    }

    /**
     * Status formatado
     */
    public function getStatusLabelAttribute(): string
    {
        return match($this->status) {
            'published' => $this->published_at && $this->published_at->isFuture()
                ? 'Agendado'
                : 'Publicado',
            'draft' => 'Rascunho',
            'archived' => 'Arquivado',
            default => ucfirst($this->status),
        };
    }

    /**
     * Badge CSS para status
     */
    public function getStatusBadgeAttribute(): string
    {
        return match($this->status) {
            'published' => $this->published_at && $this->published_at->isFuture()
                ? 'admin-badge admin-badge-trial'   // amarelo = agendado
                : 'admin-badge admin-badge-active', // verde = publicado
            'draft' => 'admin-badge admin-badge-trial',
            'archived' => 'admin-badge admin-badge-suspended',
            default => 'admin-badge',
        };
    }

    /**
     * Nome do autor (igual ao Page)
     */
    public function getAuthorNameAttribute(): ?string
    {
        return $this->author?->name;
    }

    /**
     * Tempo estimado de leitura (em minutos)
     */
    public function getReadingTimeAttribute(): int
    {
        $maxWords = intval(setting('reading.words_count', 200));
        $wordCount = str_word_count(strip_tags($this->content));
        return max(1, ceil($wordCount / $maxWords));
    }

    /**
     * Excerpt: usa o campo ou gera dos primeiros 160 chars do content
     */
    public function getExcerptAttribute(?string $value): string
    {
        if (!empty($value)) {
            return $value;
        }

        $cleanContent = \App\Helpers\ContentHelper::stripShortcodes($this->content ?? '');
        $cleanContent = strip_tags($cleanContent);
        $cleanContent = trim(preg_replace('/\s+/', ' ', $cleanContent));

        $maxChars = intval(setting('reading.excerpt_size', 160));

        return \Str::limit($cleanContent, $maxChars);
    }

    /**
     * Data de publicação formatada
     */
    public function getPublishedAtFormattedAttribute(): string
    {
        if (!$this->published_at) {
            return $this->created_at->format('d/m/Y H:i');
        }
        return $this->published_at->format('d/m/Y H:i');
    }

    /**
     * Recupera um meta value pelo key. Retorna default se não existir.
     * Suporta múltiplos valores (quando meta_key não é único).
     */
    public function getMeta(string $key, mixed $default = null): mixed
    {
        $meta = $this->meta()->where('meta_key', $key)->first();
        return $meta ? $meta->meta_value : $default;
    }

    /**
     * Define ou atualiza um meta value
     */
    public function setMeta(string $key, mixed $value): void
    {
        $this->meta()->updateOrCreate(
            ['meta_key' => $key],
            ['meta_value' => is_array($value) || is_object($value) ? json_encode($value) : $value]
        );
    }

    /**
     * Remove um meta pelo key
     */
    public function deleteMeta(string $key): void
    {
        $this->meta()->where('meta_key', $key)->delete();
    }

    public function adminEditUrl()
    {
        return route('admin.posts.edit', $this->id);
    }

    protected function contentJson(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => is_string($value) ? json_decode($value, true) : $value,
            set: fn ($value) => is_array($value) ? json_encode($value) : $value,
        );
    }
}
