# Enrolment Sync

Imports enrolment CSV exports from a student information system into PostgreSQL.
Every import can be previewed first: each row gets an action (`create`, `update`,
`unchanged`, `skip`, `conflict`) and a reason. Applying runs in one locked transaction,
is safe to repeat, and is safe to run twice at the same time.

The same import core is used by a CLI, an HTTP API, a React UI and an MCP server.

## Requirements

- Docker with Docker Compose. Nothing else needs to be installed locally.

## Start everything

```sh
docker compose up
```

| Service | Address | What it does |
|---|---|---|
| `web` | http://localhost:5173 | React UI (Vite dev server, forwards `/api` to the API) |
| `api` | http://localhost:8080 | PHP API; on start it runs `composer install` and `create-schema` |
| `db`  | localhost:5432 | PostgreSQL 16 |

Open http://localhost:5173, choose a CSV (try `sample/enrolments_sample.csv`),
check the preview, then apply.

## CLI

```sh
docker compose run --rm api php bin/sync create-schema
docker compose run --rm api php bin/sync import --file sample/enrolments_sample.csv --dry-run --format=json
docker compose run --rm api php bin/sync import --file sample/enrolments_sample.csv --dry-run
docker compose run --rm api php bin/sync import --file sample/enrolments_sample.csv
```

- `--dry-run` reports what would happen and changes nothing (read-only transaction).
- `--format=json` prints exactly `{"rows":[{"line":1,"action":"create","reason":"ok"}]}`.
  `--format=text` (default) prints one line per row with details, then a summary.
- `line` is the 1-based data row; the header is not counted.
- Exit codes: `0` success, `1` failure (file or database), `2` invalid arguments.

## HTTP API

| Method | Path | Result |
|---|---|---|
| GET  | `/api/health` | `{"status":"ok"}` |
| POST | `/api/uploads` (multipart field `file`) | `201 {"id":"…"}`; the header is checked straight away |
| GET  | `/api/uploads/{id}/preview` | rows with messages + summary; changes nothing |
| POST | `/api/uploads/{id}/apply` | same shape; saves the changes |
| GET  | `/api/uploads/{id}/rejects.csv` | skipped and conflicting rows with their original values |

Errors are JSON `{"error":"…"}` with 400, 404, 405, 413, 422 or 503.

```sh
curl -F "file=@sample/enrolments_sample.csv" http://localhost:8080/api/uploads
curl http://localhost:8080/api/uploads/<id>/preview
```

## MCP server (optional extra)

Stdio server with two tools: `preview_import` and `apply_import`.
`apply_import` only works with the token `preview_import` issued for the same,
unchanged file content; each token works once and expires after 15 minutes.

```sh
docker compose run --rm -T api php bin/mcp
```

File paths are as the server sees them (inside the container, relative to `/app`),
e.g. `sample/enrolments_sample.csv`. To try it interactively:

```sh
npx @modelcontextprotocol/inspector docker compose run --rm -T api php bin/mcp
```

## Tests

```sh
docker compose run --rm api vendor/bin/phpunit                        # all PHP tests
docker compose run --rm api vendor/bin/phpunit --testsuite unit       # no database needed
docker compose run --rm api vendor/bin/phpunit --testsuite integration
docker compose run --rm web npm test                                  # frontend helpers
docker compose run --rm web npm run build                             # type check + build
```

Integration tests use a separate `<DB_NAME>_test` database, created automatically,
so they never touch development data. They include running two real `bin/sync`
processes at the same time.

## Configuration

All settings come from environment variables (defaults in `docker-compose.yml`):

| Variable | Default | Used by |
|---|---|---|
| `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASSWORD` | `db`, `5432`, `sync`, `sync`, `sync` | everything |
| `UPLOAD_DIR` | `/tmp/enrolment-sync-uploads` | API uploads |
| `PHP_CLI_SERVER_WORKERS` | `4` | API: parallel requests |
| `API_URL` | `http://api:8080` | Vite proxy target |

PHP runs with `memory_limit = 128M` (`docker/php/php.ini`), so every test and run
proves the memory requirement. Measured: 200,000 rows preview in about 15 s and apply
in about 45 s on a laptop, within that limit.

## Project layout

```
bin/sync, bin/mcp     CLI and MCP entry points
public/index.php      HTTP entry point
src/Csv               streaming CSV reader
src/Validation        row validation and normalisation (Auckland time -> UTC)
src/Import            in-file classification, comparison with stored data, Importer
src/Database          connection, schema, SQL
src/Http, src/Mcp     thin layers over Importer
web/                  React + TypeScript UI
tests/Unit, tests/Integration
```

See DECISIONS.md for how each unclear part of the brief was resolved, and
AI_USAGE.md for how AI tools were used.

## Quick check (reviewer dry run)

With `docker compose up` running, run the dry run against an empty database:

```sh
docker compose exec db psql -U sync -c "TRUNCATE people, enrolments RESTART IDENTITY CASCADE"
docker compose run --rm api php bin/sync import --file sample/enrolments_sample.csv --dry-run --format=json
```

It prints one JSON document in exactly the brief's shape:

```json
{"rows":[{"line":1,"action":"create","reason":"ok"},{"line":2,"action":"create","reason":"ok"}, ...]}
```

For the sample file: 32 rows are `create`; line 5 is `skip`/`invalid_email`, line 10 is
`skip`/`missing_field`, and lines 15 and 16 are `conflict`/`role_conflict_in_file`
(the same person in ENG120 as both assistant and teacher, with the email in different case).
Nothing is written to the database.

## Resetting the data

After the first apply, importing the same file again shows every row as `unchanged`
(that is the expected, idempotent behaviour). To start again with an empty database:

```sh
docker compose exec db psql -U sync -c "TRUNCATE people, enrolments RESTART IDENTITY CASCADE"
```

This deletes all people and enrolments but keeps the tables. To remove the database
completely (it is recreated on the next start):

```sh
docker compose down -v
docker compose up
```

Integration tests use a separate `<DB_NAME>_test` database, so they never affect this data.