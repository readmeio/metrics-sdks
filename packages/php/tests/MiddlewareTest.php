<?php

namespace ReadMe\Tests;

use Orchestra\Testbench\TestCase;
use ReadMe\Metrics;
use ReadMe\MetricsException;
use ReadMe\Middleware;
use ReadMe\Tests\Fixtures\TestHandler;
use ReadMe\Tests\Fixtures\TestHandlerWithoutInterface;

class MiddlewareTest extends TestCase
{
    public function testAcceptsGroupHandlerThatImplementsHandler(): void
    {
        config(['readme.api_key' => 'fakeApiKey', 'readme.group_handler' => TestHandler::class]);

        $this->assertSame(TestHandler::class, $this->getMetrics(new Middleware())->group_handler);
    }

    public function testAcceptsGroupHandlerWithConstructGroupButNoInterface(): void
    {
        config(['readme.api_key' => 'fakeApiKey', 'readme.group_handler' => TestHandlerWithoutInterface::class]);

        $this->assertSame(TestHandlerWithoutInterface::class, $this->getMetrics(new Middleware())->group_handler);
    }

    public function testRejectsGroupHandlerWithoutConstructGroup(): void
    {
        config(['readme.api_key' => 'fakeApiKey', 'readme.group_handler' => \stdClass::class]);

        $this->expectException(MetricsException::class);
        new Middleware();
    }

    public function testReadsDenylistAndAllowlistConfig(): void
    {
        config([
            'readme.api_key' => 'fakeApiKey',
            'readme.group_handler' => TestHandler::class,
            'readme.denylist' => ['password'],
            'readme.allowlist' => ['email'],
        ]);

        $metrics = $this->getMetrics(new Middleware());
        $this->assertSame(['password'], $metrics->getDenylist());
        $this->assertSame(['email'], $metrics->getAllowlist());
    }

    public function testFallsBackToLegacyBlacklistAndWhitelistConfig(): void
    {
        config([
            'readme.api_key' => 'fakeApiKey',
            'readme.group_handler' => TestHandler::class,
            'readme.blacklist' => ['password'],
            'readme.whitelist' => ['email'],
        ]);

        $metrics = $this->getMetrics(new Middleware());
        $this->assertSame(['password'], $metrics->getDenylist());
        $this->assertSame(['email'], $metrics->getAllowlist());
    }

    private function getMetrics(Middleware $middleware): Metrics
    {
        $property = new \ReflectionProperty(Middleware::class, 'metrics');

        /** @var Metrics */
        return $property->getValue($middleware);
    }
}
