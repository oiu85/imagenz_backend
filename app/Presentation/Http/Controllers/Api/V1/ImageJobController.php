<?php

namespace App\Presentation\Http\Controllers\Api\V1;

use App\Application\ImageGen\DTO\CreateImageJobInput;
use App\Application\ImageGen\DTO\ListImageJobsInput;
use App\Application\ImageGen\UseCases\CreateImageJob;
use App\Application\ImageGen\UseCases\CreateCogViewImageJob;
use App\Application\ImageGen\UseCases\DeleteImageJob;
use App\Application\ImageGen\UseCases\GetImageJob;
use App\Application\ImageGen\UseCases\ListImageJobs;
use App\Presentation\Http\Requests\CreateImageJobRequest;
use App\Presentation\Http\Requests\ListImageJobsRequest;
use App\Presentation\Http\Resources\ImageJobCollection;
use App\Presentation\Http\Resources\ImageJobResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Str;

final class ImageJobController extends Controller
{
    public function store(
        CreateImageJobRequest $request,
        CreateImageJob $useCase
    ): JsonResponse {
        $userId = $this->resolveUserId($request) ?? Str::uuid()->toString();

        try {
            $result = $useCase->handle(
                new CreateImageJobInput(
                    $userId,
                    (string) $request->input('prompt'),
                    (string) $request->input('size'),
                    $request->input('quality'),
                    $request->input('idempotency_key')
                )
            );
        } catch (\InvalidArgumentException $exception) {
            return response()->json([
                'message' => $exception->getMessage(),
            ], 422);
        }

        return response()->json(new ImageJobResource($result->job()), 201);
    }

    public function storeCogView(
        CreateImageJobRequest $request,
        CreateCogViewImageJob $useCase
    ): JsonResponse {
        $userId = $this->resolveUserId($request) ?? Str::uuid()->toString();

        try {
            $result = $useCase->handle(
                new CreateImageJobInput(
                    $userId,
                    (string) $request->input('prompt'),
                    (string) $request->input('size'),
                    $request->input('quality'),
                    $request->input('idempotency_key')
                )
            );
        } catch (\InvalidArgumentException $exception) {
            return response()->json([
                'message' => $exception->getMessage(),
            ], 422);
        }

        return response()->json(new ImageJobResource($result->job()), 201);
    }

    public function index(
        ListImageJobsRequest $request,
        ListImageJobs $useCase
    ): JsonResponse {
        $userId = $this->resolveUserId($request);
        if ($userId === null) {
            return response()->json([
                'message' => 'User id is required.',
            ], 422);
        }

        $page = (int) ($request->input('page') ?? 1);
        $perPage = (int) ($request->input('per_page') ?? 20);

        $result = $useCase->handle(
            new ListImageJobsInput($userId, $page, $perPage)
        );

        return response()->json(new ImageJobCollection($result->page()));
    }

    public function show(
        Request $request,
        GetImageJob $useCase,
        string $id
    ): JsonResponse {
        $userId = $this->resolveUserId($request);
        if ($userId === null) {
            return response()->json([
                'message' => 'User id is required.',
            ], 422);
        }

        $job = $useCase->handle($id, $userId);
        if ($job === null) {
            return response()->json([
                'message' => 'Image job not found.',
            ], 404);
        }

        return response()->json(new ImageJobResource($job));
    }

    public function destroy(
        Request $request,
        GetImageJob $getImageJob,
        DeleteImageJob $deleteImageJob,
        string $id
    ): JsonResponse {
        $userId = $this->resolveUserId($request);
        if ($userId === null) {
            return response()->json([
                'message' => 'User id is required.',
            ], 422);
        }

        $job = $getImageJob->handle($id, $userId);
        if ($job === null) {
            return response()->json([
                'message' => 'Image job not found.',
            ], 404);
        }

        $deleteImageJob->handle($id);

        return response()->json(['message' => 'Deleted.']);
    }

    private function resolveUserId(Request $request): ?string
    {
        $user = $request->user();
        if ($user !== null) {
            return (string) $user->getAuthIdentifier();
        }

        return $request->input('user_id')
            ?? $request->header('X-User-Id');
    }
}
