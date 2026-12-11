<?php

namespace Tests\Unit\Providers;

use App\Features\Ai\Contracts\AiClientInterface;
use App\Features\Ai\Services\OpenAiStockGeneratorService;
use App\Features\Stock\Contracts\StockRepositoryInterface;
use App\Features\Stock\Repositories\StockRepository;
use App\Models\User;
use App\Providers\AppServiceProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class AppServiceProviderTest extends TestCase
{
    public function test_service_bindings(): void
    {
        $repo = app(StockRepositoryInterface::class);
        $this->assertInstanceOf(StockRepository::class, $repo);

        $ai = app(AiClientInterface::class);
        $this->assertInstanceOf(OpenAiStockGeneratorService::class, $ai);
    }

    public function test_force_https_configuration(): void
    {
        config(['app.force_https' => true]);

        $provider = new AppServiceProvider($this->app);
        $provider->boot();

        $generated = URL::to('/test');
        $this->assertStringStartsWith('https://', $generated);

        // Reset
        config(['app.force_https' => false]);
    }

    public function test_rate_limiters(): void
    {
        $limiter = RateLimiter::limiter('web');
        $this->assertNotNull($limiter);

        // Guests are keyed by IP address.
        $guest = Request::create('/test', 'GET', server: ['REMOTE_ADDR' => '10.0.0.5']);
        $guestLimit = $limiter($guest);
        $this->assertEquals(60, $guestLimit->maxAttempts);
        $this->assertEquals(60, $guestLimit->decaySeconds);
        $this->assertEquals('10.0.0.5', $guestLimit->key);

        // Authenticated users are keyed by user id.
        $user = User::factory()->make(['id' => 42]);
        $authed = Request::create('/test', 'GET');
        $authed->setUserResolver(fn () => $user);
        $this->assertEquals(42, $limiter($authed)->key);

        $this->assertNull(RateLimiter::limiter('1000-per-second'));
    }

    public function test_web_routes_return_429_after_60_requests_per_minute(): void
    {
        for ($i = 0; $i < 60; $i++) {
            $this->get('/')->assertRedirect(route('login'));
        }

        $this->get('/')->assertStatus(429);
    }
}
