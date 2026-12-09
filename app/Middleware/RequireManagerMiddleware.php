<?php

declare(strict_types=1);

namespace App\Middleware;

use flight\Engine;
use flight\Session;

/**
 * Allows gestionnaires and administrateurs (trip/category management).
 */
class RequireManagerMiddleware
{
    private RequireRoleMiddleware $role;

    public function __construct(Engine $app, Session $session)
    {
        $this->role = new RequireRoleMiddleware($app, $session);
    }

    /** @param array<string,mixed> $params */
    public function before(array $params): bool
    {
        $this->role->setRoles(['gestionnaire', 'administrateur']);
        return $this->role->before($params);
    }
}
