<?php

namespace App\Infrastructure\ImageGen\Providers;

use App\Application\ImageGen\DTO\ProviderCreateResponse;
use App\Application\ImageGen\DTO\ProviderResult;
use App\Application\ImageGen\DTO\ProviderResultStatus;
use App\Application\ImageGen\Ports\ImageProviderClient;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;

final class ZaiImageProviderClient implements ImageProviderClient
{
    public function createImage(
        string $prompt,
        string $size,
        string $quality,
        string $userId
    ): ProviderCreateResponse {
        $response = $this->client()->post(
            '/async/images/generations',
            [
                'model' => 'glm-image',
                'prompt' => $prompt,
                'size' => $size,
                'quality' => $quality,
                'user_id' => $userId,
            ]
        );

        $payload = $response->json() ?? [];
        $errorCode = $this->extractErrorCode($payload);
        $errorMessage = $this->extractErrorMessage($payload);

        $taskId = data_get($payload, 'data.id')
            ?? data_get($payload, 'id')
            ?? data_get($payload, 'data.task_id');

        $requestId = data_get($payload, 'data.request_id')
            ?? data_get($payload, 'request_id');

        if (!$response->ok()) {
            $errorCode ??= -1;
            $errorMessage ??= 'Provider request failed.';
        }

        if ($taskId === null) {
            $errorCode ??= -1;
            $errorMessage ??= 'Provider did not return a task id.';
            $taskId = '';
        }

        return new ProviderCreateResponse(
            $taskId,
            $requestId,
            $errorCode,
            $errorMessage,
            $payload
        );
    }

    public function fetchResult(string $taskId): ProviderResult
    {
        $response = $this->client()->get('/async-result/'.$taskId);
        $payload = $response->json() ?? [];

        $errorCode = $this->extractErrorCode($payload);
        $errorMessage = $this->extractErrorMessage($payload);

        if (!$response->ok()) {
            $errorCode ??= -1;
            $errorMessage ??= 'Provider result request failed.';
        }

        $status = $this->mapStatus($payload);
        $imageUrls = $this->extractImageUrls($payload);

        return new ProviderResult(
            $status,
            $imageUrls,
            [],
            $errorCode,
            $errorMessage,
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

    private function mapStatus(array $payload): ProviderResultStatus
    {
        $raw = strtolower((string) (
            data_get($payload, 'data.status')
            ?? data_get($payload, 'status')
            ?? data_get($payload, 'data.state')
            ?? ''
        ));

        return match ($raw) {
            'succeeded', 'success', 'completed' => ProviderResultStatus::SUCCESS,
            'failed', 'error' => ProviderResultStatus::FAILED,
            default => ProviderResultStatus::PROCESSING,
        };
    }

    /**
     * @return array<int, string>
     */
    private function extractImageUrls(array $payload): array
    {
        $candidates = [
            data_get($payload, 'data.result.images'),
            data_get($payload, 'data.images'),
            data_get($payload, 'data.output.images'),
            data_get($payload, 'output.images'),
            data_get($payload, 'images'),
            data_get($payload, 'data.result'),
        ];

        foreach ($candidates as $candidate) {
            if (is_string($candidate) && $candidate !== '') {
                return [$candidate];
            }

            if (is_array($candidate)) {
                $urls = $this->extractUrlsFromArray($candidate);
                if (!empty($urls)) {
                    return $urls;
                }
            }
        }

        return [];
    }

    /**
     * @param array<int, mixed> $values
     * @return array<int, string>
     */
    private function extractUrlsFromArray(array $values): array
    {
        $urls = [];

        foreach ($values as $value) {
            if (is_string($value)) {
                $urls[] = $value;
                continue;
            }

            if (is_array($value)) {
                $url = data_get($value, 'url')
                    ?? data_get($value, 'image_url');
                if (is_string($url) && $url !== '') {
                    $urls[] = $url;
                }
            }
        }

        return array_values(array_filter($urls));
    }
}
