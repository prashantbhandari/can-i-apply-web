# Can I Apply - Job Analyser

A Laravel 13 application (PHP 8.4, MySQL 8, Nginx) that runs locally with Docker.

## Requirements

- [Docker](https://docs.docker.com/get-docker/) with Docker Compose v2 (`docker compose`)

You do **not** need PHP, Composer, Node or MySQL installed on your machine.

## Quick start

```bash
# 1. Create your env file
cp .env.example .env

# 2. Set DOCKER_UID / DOCKER_GID in .env to your user (so files created in the
#    container are owned by you, not root). Both are usually 1000 on Linux.
id -u && id -g

# 3. Build and start everything
docker compose up -d --build
```

On first start the `app` container automatically:

1. runs `composer install`
2. generates `APP_KEY` (if empty)
3. waits for MySQL to be healthy
4. runs `php artisan migrate --force`
5. links `public/storage`

Follow progress with `docker compose logs -f app`. The app is ready once you see
`ready to handle connections`, then open **http://localhost:8080**.

## Services

| Service     | Purpose                           | Host port                 |
|-------------|-----------------------------------|---------------------------|
| `webserver` | Nginx                             | `8080` (`APP_PORT`)       |
| `app`       | PHP-FPM 8.4 + Composer            | -                         |
| `db`        | MySQL 8.0 (data in `dbdata` volume) | `3306` (`DB_FORWARD_PORT`) |
| `node`      | Vite dev server (optional, see below) | `5173`                |

If a port is already taken on your machine, set `APP_PORT` / `DB_FORWARD_PORT` in
`.env` (and update `APP_URL` to match) and run `docker compose up -d` again.

Connect to MySQL from the host with: host `127.0.0.1`, port `3306`,
database `caniapply`, user `root`, password `root` (values from `.env`).

## Everyday commands

```bash
docker compose up -d                       # start
docker compose down                        # stop (keeps database data)
docker compose exec app bash               # shell in the app container
docker compose exec app php artisan ...    # artisan
docker compose exec app composer ...       # composer
docker compose exec app php artisan test   # run the test suite
docker compose logs -f app webserver       # logs
```

Tests use an in-memory SQLite database (see `phpunit.xml`), so they never touch
your development MySQL data.

### Reset the database

```bash
docker compose exec app php artisan migrate:fresh   # keep containers, wipe tables
docker compose down -v                              # or wipe the MySQL volume entirely
```

## Frontend assets (Vite / Tailwind)

The welcome page works without any build. To work on CSS/JS:

```bash
# Dev server with hot reload (http://localhost:5173)
docker compose --profile frontend up -d node

# Or a one-off production build into public/build
docker compose run --rm --user "$(id -u):$(id -g)" -e HOME=/tmp node sh -c "npm install --ignore-scripts && npm run build"
```

## Troubleshooting

- **`port is already allocated`** - another process (e.g. a local MySQL or another
  Docker project) uses `8080`/`3306`. Change `APP_PORT` / `DB_FORWARD_PORT` in `.env`.
- **Permission denied on `storage/` or `vendor/`** - files were created as root
  or with the wrong UID. Set `DOCKER_UID`/`DOCKER_GID` in `.env` to `id -u`/`id -g`,
  then `docker compose up -d --build`. To repair existing files:
  `sudo chown -R "$(id -u):$(id -g)" vendor storage bootstrap/cache`.
- **Changed `DB_*` values in `.env` but MySQL still uses the old ones** - the
  credentials are applied only when the `dbdata` volume is first created. Run
  `docker compose down -v` to recreate it (this deletes the data).
- **Rebuild from scratch** - `docker compose down -v && docker compose up -d --build`.
