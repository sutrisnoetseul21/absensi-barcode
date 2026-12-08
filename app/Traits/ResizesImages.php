<?php

namespace App\Traits;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Intervention\Image\ImageManager;
use Intervention\Image\Drivers\Gd\Driver;

trait ResizesImages
{
    /**
     * Resize image in storage to maximum width while keeping aspect ratio.
     * Optionally compress to JPEG and enforce a maximum file size (default 1 MB).
     */
    protected function resizeImage(
        string $disk,
        string $column,
        int $maxWidth,
        bool $forceJpeg = false,
        int $quality = 80,
        ?int $maxBytes = 1048576
    ): void {
        $path = $this->getAttribute($column);

        if (!$path || !Storage::disk($disk)->exists($path)) {
            return;
        }

        $fullPath = Storage::disk($disk)->path($path);

        try {
            $manager = new ImageManager(Driver::class);
            $image = $manager->decodePath($fullPath);

            $isModified = false;

            if ($image->width() > $maxWidth) {
                $image->scaleDown(width: $maxWidth);
                $isModified = true;
            }

            if ($forceJpeg) {
                $encoded = $this->encodeJpegUnderMaxBytes($image, $quality, $maxBytes);
                $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));

                if (!in_array($extension, ['jpg', 'jpeg'], true)) {
                    // File bukan JPEG, maka konversi dan ubah nama file
                    $newPath = preg_replace('/\.[^.]+$/', '.jpg', $path);
                    $newFullPath = Storage::disk($disk)->path($newPath);

                    $encoded->save($newFullPath);

                    // Hapus file lama (PNG/WebP/dll)
                    if ($newPath !== $path && file_exists($newFullPath)) {
                        Storage::disk($disk)->delete($path);
                    }

                    // Update kolom di DB tanpa memicu event saved() lagi
                    $this->updateQuietly([$column => $newPath]);
                    return;
                }

                // Sudah JPEG, simpan hasil kompresi ulang
                $encoded->save($fullPath);
                return;
            }

            // Jika tidak force JPEG, simpan perubahan hanya jika ada modifikasi (resize)
            if ($isModified) {
                $image->save($fullPath, quality: $quality);
            }
        } catch (\Throwable $e) {
            Log::warning("Gagal resize image [{$column}]: " . $e->getMessage());
        }
    }

    /**
     * Encode gambar ke JPEG dengan penurunan kualitas bertahap (80 -> 70 -> 60 -> 50),
     * dan bila masih melebihi batas ukuran ($maxBytes), kecilkan dimensi bertahap hingga tercapai.
     */
    private function encodeJpegUnderMaxBytes(object $image, int $startQuality, ?int $maxBytes): object
    {
        $qualitySteps = array_values(array_unique(array_filter(
            [$startQuality, 70, 60, 50],
            static fn (int $q): bool => $q <= $startQuality && $q >= 50
        )));

        if (empty($qualitySteps)) {
            $qualitySteps = [$startQuality];
        }

        $encoded = null;
        foreach ($qualitySteps as $q) {
            $encoded = $image->encodeUsingFileExtension('jpg', quality: $q);
            if ($maxBytes === null || strlen((string) $encoded) < $maxBytes) {
                return $encoded;
            }
        }

        $minQuality = end($qualitySteps);
        $maxIterations = 12;

        for ($i = 0; $i < $maxIterations; $i++) {
            $currentWidth = $image->width();
            $currentHeight = $image->height();

            if ($currentWidth <= 160 && $currentHeight <= 160) {
                break;
            }

            $nextWidth = max(160, (int) floor($currentWidth * 0.8));
            $nextHeight = max(160, (int) floor($currentHeight * 0.8));

            if ($nextWidth >= $currentWidth && $nextHeight >= $currentHeight) {
                break;
            }

            $image->scaleDown(width: $nextWidth, height: $nextHeight);
            $encoded = $image->encodeUsingFileExtension('jpg', quality: $minQuality);

            if (strlen((string) $encoded) < $maxBytes) {
                return $encoded;
            }
        }

        return $encoded;
    }
}
