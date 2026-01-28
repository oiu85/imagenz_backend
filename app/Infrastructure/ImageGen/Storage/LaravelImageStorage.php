<?php

namespace App\Infrastructure\ImageGen\Storage;

use App\Application\ImageGen\DTO\StoredImage;
use App\Application\ImageGen\Ports\ImageStorage;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

final class LaravelImageStorage implements ImageStorage
{
    public function storeFromUrl(
        string $url,
        string $pathPrefix
    ): StoredImage {
        $response = Http::timeout(
            (int) config('image_gen.zai.timeout_seconds', 30)
        )->get($url);

        if (!$response->ok()) {
            throw new \RuntimeException('Failed to download image.');
        }

        $extension = $this->extensionFromResponse(
            $response->header('Content-Type'),
            $url
        );

        return $this->storeBytes(
            $response->body(),
            $pathPrefix,
            $extension
        );
    }

    public function storeFromBase64(
        string $base64,
        string $pathPrefix,
        ?string $extension = null
    ): StoredImage {
        [$payload, $extFromDataUrl] = $this->stripDataUrl($base64);
        $decoded = base64_decode($payload, true);
        if ($decoded === false) {
            throw new \RuntimeException('Failed to decode base64 image.');
        }

        $extension ??= $extFromDataUrl ?? 'png';

        return $this->storeBytes($decoded, $pathPrefix, $extension);
    }

    public function urlForPath(string $path): string
    {
        $disk = Storage::disk($this->disk());
        $visibility = $this->visibility();

        if ($visibility !== 'public' && $disk->providesTemporaryUrls()) {
            $minutes = (int) config('image_gen.storage.signed_url_ttl_minutes', 60);
            return $disk->temporaryUrl($path, now()->addMinutes($minutes));
        }

        return $disk->url($path);
    }

    public function delete(string $path): void
    {
        Storage::disk($this->disk())->delete($path);
    }

    private function disk(): string
    {
        return (string) config('image_gen.storage.disk', 'local');
    }

    private function visibility(): string
    {
        return (string) config('image_gen.storage.visibility', 'public');
    }

    private function extensionFromResponse(
        ?string $contentType,
        string $url
    ): string {
        if ($contentType !== null) {
            $contentType = strtolower($contentType);
            if (str_contains($contentType, 'image/jpeg')) {
                return 'jpg';
            }
            if (str_contains($contentType, 'image/png')) {
                return 'png';
            }
            if (str_contains($contentType, 'image/webp')) {
                return 'webp';
            }
        }

        $path = parse_url($url, PHP_URL_PATH);
        $extension = pathinfo((string) $path, PATHINFO_EXTENSION);

        return $extension !== '' ? $extension : 'png';
    }

    private function storeBytes(
        string $bytes,
        string $pathPrefix,
        string $extension
    ): StoredImage {
        $filename = Str::uuid()->toString().'.'.$extension;
        $path = trim($pathPrefix, '/').'/'.$filename;

        Storage::disk($this->disk())->put(
            $path,
            $bytes,
            ['visibility' => $this->visibility()]
        );

        return new StoredImage($path, $this->urlForPath($path));
    }

    /**
     * @return array{0: string, 1: string|null}
     */
    private function stripDataUrl(string $value): array
    {
        if (!str_starts_with($value, 'data:')) {
            return [$value, null];
        }

        $parts = explode(',', $value, 2);
        if (count($parts) !== 2) {
            return [$value, null];
        }

        $mime = $parts[0];
        $extension = null;
        if (str_contains($mime, 'image/jpeg')) {
            $extension = 'jpg';
        } elseif (str_contains($mime, 'image/png')) {
            $extension = 'png';
        } elseif (str_contains($mime, 'image/webp')) {
            $extension = 'webp';
        }

        return [$parts[1], $extension];
    }
}
