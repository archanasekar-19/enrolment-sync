<?php

declare(strict_types=1);

namespace EnrolmentSync\Http;

/** The parts of an HTTP request the API uses. */
final readonly class Request
{
    /**
     * @param string|null $uploadPath  temporary path of the file sent as the "file" form field
     * @param int|null    $uploadError PHP's UPLOAD_ERR_* code for that field, if one was sent
     */
    public function __construct(
        public string $method,
        public string $path,
        public ?string $uploadPath = null,
        public ?int $uploadError = null,
    ) {
    }

    public static function fromGlobals(): self
    {
        $file = $_FILES['file'] ?? null;
        $error = is_array($file) ? (int) $file['error'] : null;
        $tmp = is_array($file) && $error === UPLOAD_ERR_OK && is_uploaded_file($file['tmp_name'])
            ? $file['tmp_name']
            : null;

        return new self(
            method: strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET'),
            path: (string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH),
            uploadPath: $tmp,
            uploadError: $error,
        );
    }
}