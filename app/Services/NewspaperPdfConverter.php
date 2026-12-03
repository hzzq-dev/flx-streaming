<?php

namespace App\Services;

use App\Models\NewspaperEdition;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Imagick;
use RuntimeException;
use Throwable;

class NewspaperPdfConverter
{
    public function dispatchBackground(NewspaperEdition $edition, ?string $targetStatus = null): void
    {
        $finalStatus = in_array($targetStatus, ['published', 'draft'], true)
            ? $targetStatus
            : ($edition->status === 'draft' ? 'draft' : 'published');

        $edition->forceFill([
            'status' => 'processing',
            'processing_error' => null,
            'total_pages' => 0,
            'processed_pages' => 0,
            'progress_percent' => 1,
            'progress_stage' => 'Iniciando conversão...',
        ])->saveQuietly();

        $phpBin = '/opt/alt/php85/usr/bin/php';
        if (! is_executable($phpBin)) {
            $phpBin = is_executable('/usr/bin/php') ? '/usr/bin/php' : PHP_BINARY;
        }

        $artisan = base_path('artisan');
        $logFile = storage_path('logs/jornal-convert.log');

        $cmd = sprintf(
            'nohup %s %s jornal:convert %d --target-status=%s >> %s 2>&1 </dev/null &',
            escapeshellarg($phpBin),
            escapeshellarg($artisan),
            $edition->id,
            escapeshellarg($finalStatus),
            escapeshellarg($logFile)
        );

        exec($cmd);
    }

    public function convert(NewspaperEdition $edition, ?string $targetStatus = null): int
    {
        @set_time_limit(0);
        @ini_set('memory_limit', '512M');

        if (blank($edition->pdf_path)) {
            throw new RuntimeException('Nenhum arquivo PDF foi enviado para esta edição.');
        }

        $disk = Storage::disk('public');

        if (! $disk->exists($edition->pdf_path)) {
            throw new RuntimeException('Arquivo PDF não encontrado no disco público: ' . $edition->pdf_path);
        }

        $pdfAbsPath = $disk->path($edition->pdf_path);
        $tmpDir = rtrim(sys_get_temp_dir(), '/') . '/flx_jornal_' . $edition->id . '_' . uniqid();

        if (! @mkdir($tmpDir, 0755, true) && ! is_dir($tmpDir)) {
            throw new RuntimeException('Não foi possível criar diretório temporário de conversão.');
        }

        $pagesRelDir = 'jornal/' . $edition->slug;
        $pagesAbsDir = $disk->path($pagesRelDir . '/pages');
        $thumbsAbsDir = $disk->path($pagesRelDir . '/thumbs');

        try {
            File::ensureDirectoryExists($pagesAbsDir);
            File::ensureDirectoryExists($thumbsAbsDir);

            foreach (glob($pagesAbsDir . '/*.webp') ?: [] as $old) {
                @unlink($old);
            }
            foreach (glob($thumbsAbsDir . '/*.webp') ?: [] as $old) {
                @unlink($old);
            }

            $edition->forceFill([
                'status' => 'processing',
                'processing_error' => null,
                'processed_pages' => 0,
                'progress_percent' => 2,
                'progress_stage' => 'Analisando PDF...',
            ])->saveQuietly();

            $totalPages = $this->detectPdfPageCount($pdfAbsPath);
            $count = 0;

            if ($totalPages > 0) {
                $edition->forceFill([
                    'total_pages' => $totalPages,
                    'progress_percent' => 4,
                    'progress_stage' => "Convertendo páginas (0/{$totalPages})...",
                ])->saveQuietly();

                $batchSize = 4;

                for ($start = 1; $start <= $totalPages; $start += $batchSize) {
                    $end = min($start + $batchSize - 1, $totalPages);
                    $batchPattern = $tmpDir . '/batch-%03d.jpg';

                    foreach (glob($tmpDir . '/batch-*.jpg') ?: [] as $stale) {
                        @unlink($stale);
                    }

                    $cmd = sprintf(
                        '/usr/bin/gs -q -dNOPAUSE -dBATCH -dSAFER -sDEVICE=jpeg -dJPEGQ=88 -r135 -dNumRenderingThreads=2 -dUseCropBox -dFirstPage=%d -dLastPage=%d -sOutputFile=%s %s 2>&1',
                        $start,
                        $end,
                        escapeshellarg($batchPattern),
                        escapeshellarg($pdfAbsPath)
                    );

                    $output = [];
                    $exitCode = 0;
                    exec($cmd, $output, $exitCode);

                    if ($exitCode !== 0) {
                        throw new RuntimeException('Ghostscript falhou (páginas ' . $start . '-' . $end . '): ' . implode(' | ', array_slice($output, 0, 5)));
                    }

                    $jpgFiles = glob($tmpDir . '/batch-*.jpg') ?: [];
                    natsort($jpgFiles);
                    $jpgFiles = array_values($jpgFiles);

                    foreach ($jpgFiles as $offset => $jpgPath) {
                        $pageNumber = $start + $offset;
                                                $this->convertJpgToWebp($jpgPath, $pagesAbsDir, $thumbsAbsDir, $pageNumber);
                        if ($this->isImageNearlyBlank($pagesAbsDir . '/' . str_pad((string) $pageNumber, 3, '0', STR_PAD_LEFT) . '.webp')) {
                            $retryPattern = $tmpDir . '/retry-' . $pageNumber . '.jpg';
                            $retryCmd = sprintf(
                                '/usr/bin/gs -q -dNOPAUSE -dBATCH -dSAFER -sDEVICE=jpeg -dJPEGQ=90 -r135 -dUseTrimBox -dFirstPage=%d -dLastPage=%d -sOutputFile=%s %s 2>&1',
                                $pageNumber,
                                $pageNumber,
                                escapeshellarg($retryPattern),
                                escapeshellarg($pdfAbsPath)
                            );
                            @exec($retryCmd);
                            if (is_file($retryPattern)) {
                                $this->convertJpgToWebp($retryPattern, $pagesAbsDir, $thumbsAbsDir, $pageNumber);
                                @unlink($retryPattern);
                            }
                        }
                        @unlink($jpgPath);
                        $count++;

                        $percent = (int) min(99, max(5, round(($count / $totalPages) * 100)));
                        $update = [
                            'processed_pages' => $count,
                            'progress_percent' => $percent,
                            'progress_stage' => "Convertendo página {$count} de {$totalPages}...",
                        ];

                        if ($pageNumber === 1) {
                            $update['cover_path'] = $pagesRelDir . '/thumbs/001.webp';
                        }

                        if ($pageNumber === 1 || $count % 2 === 0 || $count === $totalPages) {
                            $edition->forceFill($update)->saveQuietly();
                        }
                    }
                }
            } else {
                // Fallback em passo único caso não seja possível contar páginas antes
                $edition->forceFill([
                    'progress_percent' => 10,
                    'progress_stage' => 'Renderizando páginas do PDF...',
                ])->saveQuietly();

                $outputPattern = $tmpDir . '/page-%03d.jpg';
                $cmd = sprintf(
                    '/usr/bin/gs -q -dNOPAUSE -dBATCH -dSAFER -sDEVICE=jpeg -dJPEGQ=88 -r135 -dNumRenderingThreads=2 -dUseCropBox -sOutputFile=%s %s 2>&1',
                    escapeshellarg($outputPattern),
                    escapeshellarg($pdfAbsPath)
                );

                $output = [];
                $exitCode = 0;
                exec($cmd, $output, $exitCode);

                if ($exitCode !== 0) {
                    throw new RuntimeException('Ghostscript falhou (código ' . $exitCode . '): ' . implode(' | ', array_slice($output, 0, 5)));
                }

                $jpgFiles = glob($tmpDir . '/page-*.jpg') ?: [];
                natsort($jpgFiles);
                $jpgFiles = array_values($jpgFiles);

                $totalPages = count($jpgFiles);
                if ($totalPages === 0) {
                    throw new RuntimeException('Nenhuma página foi gerada a partir do PDF.');
                }

                $edition->forceFill([
                    'total_pages' => $totalPages,
                    'progress_percent' => 45,
                    'progress_stage' => "Otimizando {$totalPages} páginas em WebP...",
                ])->saveQuietly();

                foreach ($jpgFiles as $index => $jpgPath) {
                    $pageNumber = $index + 1;
                                            $this->convertJpgToWebp($jpgPath, $pagesAbsDir, $thumbsAbsDir, $pageNumber);
                        if ($this->isImageNearlyBlank($pagesAbsDir . '/' . str_pad((string) $pageNumber, 3, '0', STR_PAD_LEFT) . '.webp')) {
                            $retryPattern = $tmpDir . '/retry-' . $pageNumber . '.jpg';
                            $retryCmd = sprintf(
                                '/usr/bin/gs -q -dNOPAUSE -dBATCH -dSAFER -sDEVICE=jpeg -dJPEGQ=90 -r135 -dUseTrimBox -dFirstPage=%d -dLastPage=%d -sOutputFile=%s %s 2>&1',
                                $pageNumber,
                                $pageNumber,
                                escapeshellarg($retryPattern),
                                escapeshellarg($pdfAbsPath)
                            );
                            @exec($retryCmd);
                            if (is_file($retryPattern)) {
                                $this->convertJpgToWebp($retryPattern, $pagesAbsDir, $thumbsAbsDir, $pageNumber);
                                @unlink($retryPattern);
                            }
                        }
                    @unlink($jpgPath);
                    $count++;

                    if ($pageNumber === 1 || $count % 2 === 0 || $count === $totalPages) {
                        $percent = (int) min(99, 45 + round(($count / $totalPages) * 54));
                        $update = [
                            'processed_pages' => $count,
                            'progress_percent' => $percent,
                            'progress_stage' => "Otimizando página {$count} de {$totalPages}...",
                        ];
                        if ($pageNumber === 1) {
                            $update['cover_path'] = $pagesRelDir . '/thumbs/001.webp';
                        }
                        $edition->forceFill($update)->saveQuietly();
                    }
                }
            }

            if ($count === 0) {
                throw new RuntimeException('Nenhuma página foi gerada a partir do PDF.');
            }

            $finalStatus = in_array($targetStatus, ['published', 'draft'], true)
                ? $targetStatus
                : ($edition->status === 'draft' ? 'draft' : 'published');

            $edition->forceFill([
                'pages_dir' => $pagesRelDir,
                'cover_path' => $pagesRelDir . '/thumbs/001.webp',
                'pages_count' => $count,
                'total_pages' => $count,
                'processed_pages' => $count,
                'progress_percent' => 100,
                'progress_stage' => 'Concluído',
                'processing_error' => null,
                'processed_at' => now(),
                'status' => $finalStatus,
            ])->saveQuietly();

            return $count;
        } catch (Throwable $e) {
            $edition->forceFill([
                'status' => 'failed',
                'progress_stage' => 'Falha na conversão',
                'processing_error' => $e->getMessage(),
            ])->saveQuietly();

            throw $e;
        } finally {
            File::deleteDirectory($tmpDir);
        }
    }

    private function detectPdfPageCount(string $pdfAbsPath): int
    {
        $psPath = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $pdfAbsPath);
        $psExpr = sprintf('(%s) (r) file runpdfbegin pdfpagecount = quit', $psPath);
        $cmd = sprintf('/usr/bin/gs -q -dNODISPLAY -dNOSAFER -c %s 2>/dev/null', escapeshellarg($psExpr));

        $output = [];
        $exitCode = 0;
        exec($cmd, $output, $exitCode);

        if ($exitCode === 0 && ! empty($output)) {
            $lastLine = trim((string) end($output));
            if (ctype_digit($lastLine) && (int) $lastLine > 0) {
                return (int) $lastLine;
            }
        }

        return 0;
    }

        private function convertJpgToWebp(string $jpgPath, string $pagesAbsDir, string $thumbsAbsDir, int $pageNumber): void
    {
        $num = str_pad((string) $pageNumber, 3, '0', STR_PAD_LEFT);

        $img = new Imagick($jpgPath);
        if ($img->getImageAlphaChannel()) {
            $img->setImageBackgroundColor(new ImagickPixel('#ffffff'));
            $img->setImageAlphaChannel(Imagick::ALPHACHANNEL_REMOVE);
        }
        $flattened = $img->mergeImageLayers(Imagick::LAYERMETHOD_FLATTEN);
        $img->clear();
        $img->destroy();

        $flattened->setImageColorspace(Imagick::COLORSPACE_SRGB);
        $flattened->stripImage();

        if ($flattened->getImageWidth() > 1600) {
            $flattened->resizeImage(1600, 0, Imagick::FILTER_TRIANGLE, 1);
        }

        $flattened->setImageFormat('webp');
        $flattened->setOption('webp:method', '2');
        $flattened->setImageCompressionQuality(80);
        $flattened->writeImage($pagesAbsDir . '/' . $num . '.webp');

        if ($flattened->getImageWidth() > 380) {
            $flattened->thumbnailImage(380, 0);
        }
        $flattened->setImageCompressionQuality(76);
        $flattened->writeImage($thumbsAbsDir . '/' . $num . '.webp');

        $flattened->clear();
        $flattened->destroy();
    }

    private function isImageNearlyBlank(string $webpPath): bool
    {
        if (! is_file($webpPath) || filesize($webpPath) < 2500) {
            return true;
        }
        try {
            $img = new Imagick($webpPath);
            $img->resizeImage(120, 160, Imagick::FILTER_POINT, 1);
            $img->setImageType(Imagick::IMGTYPE_GRAYSCALE);
            $stats = $img->getImageChannelStatistics(Imagick::CHANNEL_GRAY);
            $img->clear();
            $img->destroy();

            $stdDev = (float) ($stats['standardDeviation'] ?? 0);
            return $stdDev < 6.0;
        } catch (Throwable) {
            return false;
        }
    }
}
