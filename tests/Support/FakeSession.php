<?php

declare(strict_types=1);

namespace Tests\Support;

use flight\Session;

/**
 * In-memory Session replacement for controller unit tests.
 *
 * Avoids touching session files or PHP's native session machinery while
 * preserving the subset of the API the application controllers use.
 */
final class FakeSession extends Session
{
    /** @var array<string,mixed> */
    private array $values = [];

    /** @param array<string,mixed> $values */
    public function __construct(array $values = [])
    {
        $this->values = $values;
    }

    /** @return mixed */
    public function get(string $key, $default = null)
    {
        return $this->values[$key] ?? $default;
    }

    /** @param mixed $value */
    public function set(string $key, $value): Session
    {
        $this->values[$key] = $value;
        return $this;
    }

    public function delete(string $key): Session
    {
        unset($this->values[$key]);
        return $this;
    }

    public function regenerate(bool $deleteOldFile = false): Session
    {
        return $this;
    }

    public function destroy($id): bool
    {
        $this->values = [];
        return true;
    }

    /** @return array<string,mixed> */
    public function all(): array
    {
        return $this->values;
    }
}
