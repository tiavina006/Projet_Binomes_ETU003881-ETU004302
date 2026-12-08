<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Middleware\RequireManagerMiddleware;
use flight\Engine;
use flight\Session;
use PHPUnit\Framework\TestCase;

class RequireManagerMiddlewareTest extends TestCase
{
    public function testAllowsGestionnaire(): void
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['get'])
            ->getMock();
        $app->method('get')->with('flight.base_url')->willReturn('/');

        $session = $this->getMockBuilder(Session::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['get'])
            ->getMock();
        $session->method('get')->willReturnCallback(static function (string $key) {
            if ($key === 'auth.user_id') {
                return 7;
            }
            if ($key === 'auth.role') {
                return 'gestionnaire';
            }
            return null;
        });

        $middleware = new RequireManagerMiddleware($app, $session);

        $this->assertTrue($middleware->before([]));
    }

    public function testRejectsGuichetierWithRedirect(): void
    {
        $redirects = [];
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['get'])
            ->addMethods(['redirect'])
            ->getMock();
        $app->method('get')->with('flight.base_url')->willReturn('/');
        $app->method('redirect')->willReturnCallback(static function (string $url) use (&$redirects): void {
            $redirects[] = $url;
        });

        $session = $this->getMockBuilder(Session::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['get'])
            ->getMock();
        $session->method('get')->willReturnCallback(static function (string $key) {
            if ($key === 'auth.user_id') {
                return 7;
            }
            if ($key === 'auth.role') {
                return 'guichetier';
            }
            return null;
        });

        $middleware = new RequireManagerMiddleware($app, $session);

        $this->assertFalse($middleware->before([]));
        $this->assertSame(['/acces-refuse'], $redirects);
    }
}
