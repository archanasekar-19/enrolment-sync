<?php

declare(strict_types=1);

namespace EnrolmentSync\Http;

use EnrolmentSync\Config\ConfigException;
use EnrolmentSync\Csv\CsvException;
use EnrolmentSync\Csv\CsvReader;
use PDO;
use EnrolmentSync\Import\Importer;
use EnrolmentSync\Import\RejectsCsvWriter;

/**
 * The HTTP API: a thin layer over the same Importer the CLI uses.
 *
 *   GET  /api/health
 *   POST /api/uploads                  multipart field "file"  -> {"id": "..."}
 *   GET  /api/uploads/{id}/preview     rows + summary, changes nothing
 *   POST /api/uploads/{id}/apply       rows + summary, saves the changes
 *   GET  /api/uploads/{id}/rejects.csv rows that would be skipped or are in conflict
 */
final class Api
{
    /** @param \Closure(): PDO $connect opens the database only for routes that need it */
    public function __construct(
        private readonly \Closure $connect,
        private readonly UploadStore $uploads,
    ) {
    }

    public function handle(Request $request): Response
    {
        try {
            return $this->route($request);
        } catch (HttpError $e) {
            return Response::error($e->getMessage(), $e->status);
        } catch (CsvException $e) {
            return Response::error($e->getMessage(), 422);
        } catch (ConfigException | \PDOException $e) {
            error_log('enrolment-sync: ' . $e->getMessage());

            return Response::error('The database is not available', 503);
        } catch (\Throwable $e) {
            error_log('enrolment-sync: ' . $e);

            return Response::error('Internal server error', 500);
        }
    }

    private function route(Request $request): Response
    {
        $path = rtrim($request->path, '/');

        if ($path === '/api/health') {
            $this->allow($request, 'GET');

            return Response::json(['status' => 'ok']);
        }

        if ($path === '/api/uploads') {
            $this->allow($request, 'POST');

            return $this->upload($request);
        }

        if (preg_match('#^/api/uploads/([^/]+)/(preview|apply|rejects\.csv)$#', $path, $m) === 1) {
            [, $id, $action] = $m;

            return match ($action) {
                'preview' => $this->preview($request, $id),
                'apply' => $this->apply($request, $id),
                default => $this->rejects($request, $id),
            };
        }

        throw new HttpError('Not found', 404);
    }

    private function upload(Request $request): Response
    {
        if ($request->uploadError === UPLOAD_ERR_INI_SIZE || $request->uploadError === UPLOAD_ERR_FORM_SIZE) {
            throw new HttpError('The file is too large', 413);
        }
        if ($request->uploadPath === null) {
            throw new HttpError('Send the CSV as a multipart form field named "file"', 400);
        }

        CsvReader::open($request->uploadPath); // reject a broken header now, not at preview time

        return Response::json(['id' => $this->uploads->save($request->uploadPath)], 201);
    }

    
    private function preview(Request $request, string $id): Response
    {
        $this->allow($request, 'GET');
        $path = $this->uploads->existingPath($id);
        $outcomes = (new Importer(($this->connect)()))->preview($path);

        return Response::stream(
            static fn ($out) => (new OutcomeJson())->write($out, $outcomes),
            ['Content-Type' => 'application/json'],
        );
    }

    private function apply(Request $request, string $id): Response
    {
        $this->allow($request, 'POST');
        $path = $this->uploads->existingPath($id);
        $outcomes = (new Importer(($this->connect)()))->apply($path);

        return Response::stream(
            static fn ($out) => (new OutcomeJson())->write($out, $outcomes),
            ['Content-Type' => 'application/json'],
        );
    }

    
    private function rejects(Request $request, string $id): Response
    {
        $this->allow($request, 'GET');
        $path = $this->uploads->existingPath($id);
        $outcomes = (new Importer(($this->connect)()))->preview($path);

        return Response::stream(
            static fn ($out) => (new RejectsCsvWriter())->write($out, $path, $outcomes),
            ['Content-Type' => 'text/csv; charset=utf-8', 'Content-Disposition' => 'attachment; filename="rejects.csv"'],
        );
    }

    private function allow(Request $request, string $method): void
    {
        if ($request->method !== $method) {
            throw new HttpError(sprintf('Use %s for this address', $method), 405);
        }
    }
}