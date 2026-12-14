<?php

declare(strict_types=1);

namespace EnrolmentSync\Config;

final readonly class DbConfig
{
    public function __construct(
        public string $host,
        public int $port,
        public string $name,
        public string $user,
        public string $password,
    ) {
    }

    /**
     * Built from an array rather than reading getenv() inside, so there is no
     * hidden global state and tests can pass any values they like.
     *
     * @param array<string, string> $env
     */
    public static function fromEnvironment(array $env): self
    {
        $missing = array_values(array_filter(
            ['DB_HOST', 'DB_NAME', 'DB_USER'],
            static fn (string $key): bool => trim($env[$key] ?? '') === '',
        ));
        if ($missing !== []) {
            throw new ConfigException('Missing database settings: ' . implode(', ', $missing));
        }

        $port = trim($env['DB_PORT'] ?? '5432');
        if (!ctype_digit($port) || (int) $port < 1 || (int) $port > 65535) {
            throw new ConfigException(sprintf('DB_PORT must be a port number, got "%s"', $port));
        }

        return new self(
            host: $env['DB_HOST'],
            port: (int) $port,
            name: $env['DB_NAME'],
            user: $env['DB_USER'],
            password: $env['DB_PASSWORD'] ?? '',
        );
    }

    public function dsn(): string
    {
        return sprintf('pgsql:host=%s;port=%d;dbname=%s', $this->host, $this->port, $this->name);
    }
}