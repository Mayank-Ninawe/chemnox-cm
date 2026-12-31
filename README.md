# Chemnox

Online store, admin panel, dealer portal and field-force app for Chemnox. The backend is a customised [Bagisto](https://bagisto.com) 2.4 (Laravel 12) application; the mobile app is built with Expo.

| Folder | What it is |
|---|---|
| [apps/backend](apps/backend/README.md) | Laravel: storefront, admin, dealer portal, mobile API, queue jobs and scheduled jobs |
| [apps/mobile](apps/mobile/README.md) | Field-force app for Android and iOS (Expo / React Native) |
| [infra](infra/README.md) | Docker image and Nginx configuration |
| [scripts](scripts/README.md) | Helper scripts |
| [docs](docs/README.md) | Audit, mobile deployment and upstream Bagisto documents |

## Run with Docker

Needs Docker with Compose 2.24.4 or later, about 4 GB of free memory and 5 GB of disk space.

1. Create `.env` with random secrets. Use your own email; it becomes the first admin login.

   Windows:

   ```powershell
   powershell -ExecutionPolicy Bypass -File scripts/init-env.ps1 you@example.com
   ```

   Linux or macOS:

   ```bash
   sh scripts/init-env.sh you@example.com
   ```

2. Build and start:

   ```bash
   docker compose build
   docker compose up -d
   ```

3. Open <http://localhost:8080> for the store and <http://localhost:8080/admin> for the admin panel. The admin password is `ADMIN_PASSWORD` in `.env`.

The first start creates the tables and basic data, which takes a few minutes. Follow it with `docker compose logs -f setup`.

### Everyday commands

```bash
docker compose ps                                  # status
docker compose logs -f app worker scheduler        # logs
docker compose exec app php artisan <command>      # run an artisan command
docker compose down                                # stop, keep data
docker compose build && docker compose up -d       # deploy new code; migrations run automatically
docker compose exec mysql sh -c 'mysqldump --no-tablespaces -u"$MYSQL_USER" -p"$MYSQL_PASSWORD" "$MYSQL_DATABASE"' > backup.sql
```

`docker compose down -v` also deletes the database and uploaded files.

### Development

Runs the live source with dev dependencies, a mail inbox on <http://localhost:8025> and MySQL on `127.0.0.1:3308`:

```bash
docker compose -f docker-compose.yml -f docker-compose.dev.yml up --build
```

On Windows, clone the repository inside the WSL file system (for example `~/chemnox-cm`). From a Windows drive the dev stack works, but pages took 15 to 58 seconds in testing.

This is a separate stack (`chemnox-dev`) with its own data. Stop the main stack first or change `HTTP_PORT`, because both use port 8080. For CSS and JavaScript changes, run `npm ci && npm run dev` in `apps/backend/packages/Webkul/Admin` or `Shop`.

## Mobile app

The app is not built in Docker. See [apps/mobile](apps/mobile/README.md) to run it and [docs/mobile-deployment.md](docs/mobile-deployment.md) to build an APK.
