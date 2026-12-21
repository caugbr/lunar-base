<?php

namespace App\Services;

use App\Models\Media;
use App\Models\Taxonomy;
use App\Models\Term;
use App\Models\User;
use App\Support\PublicationTypes;
use Exception;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use ZipArchive;

class ContentImportService
{
    /**
     * Processa a importação a partir de um pacote .zip ou arquivo .json legado.
     *
     * @param  string  $filePath           Caminho temporário do arquivo enviado
     * @param  string  $duplicateStrategy  'skip' | 'overwrite' | 'draft'
     * @return array<string, mixed>
     */
    public function import(string $filePath, string $duplicateStrategy = 'skip'): array
    {
        if (!File::exists($filePath)) {
            throw new Exception('Arquivo de importação não encontrado.');
        }

        $extractedDir = null;
        $createdDiskFiles = [];

        try {
            // Detecta se é ZIP válido pelos bytes/estrutura (independente da extensão temporária)
            $zip = new ZipArchive();
            if (class_exists(ZipArchive::class) && $zip->open($filePath) === true) {
                $extractedDir = storage_path('app/temp/import_' . Str::uuid());
                File::ensureDirectoryExists($extractedDir);
                $zip->extractTo($extractedDir);
                $zip->close();

                $jsonPath = $extractedDir . '/content.json';
                if (!File::exists($jsonPath)) {
                    throw new Exception('O arquivo ZIP não contém o manifest content.json esperado.');
                }

                $jsonContent = File::get($jsonPath);
            } else {
                $jsonContent = File::get($filePath);
            }

            $data = json_decode($jsonContent, true);

            if (!$data || !isset($data['manifest'])) {
                throw new Exception('O arquivo enviado não é um formato válido de exportação do Lunar Base.');
            }

            $stats = [
                'taxonomies'    => 0,
                'terms'         => 0,
                'media_created' => 0,
                'media_reused'  => 0,
                'items'         => [],
            ];

            $disk = Storage::disk('public');
            $oldStorageUrl = !empty($data['manifest']['storage_url'])
                ? rtrim($data['manifest']['storage_url'], '/')
                : null;
            $newStorageUrl = rtrim($disk->url(''), '/');

            DB::beginTransaction();

            // 1. IMPORTA MÍDIAS (SE HOUVER PACOTE ZIP / SEÇÃO MEDIA)
            $mediaMap = [];     // [old_media_id => new_media_id]
            $pathRewrites = []; // [old_rel_path => new_rel_path] caso algum arquivo seja renomeado por colisão
            $knownMediaPaths = [];

            if (!empty($data['media']) && is_array($data['media'])) {
                foreach ($data['media'] as $mediaData) {
                    $oldId   = $mediaData['id'] ?? null;
                    $oldPath = isset($mediaData['path']) ? ltrim($mediaData['path'], '/') : null;
                    $hash    = $mediaData['hash'] ?? null;

                    if (!$oldPath) {
                        continue;
                    }

                    $knownMediaPaths[$oldPath] = true;

                    // Tenta deduplicar por hash ou pelo path exato
                    $existingMedia = null;
                    if ($hash) {
                        $existingMedia = Media::where('hash', $hash)->first();
                    }
                    if (!$existingMedia) {
                        $existingMedia = Media::where('path', $oldPath)->first();
                    }

                    if ($existingMedia && $disk->exists($existingMedia->path)) {
                        if ($oldId) {
                            $mediaMap[$oldId] = $existingMedia->id;
                        }
                        if ($existingMedia->path !== $oldPath) {
                            $pathRewrites[$oldPath] = $existingMedia->path;
                        }
                        $stats['media_reused']++;
                        continue;
                    }

                    $sourceFile = $extractedDir ? ($extractedDir . '/files/' . $oldPath) : null;
                    if (!$sourceFile || !File::exists($sourceFile)) {
                        // Se não veio arquivo físico no ZIP (ou é JSON legado), tenta reaproveitar arquivo local se existir
                        if (!$disk->exists($oldPath)) {
                            continue;
                        }
                        $targetPath = $oldPath;
                    } else {
                        $targetPath = $oldPath;

                        // Se já existe outro arquivo diferente nesse mesmo path, gera um nome único
                        if ($disk->exists($targetPath) || Media::where('path', $targetPath)->exists()) {
                            $pathInfo = pathinfo($oldPath);
                            $dir = $pathInfo['dirname'] !== '.' ? $pathInfo['dirname'] : 'media/uploads/original';
                            $ext = $pathInfo['extension'] ?? 'bin';
                            $targetPath = "{$dir}/" . time() . '_' . Str::uuid() . ".{$ext}";
                            $pathRewrites[$oldPath] = $targetPath;
                        }

                        $disk->put($targetPath, File::get($sourceFile));
                        $createdDiskFiles[] = $targetPath;
                    }

                    $mediaPayload = [
                        'author_id' => $this->resolveAuthorId($mediaData['author_id'] ?? null),
                        'name'      => $mediaData['name'] ?? basename($targetPath),
                        'path'      => $targetPath,
                        'mime_type' => $mediaData['mime_type'] ?? 'application/octet-stream',
                        'size'      => $mediaData['size'] ?? $disk->size($targetPath),
                        'width'     => $mediaData['width'] ?? null,
                        'height'    => $mediaData['height'] ?? null,
                        'alt'       => $mediaData['alt'] ?? null,
                        'caption'   => $mediaData['caption'] ?? null,
                        'hash'      => $hash ?: hash_file('sha256', $disk->path($targetPath)),
                        'meta'      => $this->normalizeMetaValue(new Media(), $mediaData['meta'] ?? null),
                    ];

                    $newMedia = Media::create($mediaPayload);

                    // Regenera variantes (thumb, large, etc.)
                    if (
                        function_exists('generateMediaVariants')
                        && str_starts_with($newMedia->mime_type, 'image/')
                        && !str_contains($newMedia->mime_type, 'svg')
                    ) {
                        $parts = explode('/', $targetPath);
                        $folder = $parts[1] ?? 'uploads';
                        generateMediaVariants($targetPath, $folder, function_exists('settingsGroup') ? settingsGroup('media') : []);
                    }

                    if ($oldId) {
                        $mediaMap[$oldId] = $newMedia->id;
                    }

                    $stats['media_created']++;
                }
            }

            // Copia arquivos extras referenciados diretamente no HTML/JSON sem registro em media
            if ($extractedDir && !empty($data['extra_files']) && is_array($data['extra_files'])) {
                foreach ($data['extra_files'] as $relPath) {
                    $relPath = ltrim($relPath, '/');
                    $knownMediaPaths[$relPath] = true;
                    $sourceFile = $extractedDir . '/files/' . $relPath;
                    if (File::exists($sourceFile) && !$disk->exists($relPath)) {
                        $disk->put($relPath, File::get($sourceFile));
                        $createdDiskFiles[] = $relPath;
                    }
                }
            }

            // 2. IMPORTA TAXONOMIAS E TERMOS
            $termMap = [];

            if (!empty($data['taxonomies'])) {
                foreach ($data['taxonomies'] as $taxData) {
                    $taxonomy = Taxonomy::firstOrCreate(
                        ['slug' => $taxData['slug']],
                        [
                            'name'         => $taxData['name'],
                            'description'  => $taxData['description'] ?? null,
                            'hierarchical' => $taxData['hierarchical'] ?? false,
                            'unique'       => $taxData['unique'] ?? false,
                            'target_types' => $taxData['target_types'] ?? null,
                        ]
                    );
                    $stats['taxonomies']++;

                    if (!empty($taxData['terms'])) {
                        foreach ($taxData['terms'] as $termData) {
                            $term = Term::firstOrCreate(
                                [
                                    'taxonomy_id' => $taxonomy->id,
                                    'slug'        => $termData['slug'],
                                ],
                                [
                                    'name'        => $termData['name'],
                                    'description' => $termData['description'] ?? null,
                                ]
                            );

                            if (isset($termData['id'])) {
                                $termMap[$termData['id']] = $term->id;
                            }
                            $stats['terms']++;
                        }
                    }
                }
            }

            // 3. IMPORTA O CONTEÚDO (POSTS, PÁGINAS, ETC.)
            $allTypes = PublicationTypes::all();

            if (!empty($data['content'])) {
                foreach ($data['content'] as $typeKey => $items) {
                    if (!isset($allTypes[$typeKey])) {
                        continue;
                    }

                    $modelClass = $allTypes[$typeKey]['model'] ?? null;
                    if (!$modelClass || !class_exists($modelClass)) {
                        continue;
                    }

                    $stats['items'][$typeKey] = ['created' => 0, 'updated' => 0, 'skipped' => 0];
                    $relations = $allTypes[$typeKey]['relations'] ?? [];

                    $itemIdMap = [];       // [old_id => new_id] para remapeamento de parent_id
                    $pendingParents = [];  // [['model' => Model, 'old_parent_id' => int]]

                    foreach ($items as $itemData) {
                        $slug = $itemData['slug'] ?? null;
                        if (!$slug) {
                            continue;
                        }

                        $existing = $modelClass::where('slug', $slug)->first();

                        if ($existing) {
                            if ($duplicateStrategy === 'skip') {
                                if (isset($itemData['id'])) {
                                    $itemIdMap[$itemData['id']] = $existing->id;
                                }
                                $stats['items'][$typeKey]['skipped']++;
                                continue;
                            }

                            if ($duplicateStrategy === 'draft') {
                                $itemData['slug']   = $slug . '-import-' . Str::random(4);
                                $itemData['status'] = 'draft';
                                $existing = null;
                            }
                        }

                        $oldItemId    = $itemData['id'] ?? null;
                        $oldParentId  = $itemData['parent_id'] ?? null;
                        $oldTerms     = $itemData['terms'] ?? [];
                        $oldAuthor    = $itemData['author'] ?? null;
                        $oldThumbnail = $itemData['thumbnail'] ?? null;
                        $oldImages    = $itemData['images'] ?? [];

                        // Remove relações carregadas e timestamps/PK antigos
                        foreach (array_merge($relations, ['id', 'terms', 'author', 'thumbnail', 'images', 'created_at', 'updated_at', 'deleted_at']) as $relKey) {
                            unset($itemData[$relKey]);
                        }

                        // Resolve thumbnail_id pelo mapa novo (ou por hash/path em JSON legado)
                        $itemData['thumbnail_id'] = $this->resolveThumbnailId(
                            $itemData['thumbnail_id'] ?? null,
                            $oldThumbnail,
                            $mediaMap
                        );

                        // Resolve author_id válido no banco atual
                        $itemData['author_id'] = $this->resolveAuthorId(
                            $itemData['author_id'] ?? null,
                            $oldAuthor['email'] ?? null
                        );

                        // Zera temporariamente parent_id para resolver após criar todos os itens do tipo
                        if (array_key_exists('parent_id', $itemData)) {
                            $itemData['parent_id'] = null;
                        }

                        // Reescreve URLs de mídia dentro de content, content_json e meta
                        foreach (['content', 'content_json', 'meta'] as $field) {
                            if (isset($itemData[$field])) {
                                $itemData[$field] = $this->rewriteMediaUrls(
                                    $itemData[$field],
                                    $oldStorageUrl,
                                    $newStorageUrl,
                                    $pathRewrites,
                                    $knownMediaPaths
                                );
                            }
                        }

                        // Mantém apenas colunas aceitas pelo $fillable do model
                        $prototype = new $modelClass();
                        if (isset($itemData['meta'])) {
                            $itemData['meta'] = $this->normalizeMetaValue($prototype, $itemData['meta']);
                        }

                        $fillable = $prototype->getFillable();
                        if (!empty($fillable)) {
                            $itemData = Arr::only($itemData, $fillable);
                        }

                        if ($existing && $duplicateStrategy === 'overwrite') {
                            $existing->update($itemData);
                            $model = $existing;
                            $stats['items'][$typeKey]['updated']++;
                        } else {
                            $model = $modelClass::create($itemData);
                            $stats['items'][$typeKey]['created']++;
                        }

                        if ($oldItemId) {
                            $itemIdMap[$oldItemId] = $model->id;
                        }

                        if ($oldParentId) {
                            $pendingParents[] = ['model' => $model, 'old_parent_id' => $oldParentId];
                        }

                        // Reassocia imagens da galeria polimórfica
                        if (!empty($oldImages) && is_array($oldImages)) {
                            $newImageIds = [];
                            foreach ($oldImages as $oldImg) {
                                $oldImgId = $oldImg['id'] ?? null;
                                if ($oldImgId && isset($mediaMap[$oldImgId])) {
                                    $newImageIds[] = $mediaMap[$oldImgId];
                                }
                            }
                            if (!empty($newImageIds)) {
                                Media::whereIn('id', array_unique($newImageIds))->update([
                                    'mediaable_type' => $modelClass,
                                    'mediaable_id'   => $model->id,
                                ]);
                            }
                        }

                        // Reassocia termos de taxonomia
                        if (!empty($oldTerms) && method_exists($model, 'terms')) {
                            $newTermIds = [];
                            foreach ($oldTerms as $oldTerm) {
                                $oldId = $oldTerm['id'] ?? null;
                                if ($oldId && isset($termMap[$oldId])) {
                                    $newTermIds[] = $termMap[$oldId];
                                }
                            }
                            $model->terms()->sync(array_unique($newTermIds));
                        }
                    }

                    // Segunda passagem: reconecta parent_id de páginas/itens hierárquicos
                    foreach ($pendingParents as $entry) {
                        $newParentId = $itemIdMap[$entry['old_parent_id']] ?? null;
                        if ($newParentId && $newParentId !== $entry['model']->id) {
                            $entry['model']->update(['parent_id' => $newParentId]);
                        }
                    }
                }
            }

            DB::commit();
            return $stats;
        } catch (Exception $e) {
            DB::rollBack();

            // Remove arquivos recém-copiados em caso de falha na transação
            foreach ($createdDiskFiles as $diskPath) {
                if (Storage::disk('public')->exists($diskPath)) {
                    Storage::disk('public')->delete($diskPath);
                }
            }

            logger()->error('Erro na importação de conteúdo: ' . $e->getMessage());
            throw $e;
        } finally {
            if ($extractedDir && File::isDirectory($extractedDir)) {
                File::deleteDirectory($extractedDir);
            }
        }
    }

    /**
     * Resolve o novo thumbnail_id pelo mapa ou por hash/path; retorna null se não existir.
     */
    protected function resolveThumbnailId(mixed $oldThumbnailId, ?array $oldThumbnail, array $mediaMap): ?int
    {
        if ($oldThumbnailId && isset($mediaMap[$oldThumbnailId])) {
            return $mediaMap[$oldThumbnailId];
        }

        if ($oldThumbnail) {
            if (!empty($oldThumbnail['hash'])) {
                $found = Media::where('hash', $oldThumbnail['hash'])->first();
                if ($found) {
                    return $found->id;
                }
            }

            if (!empty($oldThumbnail['path'])) {
                $found = Media::where('path', ltrim($oldThumbnail['path'], '/'))->first();
                if ($found) {
                    return $found->id;
                }
            }
        }

        return null;
    }

    /**
     * Garante um author_id existente no banco atual (prioriza e-mail, depois ID, depois usuário logado).
     */
    protected function resolveAuthorId(mixed $oldAuthorId, ?string $email = null): ?int
    {
        if ($email) {
            $byEmail = User::where('email', $email)->value('id');
            if ($byEmail) {
                return $byEmail;
            }
        }

        if ($oldAuthorId && User::where('id', $oldAuthorId)->exists()) {
            return (int) $oldAuthorId;
        }

        return auth()->id() ?? User::value('id');
    }

    /**
     * Reescreve URLs antigas de /storage/... em strings ou estruturas JSON (ex: TipTap content_json).
     */
    // protected function rewriteMediaUrls(mixed $payload, ?string $oldStorageUrl, string $newStorageUrl, array $pathRewrites): mixed
    // {
    //     if (is_array($payload)) {
    //         foreach ($payload as $key => $value) {
    //             $payload[$key] = $this->rewriteMediaUrls($value, $oldStorageUrl, $newStorageUrl, $pathRewrites);
    //         }
    //         return $payload;
    //     }

    //     if (!is_string($payload) || $payload === '') {
    //         return $payload;
    //     }

    //     // Troca paths específicos que precisaram ser renomeados por colisão
    //     foreach ($pathRewrites as $oldPath => $newPath) {
    //         $payload = str_replace($oldPath, $newPath, $payload);
    //     }

    //     // Troca o domínio/base de storage antigo pelo atual
    //     if ($oldStorageUrl && $oldStorageUrl !== $newStorageUrl) {
    //         $payload = str_replace($oldStorageUrl . '/', $newStorageUrl . '/', $payload);
    //     }

    //     return $payload;
    // }
    protected function rewriteMediaUrls(
        mixed $payload,
        ?string $oldStorageUrl,
        string $newStorageUrl,
        array $pathRewrites,
        array $knownMediaPaths = []
    ): mixed {
        if (is_array($payload)) {
            foreach ($payload as $key => $value) {
                $payload[$key] = $this->rewriteMediaUrls(
                    $value,
                    $oldStorageUrl,
                    $newStorageUrl,
                    $pathRewrites,
                    $knownMediaPaths
                );
            }
            return $payload;
        }

        if (!is_string($payload) || $payload === '') {
            return $payload;
        }

        // Reescreve qualquer URL (absoluta de qualquer domínio antigo ou relativa) cujo arquivo faça parte do pacote
        $payload = preg_replace_callback(
            '#(?:https?:\/\/[^"\'\s<>\\\\(]+?)?\/storage\/(media\/[^\s"\'<>\\\\)]+)#i',
            function ($matches) use ($oldStorageUrl, $newStorageUrl, $pathRewrites, $knownMediaPaths) {
                $fullMatch = $matches[0];
                $relPath   = ltrim(urldecode($matches[1]), '/');

                $belongsToExport = isset($pathRewrites[$relPath])
                    || isset($knownMediaPaths[$relPath])
                    || ($oldStorageUrl && str_starts_with($fullMatch, $oldStorageUrl . '/'));

                if (!$belongsToExport) {
                    return $fullMatch;
                }

                $targetPath = $pathRewrites[$relPath] ?? $relPath;
                return $newStorageUrl . '/' . $targetPath;
            },
            $payload
        );

        // Fallback para eventuais URLs em /storage fora de /media com a storage_url exata
        if ($oldStorageUrl && $oldStorageUrl !== $newStorageUrl) {
            $payload = str_replace($oldStorageUrl . '/', $newStorageUrl . '/', $payload);
        }

        return $payload;
    }

    /**
     * Garante que o campo meta não cause "Array to string conversion" caso o model não tenha cast.
     */
    protected function normalizeMetaValue(Model $model, mixed $value): mixed
    {
        if (is_array($value) && !$model->hasCast('meta') && !$model->hasSetMutator('meta')) {
            return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }

        return $value;
    }
}
