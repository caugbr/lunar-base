<?php

namespace App\Services;

use App\Models\Media;
use App\Models\Taxonomy;
use App\Support\PublicationTypes;
use Exception;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use ZipArchive;

class ContentExportService
{
    /**
     * Gera um arquivo ZIP contendo o content.json e todas as mídias referenciadas.
     *
     * @param  array  $selectedTypes  Ex: ['post', 'page', 'taxonomies']
     * @return string Caminho completo do arquivo ZIP gerado
     */
    public function generateExport(array $selectedTypes): string
    {
        if (empty($selectedTypes)) {
            throw new Exception('Selecione ao menos um tipo de conteúdo para exportar.');
        }

        if (!class_exists(ZipArchive::class)) {
            throw new Exception('A extensão ZipArchive do PHP é necessária para exportar conteúdo com mídias.');
        }

        $disk = Storage::disk('public');
        $storageUrl = rtrim($disk->url(''), '/');

        $exportData = [
            'manifest' => [
                'app_name'    => setting('general.site_name', 'Lunar Base'),
                'app_version' => config('app.version', '1.3.0'),
                'exported_at' => now()->toIso8601String(),
                'source_url'  => rtrim(url('/'), '/'),
                'storage_url' => $storageUrl,
                'types'       => $selectedTypes,
            ],
            'taxonomies'  => [],
            'media'       => [],
            'extra_files' => [],
            'content'     => [],
        ];

        if (in_array('taxonomies', $selectedTypes, true)) {
            $exportData['taxonomies'] = Taxonomy::with('terms')->get()->toArray();
        }

        $allTypes = PublicationTypes::all();

        /** @var array<int, Media> $mediaCollection */
        $mediaCollection = [];
        /** @var array<string, bool> $extraRelativePaths */
        $extraRelativePaths = [];

        foreach ($selectedTypes as $typeKey) {
            if ($typeKey === 'taxonomies' || !isset($allTypes[$typeKey])) {
                continue;
            }

            $typeInfo   = $allTypes[$typeKey];
            $modelClass = $typeInfo['model'] ?? null;
            $relations  = $typeInfo['relations'] ?? [];

            if (!$modelClass || !class_exists($modelClass)) {
                continue;
            }

            // Garante que a galeria polimórfica também seja carregada se existir no model
            if (method_exists($modelClass, 'images') && !in_array('images', $relations, true)) {
                $relations[] = 'images';
            }

            $models = $modelClass::with($relations)->get();
            $exportData['content'][$typeKey] = $models->toArray();

            foreach ($models as $model) {
                // 1. Thumbnail
                if ($model->relationLoaded('thumbnail') && $model->thumbnail instanceof Media) {
                    $mediaCollection[$model->thumbnail->id] = $model->thumbnail;
                }

                // 2. Galeria polimórfica
                if ($model->relationLoaded('images')) {
                    foreach ($model->images as $img) {
                        if ($img instanceof Media) {
                            $mediaCollection[$img->id] = $img;
                        }
                    }
                }

                // 3. Imagens referenciadas em content, content_json e meta
                $inlinePaths = $this->extractMediaPathsFromItem([
                    $model->content ?? null,
                    $model->content_json ?? null,
                    $model->meta ?? null,
                ]);

                foreach ($inlinePaths as $relPath) {
                    $media = Media::where('path', $relPath)->first();
                    if ($media) {
                        $mediaCollection[$media->id] = $media;
                    } elseif ($disk->exists($relPath)) {
                        $extraRelativePaths[$relPath] = true;
                    }
                }
            }
        }

        // Prepara metadados das mídias (calculando hash caso ainda esteja nulo)
        $filesToZip = [];

        foreach ($mediaCollection as $media) {
            $mediaArray = $media->toArray();

            if (!empty($media->path) && $disk->exists($media->path)) {
                $fullPath = $disk->path($media->path);
                $mediaArray['hash'] = $media->hash ?: hash_file('sha256', $fullPath);
                $filesToZip[$media->path] = $fullPath;
            }

            $exportData['media'][] = $mediaArray;
        }

        // Arquivos físicos referenciados no HTML/JSON sem registro na tabela media (ex: cache/snippets)
        foreach (array_keys($extraRelativePaths) as $relPath) {
            if (!isset($filesToZip[$relPath]) && $disk->exists($relPath)) {
                $filesToZip[$relPath] = $disk->path($relPath);
                $exportData['extra_files'][] = $relPath;
            }
        }

        File::ensureDirectoryExists(storage_path('app/temp'));
        $filename = 'lunar-content-export-' . date('Y-m-d_H-i-s') . '.zip';
        $zipPath = storage_path('app/temp/' . $filename);

        $zip = new ZipArchive();
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new Exception('Não foi possível criar o arquivo ZIP de exportação.');
        }

        $jsonPayload = json_encode(
            $exportData,
            JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        );

        $zip->addFromString('content.json', $jsonPayload);

        foreach ($filesToZip as $relPath => $absolutePath) {
            if (is_file($absolutePath)) {
                $zip->addFile($absolutePath, 'files/' . ltrim($relPath, '/'));
            }
        }

        $zip->close();

        return $zipPath;
    }

    /**
     * Varre strings e arrays recursivamente buscando caminhos de /storage/media/...
     *
     * @return array<int, string>
     */
    protected function extractMediaPathsFromItem(mixed $payload): array
    {
        $paths = [];

        $scan = function ($value) use (&$scan, &$paths) {
            if (is_array($value)) {
                foreach ($value as $item) {
                    $scan($item);
                }
                return;
            }

            if (is_string($value) && str_contains($value, '/storage/media/')) {
                if (preg_match_all('#/storage/(media/[^\s"\'<>\\\\)]+)#i', $value, $matches)) {
                    foreach ($matches[1] as $relPath) {
                        $paths[] = ltrim(urldecode($relPath), '/');
                    }
                }
            }
        };

        $scan($payload);

        return array_values(array_unique($paths));
    }
}
