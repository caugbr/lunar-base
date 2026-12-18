<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use App\Traits\HasMeta;
use App\Traits\HasPreviewUrl;

class Page extends Model
{
    use HasFactory, SoftDeletes, HasMeta, HasPreviewUrl;

    protected $table = 'pages';

    protected $fillable = [
        'title',
        'slug',
        'content',
        'content_json',
        'excerpt',
        'namespace',
        'author_id',
        'parent_id',
        'status',
        'template',
        'thumbnail_id',
        'meta'
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    /**
     * Escopo que filtra automaticamente pages visíveis pelo usuário logado
     */
    public function scopeForCurrentUser(Builder $query): Builder
    {
        $user = auth()->user();

        // Se não tiver logado ou se tiver permissão plena, não filtra nada
        if (!$user || $user->hasPermission('manage-pages')) {
            return $query;
        }

        // Se só gerencia as próprias pages, isola pelo autor
        if ($user->hasPermission('manage-own-pages')) {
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

        if ($user->hasPermission('manage-pages')) return true;
        if ($user->hasPermission('manage-own-pages')) return $this->author_id === $user->id;

        return false;
    }

    // ==========================================
    // RELACIONAMENTOS
    // ==========================================

    public function parent()
    {
        return $this->belongsTo(Page::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(Page::class, 'parent_id')->orderBy('title');
    }

    public function author()
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    // Thumbnail
    public function thumbnail()
    {
        return $this->belongsTo(Media::class, 'thumbnail_id');
    }

    // Galeria (Polimórfico)
    public function images()
    {
        return $this->morphMany(Media::class, 'mediaable');
    }

    /**
     * Relacionamento com os termos (taxonomias)
     */
    public function terms()
    {
        return $this->morphToMany(Term::class, 'termable', 'term_relationships');
    }

    // ==========================================
    // SCOPES
    // ==========================================

    /**
     * Filtra apenas páginas publicadas
     */
    public function scopePublished($query)
    {
        return $query->where('status', 'published');
    }

    /**
     * Filtra apenas páginas rascunho
     */
    public function scopeDraft($query)
    {
        return $query->where('status', 'draft');
    }

    // ==========================================
    // ACESSORS
    // ==========================================

    /**
     * URL pública e dinâmica da Página
     */
    public function getUrlAttribute(): string
    {
        $base = setting('navigation.pages_base', '');
        $prefix = $base ? '/' . ltrim($base, '/') : '';

        if ($this->namespace) {
            return url($prefix . '/' . $this->namespace . '/' . $this->slug);
        }

        return url($prefix . '/' . $this->slug);
    }

    public function getAuthorNameAttribute()
    {
        return $this->author->name;
    }

    /**
     * Retorna o status formatado
     */
    public function getStatusLabelAttribute(): string
    {
        return match($this->status) {
            'published' => 'Publicado',
            'draft' => 'Rascunho',
            'archived' => 'Arquivado',
            default => ucfirst($this->status),
        };
    }

    /**
     * Retorna a badge CSS para o status
     */
    public function getStatusBadgeAttribute(): string
    {
        return match($this->status) {
            'published' => 'admin-badge admin-badge-active',
            'draft' => 'admin-badge admin-badge-trial',
            'archived' => 'admin-badge admin-badge-suspended',
            default => 'admin-badge',
        };
    }

    /**
     * Busca páginas por termo (slug da taxonomia + slug do termo)
     */
    public static function findByTerm($taxonomySlug, $termSlug)
    {
        $term = Term::whereHas('taxonomy', function($q) use ($taxonomySlug) {
            $q->where('slug', $taxonomySlug);
        })->where('slug', $termSlug)->first();

        if (!$term) {
            return collect();
        }

        return $term->pages()->where('status', 'published')->get();
    }

    public function adminEditUrl()
    {
        return route('admin.pages.edit', $this->id);
    }

    protected function contentJson(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => is_string($value) ? json_decode($value, true) : $value,
            set: fn ($value) => is_array($value) ? json_encode($value) : $value,
        );
    }
}
