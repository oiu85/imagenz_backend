<?php

namespace App\Infrastructure\ImageGen\Providers;

use App\Application\ImageGen\DTO\ProviderResult;
use App\Application\ImageGen\DTO\ProviderResultStatus;
use App\Application\ImageGen\Ports\SyncImageProviderClient;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;

final class CogViewImageProviderClient implements SyncImageProviderClient
{
    public function generateImage(
        string $prompt,
        string $size,
        string $userId
    ): ProviderResult {
        $response = $this->client()->post(
            '/images/generations',
            [
                'model' => (string) config(
                    'image_gen.cogview.model',
                    'cogview-4-250304'
                ),
                'prompt' => $prompt,
                'size' => $size,
            ]
        );

        $payload = $response->json() ?? [];
        $errorCode = $this->extractErrorCode($payload);
        $errorMessage = $this->extractErrorMessage($payload);

        if (!$response->ok()) {
            $errorCode ??= -1;
            $errorMessage ??= 'Provider request failed.';
        }

        if ($errorCode !== null) {
            return new ProviderResult(
                ProviderResultStatus::FAILED,
                [],
                [],
                $errorCode,
                $errorMessage,
                $payload
            );
        }

        $imageUrls = $this->extractImageUrls($payload);
        if (empty($imageUrls)) {
            return new ProviderResult(
                ProviderResultStatus::FAILED,
                [],
                [],
                null,
                'Provider did not return an image URL.',
                $payload
            );
        }

        return new ProviderResult(
            ProviderResultStatus::SUCCESS,
            $imageUrls,
            [],
            null,
            null,
            $payload
        );
    }

    private function client(): PendingRequest
    {
        return Http::baseUrl(config('image_gen.zai.base_url'))
            ->timeout((int) config('image_gen.zai.timeout_seconds', 30))
            ->acceptJson()
            ->withToken(config('image_gen.zai.api_key'));
    }

    private function extractErrorCode(array $payload): ?int
    {
        $code = data_get($payload, 'error.code')
            ?? data_get($payload, 'code');

        return $code !== null ? (int) $code : null;
    }

    private function extractErrorMessage(array $payload): ?string
    {
        return data_get($payload, 'error.message')
            ?? data_get($payload, 'message');
    }

    /**
     * @return array<int, string>
     */
    private function extractImageUrls(array $payload): array
    {
        $candidate = data_get($payload, 'data');
        if (is_array($candidate)) {
            $urls = [];
            foreach ($candidate as $item) {
                if (!is_array($item)) {
                    continue;
                }
                $url = data_get($item, 'url')
                    ?? data_get($item, 'image_url');
                if (is_string($url) && $url !== '') {
                    $urls[] = $url;
                }
            }
            if (!empty($urls)) {
                return $urls;
            }
        }

        $url = data_get($payload, 'data.url')
            ?? data_get($payload, 'url');

        return is_string($url) && $url !== '' ? [$url] : [];
    }
}
