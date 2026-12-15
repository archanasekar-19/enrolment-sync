<?php

declare(strict_types=1);

namespace EnrolmentSync\Http;

/**
 * A status, headers and a body. The body is either a string or a function that
 * writes to an output stream, so large results are sent while they are produced.
 */
final readonly class Response
{
    /**
     * @param array<string, string>           $headers
     * @param string|\Closure(resource): void $body
     */
    private function __construct(
        public int $status,
        public array $headers,
        public string|\Closure $body,
    ) {
    }

    public static function json(mixed $data, int $status = 200): self
    {
        return new self($status, ['Content-Type' => 'application/json'], json_encode($data, JSON_THROW_ON_ERROR) . "\n");
    }

    public static function error(string $message, int $status): self
    {
        return self::json(['error' => $message], $status);
    }

    /**
     * @param \Closure(resource): void $writer
     * @param array<string, string>    $headers
     */
    public static function stream(\Closure $writer, array $headers): self
    {
        return new self(200, $headers, $writer);
    }

    /** @param resource $out */
    public function writeBody($out): void
    {
        if (is_string($this->body)) {
            fwrite($out, $this->body);

            return;
        }
        ($this->body)($out);
    }

    public function send(): void
    {
        http_response_code($this->status);
        foreach ($this->headers as $name => $value) {
            header($name . ': ' . $value);
        }
        $out = fopen('php://output', 'wb');
        $this->writeBody($out);
        fclose($out);
    }
}