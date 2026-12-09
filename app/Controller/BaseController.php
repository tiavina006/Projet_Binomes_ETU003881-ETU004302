<?php

declare(strict_types=1);

namespace App\Controller;

use flight\Engine;
use flight\Session;

/**
 * Shared HTTP helpers for the application controllers.
 *
 * Keeps CSRF, one-time form tokens, flash messages, layout data and small
 * formatting helpers in one place. Controllers stay responsible for their
 * own validation and SQL.
 */
abstract class BaseController
{
    /** @var Engine */
    protected $app;

    protected Session $session;

    /** @param Engine $app */
    public function __construct(Engine $app, Session $session)
    {
        $this->app = $app;
        $this->session = $session;
    }

    protected function baseUrl(): string
    {
        $base = (string) $this->app->get('flight.base_url');
        return rtrim($base, '/') . '/';
    }

    protected function redirectTo(string $path): void
    {
        $this->app->redirect($this->baseUrl() . ltrim($path, '/'));
    }

    protected function queryParam(string $name, string $default = ''): string
    {
        $value = $this->app->request()->query[$name] ?? $default;
        return is_scalar($value) ? trim((string) $value) : $default;
    }

    protected function postParam(string $name, string $default = ''): string
    {
        $value = $this->app->request()->data[$name] ?? $default;
        return is_scalar($value) ? trim((string) $value) : $default;
    }

    protected function validCsrf(): bool
    {
        $submitted = $this->postParam('csrf_token');
        $stored = (string) $this->session->get('csrf_token', '');
        return $stored !== '' && hash_equals($stored, $submitted);
    }

    /**
     * Issue (or reuse) a one-time token for a form.
     *
     * The token is consumed only after server-side validation succeeds, so a
     * double submit cannot insert/update twice while a corrected form remains
     * usable after validation errors.
     */
    protected function issueFormToken(string $form): string
    {
        $tokens = $this->session->get('form_tokens');
        $tokens = is_array($tokens) ? $tokens : [];

        $current = $tokens[$form] ?? null;
        if (is_string($current) && $current !== '') {
            return $current;
        }

        $token = bin2hex(random_bytes(32));
        $tokens[$form] = $token;
        $this->session->set('form_tokens', $tokens);

        return $token;
    }

    protected function consumeFormToken(string $form): bool
    {
        $tokens = $this->session->get('form_tokens');
        $tokens = is_array($tokens) ? $tokens : [];

        $stored = $tokens[$form] ?? null;
        $submitted = $this->postParam('form_token');
        if (!is_string($stored) || $stored === '' || !hash_equals($stored, $submitted)) {
            return false;
        }

        unset($tokens[$form]);
        $this->session->set('form_tokens', $tokens);

        return true;
    }

    protected function csrfToken(): string
    {
        $token = (string) $this->session->get('csrf_token', '');
        if ($token === '') {
            $token = bin2hex(random_bytes(32));
            $this->session->set('csrf_token', $token);
        }
        return $token;
    }

    protected function flash(string $type, string $message): void
    {
        $this->session->set('flash', ['type' => $type, 'message' => $message]);
    }

    /**
     * @return array<string,mixed>
     */
    protected function authViewData(): array
    {
        $userId = $this->session->get('auth.user_id');
        if ($userId === null) {
            return ['authenticated' => false];
        }

        return [
            'authenticated' => true,
            'name' => (string) $this->session->get('auth.name', ''),
            'role' => (string) $this->session->get('auth.role', ''),
        ];
    }

    /**
     * @param array<string,mixed> $data
     */
    protected function renderPage(string $template, array $data = [], int $status = 200): void
    {
        if ($status !== 200) {
            $this->app->response()->status($status);
        }

        $data['auth'] = $this->authViewData();
        $data['csrf_token'] = $this->csrfToken();
        $data['base_url'] = $this->baseUrl();

        $this->app->render($template, $data);
    }

    protected function notFoundPage(string $message = "La page demandée n'existe pas ou a été déplacée."): void
    {
        $this->renderPage('auth/not_found', [
            'title' => 'Élément introuvable',
            'message' => $message,
        ], 404);
    }

    /**
     * @return array{page:int,perPage:int,total:int,totalPages:int,from:int,to:int}
     */
    protected function paginationData(int $total, int $page, int $perPage): array
    {
        $perPage = max(1, min(100, $perPage));
        $totalPages = max(1, (int) ceil($total / $perPage));
        $page = max(1, min($page, $totalPages));

        return [
            'page' => $page,
            'perPage' => $perPage,
            'total' => $total,
            'totalPages' => $totalPages,
            'from' => $total === 0 ? 0 : (($page - 1) * $perPage) + 1,
            'to' => min($total, $page * $perPage),
        ];
    }

    protected function formatDateTime(string $value): string
    {
        if ($value === '') {
            return '—';
        }

        $timestamp = strtotime(str_replace('T', ' ', $value));
        if ($timestamp === false) {
            return $value;
        }

        return date('d/m/Y à H:i', $timestamp);
    }

    protected function toDateTimeLocal(string $value): string
    {
        $timestamp = strtotime(str_replace('T', ' ', $value));
        if ($timestamp === false) {
            return '';
        }

        return date('Y-m-d\TH:i', $timestamp);
    }

    protected function formatMoney(int $centimes): string
    {
        return number_format($centimes / 100, 0, ',', ' ') . ' Ar';
    }

    protected function centsToAriaryInput(int $centimes): string
    {
        $value = number_format($centimes / 100, 2, '.', '');
        if (strpos($value, '.') !== false) {
            $value = rtrim(rtrim($value, '0'), '.');
        }
        return $value === '' ? '0' : $value;
    }

    /**
     * @param mixed $row
     * @return array<string,mixed>
     */
    protected function rowToArray($row): array
    {
        if (is_object($row) && method_exists($row, 'getData')) {
            /** @var mixed $data */
            $data = $row->getData();
            return is_array($data) ? $data : [];
        }

        return is_array($row) ? $row : [];
    }

    /**
     * @param mixed $row
     * @return array<string,mixed>
     */
    protected function rowOr404($row, string $message = "L'élément demandé n'existe pas."): array
    {
        $data = $this->rowToArray($row);
        if ($data === []) {
            $this->notFoundPage($message);
        }
        return $data;
    }
}
