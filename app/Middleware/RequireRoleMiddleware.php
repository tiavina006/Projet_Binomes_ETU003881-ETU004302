<?php

declare(strict_types=1);

namespace App\Middleware;

use flight\Engine;
use flight\Session;

class RequireRoleMiddleware
{
    /** @var Engine<object> */
    private $app;
    private Session $session;

    /** @var array<int,string> */
    private array $roles = [];

    /** @param Engine<object> $app */
    public function __construct(Engine $app, Session $session)
    {
        $this->app = $app;
        $this->session = $session;
    }

    /** @param array<int,string> $roles */
    public function setRoles(array $roles): self
    {
        $this->roles = $roles;
        return $this;
    }

    /** @param array<string,mixed> $params */
    public function before(array $params): bool
    {
        $userId = $this->session->get('auth.user_id');
        if ($userId === null) {
            $this->app->redirect($this->baseUrl() . 'login');
            return false;
        }

        $role = (string) $this->session->get('auth.role', '');
        if ($this->roles !== [] && !in_array($role, $this->roles, true)) {
            $this->app->redirect($this->baseUrl() . 'acces-refuse');
            return false;
        }

        return true;
    }

    private function baseUrl(): string
    {
        $base = (string) $this->app->get('flight.base_url');
        return rtrim($base, '/') . '/';
    }
}
