<?php

declare(strict_types=1);

namespace App\Middleware;

use flight\Engine;
use flight\Session;

class RequireAdminMiddleware
{
    private RequireRoleMiddleware $role;

    public function __construct(Engine $app, Session $session)
    {
        $this->role = new RequireRoleMiddleware($app, $session);
    }

    /** @param array<string,mixed> $params */
    public function before(array $params): bool
    {
        $this->role->setRoles(['administrateur']);
        return $this->role->before($params);
    }
}
