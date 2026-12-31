<?php

namespace Tests\Feature;

use App\Http\PublicErrorResponse;
use Illuminate\Http\Request;
use Tests\TestCase;

class RedisOutageTest extends TestCase
{
    public function test_redis_outage_does_not_expose_diagnostics_or_retry_the_write(): void
    {
        if (!extension_loaded('redis')) {
            $this->markTestSkipped('Requires PhpRedis');
        }

        $manager = \Mockery::mock(\Illuminate\Redis\RedisManager::class);
        $manager->shouldReceive('purge')->once()->with('cache');
        $manager->shouldReceive('purge')->once()->with('default');
        config(['cache.stores.redis.connection' => 'cache', 'cache.stores.redis.lock_connection' => 'default']);
        $this->app->instance('redis', $manager);
        $request = Request::create('/api/test', 'POST');
        $response = (new PublicErrorResponse)(new \RedisException('private diagnostic'), $request);

        $this->assertSame(503, $response->getStatusCode());
        $this->assertSame('5', $response->headers->get('Retry-After'));
        $this->assertTrue($response->headers->hasCacheControlDirective('no-store'));
        $this->assertSame(['message' => 'Temporarily unavailable'], $response->getData(true));
    }
}
