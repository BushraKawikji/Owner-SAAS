<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ImageDownloadService
{
    private const TIMEOUT_SECONDS = 30;
    private const WEBP_QUALITY = 82;
    private const MAX_DIMENSION = 800;
    private const LOGO_MAX_DIMENSION = 512;
    private const REVIEWER_AVATAR_MAX_DIMENSION = 64;
    private const REVIEWER_AVATAR_QUALITY = 60;

    public function downloadReviewerAvatar(string $url, int $businessId, int $reviewIndex): ?string
    {
        $pathWithoutExtension = "businesses/{$businessId}/reviewers/{$reviewIndex}_" . Str::random(8);

        return $this->processWithQuality(
            $url,
            $pathWithoutExtension,
            self::REVIEWER_AVATAR_MAX_DIMENSION,
            self::REVIEWER_AVATAR_QUALITY
        );
    }

    public function downloadAndCompressLogo(string $url, int $businessId): ?string
    {
        return $this->process($url, "businesses/{$businessId}/logo", self::LOGO_MAX_DIMENSION);
    }

    public function downloadAndCompressItemImage(string $url, int $businessId, int $categoryId): ?string
    {
        $filename = Str::random(20);

        return $this->process($url, "businesses/{$businessId}/menu/{$categoryId}/{$filename}", self::MAX_DIMENSION);
    }

    private function process(string $url, string $pathWithoutExtension, int $maxDimension): ?string
    {
        return $this->processWithQuality($url, $pathWithoutExtension, $maxDimension, self::WEBP_QUALITY);
    }

    private function processWithQuality(string $url, string $pathWithoutExtension, int $maxDimension, int $quality): ?string
    {
        try {
            $imageData = $this->download($url);

            if ($imageData === null) {
                return null;
            }

            $sourceImage = $this->decodeImage($imageData);

            if ($sourceImage === null) {
                return $this->storeFallbackRaw($imageData, $pathWithoutExtension);
            }

            imagepalettetotruecolor($sourceImage);
            $this->preserveAlpha($sourceImage);

            $resized = $this->resize($sourceImage, $maxDimension);
            $this->preserveAlpha($resized);

            $compressedData = $quality !== self::WEBP_QUALITY
                ? $this->encodeWebpWithQuality($resized, $quality)
                : $this->encodeWebp($resized);

            $this->freeMemory($sourceImage, $resized);

            if ($compressedData === null) {
                return null;
            }

            $relativePath = "{$pathWithoutExtension}.webp";
            Storage::disk('public')->put($relativePath, $compressedData);

            return $relativePath;
        } catch (\Throwable $e) {
            Log::warning('Image download failed', [
                'url' => $url,
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }

    private function download(string $url): ?string
    {
        $cleanUrl = strtok($url, '?');
        $response = Http::timeout(self::TIMEOUT_SECONDS)
            ->withHeaders(['Accept' => 'image/webp,image/png,image/jpeg,image/*'])
            ->get($cleanUrl);

        if (!$response->successful()) {
            $response = Http::timeout(self::TIMEOUT_SECONDS)->get($url);
        }

        return $response->successful() ? $response->body() : null;
    }

    private function decodeImage(string $data): ?\GdImage
    {
        $image = @imagecreatefromstring($data);

        return $image !== false ? $image : null;
    }

    /**
     * If GD cannot decode the format, store the raw bytes as-is so we never lose a photo.
     */
    private function storeFallbackRaw(string $data, string $pathWithoutExtension): ?string
    {
        $extension = $this->detectExtension($data);
        $relativePath = "{$pathWithoutExtension}.{$extension}";

        Storage::disk('public')->put($relativePath, $data);

        Log::info('Image stored as raw fallback (GD could not decode)', ['path' => $relativePath]);

        return $relativePath;
    }

    private function detectExtension(string $data): string
    {
        $header = substr($data, 0, 16);

        if (str_starts_with($header, 'RIFF') && str_contains($header, 'WEBP')) {
            return 'webp';
        }

        if (str_starts_with($header, "\x89PNG")) {
            return 'png';
        }

        if (str_starts_with($header, "\xFF\xD8\xFF")) {
            return 'jpg';
        }

        if (str_starts_with($header, 'GIF')) {
            return 'gif';
        }

        return 'bin';
    }

    private function preserveAlpha(\GdImage $image): void
    {
        imagealphablending($image, true);
        imagesavealpha($image, true);
    }

    private function resize(\GdImage $image, int $maxDimension): \GdImage
    {
        $width = imagesx($image);
        $height = imagesy($image);

        if ($width <= $maxDimension && $height <= $maxDimension) {
            return $image;
        }

        $ratio = min($maxDimension / $width, $maxDimension / $height);
        $newWidth = (int) round($width * $ratio);
        $newHeight = (int) round($height * $ratio);

        $resized = imagecreatetruecolor($newWidth, $newHeight);

        $transparent = imagecolorallocatealpha($resized, 0, 0, 0, 127);
        imagefill($resized, 0, 0, $transparent);
        imagesavealpha($resized, true);
        imagealphablending($resized, false);

        imagecopyresampled($resized, $image, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);

        imagealphablending($resized, true);

        return $resized;
    }

    private function encodeWebp(\GdImage $image): ?string
    {
        return $this->encodeWebpWithQuality($image, self::WEBP_QUALITY);
    }

    private function encodeWebpWithQuality(\GdImage $image, int $quality): ?string
    {
        ob_start();
        $success = imagewebp($image, null, $quality);
        $data = ob_get_clean();

        return ($success && $data !== false && strlen($data) > 0) ? $data : null;
    }

    private function freeMemory(\GdImage $source, \GdImage $resized): void
    {
        imagedestroy($source);

        if ($resized !== $source) {
            imagedestroy($resized);
        }
    }
}
