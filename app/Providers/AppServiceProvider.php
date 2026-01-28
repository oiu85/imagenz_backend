<?php

namespace App\Providers;

use App\Application\ImageGen\Ports\Clock;
use App\Application\ImageGen\Ports\IdGenerator;
use App\Application\ImageGen\Ports\ImageJobDispatcher;
use App\Application\ImageGen\Ports\ImageProviderClient;
use App\Application\ImageGen\Ports\ImageStorage;
use App\Application\ImageGen\Ports\SyncImageProviderClient;
use App\Domain\ImageGen\Repositories\ImageJobRepository;
use App\Domain\ImageGen\Services\ImagePolicy;
use App\Infrastructure\ImageGen\Clock\SystemClock;
use App\Infrastructure\ImageGen\Id\UuidGenerator;
use App\Infrastructure\ImageGen\Providers\CogViewImageProviderClient;
use App\Infrastructure\ImageGen\Providers\OpenAiImageProviderClient;
use App\Infrastructure\ImageGen\Providers\ZaiImageProviderClient;
use App\Infrastructure\ImageGen\Queue\LaravelImageJobDispatcher;
use App\Infrastructure\ImageGen\Repositories\LaravelImageJobRepository;
use App\Infrastructure\ImageGen\Storage\LaravelImageStorage;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(ImageJobRepository::class, LaravelImageJobRepository::class);
        $this->app->bind(ImageProviderClient::class, function ($app) {
            $provider = (string) config('image_gen.provider', 'zai');

            return match ($provider) {
                'openai' => $app->make(OpenAiImageProviderClient::class),
                default => $app->make(ZaiImageProviderClient::class),
            };
        });
        $this->app->bind(ImageStorage::class, LaravelImageStorage::class);
        $this->app->bind(Clock::class, SystemClock::class);
        $this->app->bind(IdGenerator::class, UuidGenerator::class);
        $this->app->bind(ImageJobDispatcher::class, LaravelImageJobDispatcher::class);
        $this->app->bind(
            SyncImageProviderClient::class,
            CogViewImageProviderClient::class
        );
        $this->app->singleton(ImagePolicy::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        RateLimiter::for('image-jobs', function (Request $request) {
            $userId = $request->user()?->getAuthIdentifier()
                ?? $request->input('user_id')
                ?? $request->header('X-User-Id')
                ?? $request->ip();

            return Limit::perMinute(
                (int) config('image_gen.limits.requests_per_minute')
            )->by((string) $userId);
        });
    }
}
