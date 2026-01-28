<?php

namespace App\Infrastructure\ImageGen\Providers;

use App\Application\ImageGen\DTO\ProviderCreateResponse;
use App\Application\ImageGen\DTO\ProviderResult;
use App\Application\ImageGen\DTO\ProviderResultStatus;
use App\Application\ImageGen\Ports\ImageProviderClient;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

final class OpenAiImageProviderClient implements ImageProviderClient
{
    public function createImage(
        string $prompt,
        string $size,
        string $quality,
        string $userId
    ): ProviderCreateResponse {
        $response = $this->client()->post(
            '/images/generations',
            [
                'model' => (string) config(
                    'image_gen.openai.model',
                    'gpt-image-1'
                ),
                'prompt' => $prompt,
                'size' => $size,
                'quality' => $this->mapQuality($quality),
                'user' => $userId,
                'n' => 1,
            ]
        );

        $payload = $response->json() ?? [];
        $requestId = $response->header('x-request-id');

        if (!$response->ok()) {
            $errorCode = $this->extractErrorCode($payload) ?? -1;
            $errorMessage = $this->extractErrorMessage($payload)
                ?? 'OpenAI request failed.';

            return new ProviderCreateResponse(
                '',
                $requestId,
                $errorCode,
                $errorMessage,
                $payload
            );
        }

        $images = $this->extractImages($payload);
        if (empty($images['urls']) && empty($images['base64'])) {
            return new ProviderCreateResponse(
                '',
                $requestId,
                -1,
                'Provider did not return image data.',
                $payload
            );
        }

        $taskId = (string) Str::uuid();
        Cache::put(
            $this->cacheKey($taskId),
            [
                'urls' => $images['urls'],
                'base64' => $images['base64'],
                'raw' => $payload,
            ],
            now()->addSeconds(
                (int) config('image_gen.openai.cache_ttl_seconds', 300)
            )
        );

        return new ProviderCreateResponse(
            $taskId,
            $requestId,
            null,
            null,
            $payload
        );
    }

    public function fetchResult(string $taskId): ProviderResult
    {
        $cached = Cache::get($this->cacheKey($taskId));
        if ($cached === null) {
            return new ProviderResult(
                ProviderResultStatus::PROCESSING,
                [],
                [],
                null,
                null,
                []
            );
        }

        Cache::forget($this->cacheKey($taskId));

        $urls = is_array($cached['urls'] ?? null)
            ? $cached['urls']
            : [];
        $base64 = is_array($cached['base64'] ?? null)
            ? $cached['base64']
            : [];

        if (empty($urls) && empty($base64)) {
            return new ProviderResult(
                ProviderResultStatus::FAILED,
                [],
                [],
                -1,
                'Provider did not return image data.',
                $cached['raw'] ?? []
            );
        }

        return new ProviderResult(
            ProviderResultStatus::SUCCESS,
            $urls,
            $base64,
            null,
            null,
            $cached['raw'] ?? []
        );
    }

    private function client(): PendingRequest
    {
        return Http::baseUrl(config('image_gen.openai.base_url'))
            ->timeout((int) config('image_gen.openai.timeout_seconds', 30))
            ->acceptJson()
            ->withToken(config('image_gen.openai.api_key'));
    }

    private function extractErrorCode(array $payload): ?int
    {
        $code = data_get($payload, 'error.code');

        return $code !== null ? (int) $code : null;
    }

    private function extractErrorMessage(array $payload): ?string
    {
        return data_get($payload, 'error.message');
    }

    /**
     * @return array{urls: array<int, string>, base64: array<int, string>}
     */
    private function extractImages(array $payload): array
    {
        $urls = [];
        $base64 = [];
        $data = data_get($payload, 'data');

        if (!is_array($data)) {
            return ['urls' => [], 'base64' => []];
        }

        foreach ($data as $item) {
            if (!is_array($item)) {
                continue;
            }

            $url = data_get($item, 'url');
            if (is_string($url) && $url !== '') {
                $urls[] = $url;
            }

            $b64 = data_get($item, 'b64_json');
            if (is_string($b64) && $b64 !== '') {
                $base64[] = $b64;
            }
        }

        return ['urls' => $urls, 'base64' => $base64];
    }

    private function mapQuality(string $quality): string
    {
        return match (strtolower($quality)) {
            'hd', 'high' => 'high',
            'low' => 'low',
            default => 'medium',
        };
    }

    private function cacheKey(string $taskId): string
    {
        return 'image_gen:openai:'.$taskId;
    }
}
