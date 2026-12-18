<?php

namespace App\Traits;

use App\Support\PreviewHelper;

trait HasPreviewUrl
{
    /**
     * URL de preview para usuário logado no painel: /post/meu-post?preview=1
     */
    public function getPreviewUrlAttribute(): string
    {
        if (setting('navigation.public_preview', false)) {
            return $this->temporaryPreviewUrl();
        }

        $separator = str_contains($this->url, '?') ? '&' : '?';

        return $this->url . $separator . 'preview=1';
    }

    /**
     * URL temporária assinada para compartilhar com quem não tem login.
     */
    public function temporaryPreviewUrl(int $minutes = 1440): string
    {
        return PreviewHelper::makeTemporaryUrl($this->url, $minutes);
    }

    /**
     * Indica se o conteúdo já está visível publicamente (publicado e não agendado).
     */
    public function isPubliclyLive(): bool
    {
        if ($this->status !== 'published') {
            return false;
        }

        if (!empty($this->published_at) && \Illuminate\Support\Carbon::parse($this->published_at)->isFuture()) {
            return false;
        }

        return true;
    }
}
