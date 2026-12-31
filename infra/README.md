# Infrastructure

- `docker/backend/Dockerfile`: multi-stage build. Target `app` is PHP-FPM (also used by worker, scheduler and setup), `web` is Nginx with the public files, `dev` is for live source.
- `docker/backend/setup.sh`: one-shot job that runs migrations and fills an empty database.
- `docker/backend/entrypoint.sh`: checks `APP_KEY` and caches the configuration.
- `docker/nginx/default.conf`: web server.

Services, networks and volumes are in the root `docker-compose.yml`. There are no Kubernetes files because nothing in this repository is deployed that way.
