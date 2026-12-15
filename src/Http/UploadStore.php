<?php

declare(strict_types=1);

namespace EnrolmentSync\Http;

/**
 * Keeps uploaded CSV files on disk under a random id, so the same file can be
 * previewed, applied and turned into a rejects report in separate requests.
 */
final class UploadStore
{
    private const ID_PATTERN = '/^[a-f0-9]{32}$/';

    public function __construct(
        private readonly string $directory,
    ) {
    }

    /** @param array<string, string> $env */
    public static function fromEnvironment(array $env): self
    {
        $directory = $env['UPLOAD_DIR'] ?? '';

        return new self($directory !== '' ? $directory : sys_get_temp_dir() . '/enrolment-sync-uploads');
    }

    public function save(string $temporaryPath): string
    {
        if (!is_dir($this->directory) && !@mkdir($this->directory, 0700, true) && !is_dir($this->directory)) {
            throw new \RuntimeException('Cannot create the upload directory');
        }

        $id = bin2hex(random_bytes(16));
        if (!@copy($temporaryPath, $this->path($id))) {
            throw new \RuntimeException('Cannot store the uploaded file');
        }

        return $id;
    }

    /** @throws HttpError 404 for ids that are malformed or unknown */
    public function path(string $id): string
    {
        // The id becomes part of a file path, so only our own 32 hex characters are allowed.
        if (preg_match(self::ID_PATTERN, $id) !== 1) {
            throw new HttpError('Upload not found', 404);
        }

        return $this->directory . '/' . $id . '.csv';
    }

    public function existingPath(string $id): string
    {
        $path = $this->path($id);
        if (!is_file($path)) {
            throw new HttpError('Upload not found', 404);
        }

        return $path;
    }
}