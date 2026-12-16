<?php

declare(strict_types=1);

namespace EnrolmentSync\Mcp;

/**
 * Tokens that prove a preview was seen before an apply.
 *
 * A token is tied to the file's content (SHA-256), not just its name, so editing the
 * file after the preview makes the token useless. Tokens are single use and expire.
 * They live in memory: an MCP stdio server is one process per client session.
 */
final class PreviewTokens
{
    /** @var array<string, array{hash: string, expires: int}> */
    private array $issued = [];

    /** @param \Closure(): int $clock returns the current Unix time (replaceable in tests) */
    public function __construct(
        private readonly int $lifetimeSeconds = 900,
        private readonly ?\Closure $clock = null,
    ) {
    }

    public function issue(string $fileHash): string
    {
        $token = bin2hex(random_bytes(16));
        $this->issued[$token] = ['hash' => $fileHash, 'expires' => $this->now() + $this->lifetimeSeconds];

        return $token;
    }

    /**
     * Uses up the token if it is valid for this file content.
     *
     * @return string|null why the token was refused, or null if it was accepted
     */
    public function redeem(string $token, string $fileHash): ?string
    {
        $entry = $this->issued[$token] ?? null;
        if ($entry === null) {
            return 'Unknown or already used token. Run preview_import first and use the token it returns.';
        }
        if ($entry['expires'] < $this->now()) {
            unset($this->issued[$token]);

            return 'The token has expired. Run preview_import again.';
        }
        if (!hash_equals($entry['hash'], $fileHash)) {
            return 'The file has changed since it was previewed. Run preview_import again.';
        }

        unset($this->issued[$token]); // single use: one preview, one apply

        return null;
    }

    private function now(): int
    {
        return $this->clock !== null ? ($this->clock)() : time();
    }
}