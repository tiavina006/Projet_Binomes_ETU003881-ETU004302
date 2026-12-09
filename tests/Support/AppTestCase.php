<?php

declare(strict_types=1);

namespace Tests\Support;

use flight\database\SimplePdo;
use flight\Engine;
use flight\net\Request;
use flight\net\Response;
use flight\util\Collection;
use PHPUnit\Framework\TestCase;

/**
 * Boots the pieces controllers expect (Engine, Request, Response, Session, DB)
 * without starting a web server or rendering the real views.
 *
 * Rendered calls and redirects are captured on the test case for assertions.
 */
abstract class AppTestCase extends TestCase
{
    protected Engine $app;
    protected Request $request;
    protected Response $response;
    protected FakeSession $session;
    protected SimplePdo $db;

    /** @var array<int,array{template:string,data:array<string,mixed>}> */
    protected array $rendered = [];

    /** @var array<int,string> */
    protected array $redirects = [];

    /**
     * @param array<string,mixed> $sessionValues
     * @param array<string,mixed> $query
     * @param array<string,mixed> $post
     */
    protected function boot(array $sessionValues = [], array $query = [], array $post = []): void
    {
        $this->session = new FakeSession($sessionValues);
        $this->response = new Response();
        $this->rendered = [];
        $this->redirects = [];

        $this->request = new Request();
        $this->request->query = new Collection($query);
        $this->request->data = new Collection($post);

        $app = new Engine();
        $app->set('flight.base_url', '/');
        $app->map('request', function (): Request {
            return $this->request;
        });
        $app->map('response', function (): Response {
            return $this->response;
        });
        $app->map('redirect', function (string $url): void {
            $this->redirects[] = $url;
        });
        $app->map('render', function (string $template, array $data = []): void {
            $this->rendered[] = ['template' => $template, 'data' => $data];
        });

        $this->app = $app;

        $this->db = new SimplePdo('sqlite::memory:');
        $this->db->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);
        $this->db->exec('PRAGMA foreign_keys = ON');
    }

    protected function createSchema(string $sql): void
    {
        $this->db->exec($sql);
    }

    /** @param array<string,mixed> $values */
    protected function withSession(array $values): void
    {
        $this->session = new FakeSession($values);
    }

    /**
     * @param array<string,mixed> $query
     * @param array<string,mixed> $post
     */
    protected function withRequest(array $query = [], array $post = []): void
    {
        $request = new Request();
        $request->query = new Collection($query);
        $request->data = new Collection($post);
        $this->request = $request;
    }

    /** @return array<string,mixed> */
    protected function lastRenderedData(): array
    {
        if ($this->rendered === []) {
            $this->fail('No template was rendered.');
        }

        return $this->rendered[count($this->rendered) - 1]['data'];
    }

    protected function lastRenderedTemplate(): string
    {
        if ($this->rendered === []) {
            $this->fail('No template was rendered.');
        }

        return $this->rendered[count($this->rendered) - 1]['template'];
    }
}
