<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Middleware\RequireRoleMiddleware;
use flight\Engine;
use flight\Session;
use PHPUnit\Framework\TestCase;

class RequireRoleMiddlewareTest extends TestCase
{
    public function testRejectsUnauthenticatedUser(): void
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
        $session->method('get')->willReturn(null);

        $middleware = new RequireRoleMiddleware($app, $session);

        $this->assertFalse($middleware->before([]));
        $this->assertSame(['/login'], $redirects);
    }

    public function testAllowsMatchingRole(): void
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
            if ($key === 'auth.user_id') return 42;
            if ($key === 'auth.role') return 'administrateur';
            return null;
        });

        $middleware = new RequireRoleMiddleware($app, $session);
        $middleware->setRoles(['administrateur']);

        $this->assertTrue($middleware->before([]));
    }
}
