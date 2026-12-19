# Hospital Management System: containerized deployment and CI/CD lab

![PHP](https://img.shields.io/badge/PHP-8.3-777BB4?logo=php&logoColor=white)
![Laravel](https://img.shields.io/badge/Laravel-8-FF2D20?logo=laravel&logoColor=white)
![Docker Compose](https://img.shields.io/badge/Docker_Compose-2496ED?logo=docker&logoColor=white)
![NGINX](https://img.shields.io/badge/NGINX-009639?logo=nginx&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-8.4-4479A1?logo=mysql&logoColor=white)
![GitLab CI](https://img.shields.io/badge/GitLab_CI%2FCD-FC6D26?logo=gitlab&logoColor=white)

A DevSecOps lab built around an existing Laravel application. I containerized it, wrote a GitLab CI/CD pipeline that deploys it through a self-hosted runner, fixed the problems that appeared when it moved to Linux, and closed an access-control hole in the admin panel.

**The application itself is not my work.** It is [tauseedzaman/hospitalMS](https://github.com/tauseedzaman/hospitalMS) (see the [original README](docs/upstream/README.md)). This fork keeps the upstream history; my changes are the commits on top of it.

## Screenshots

Captured from the Compose stack in this repository, using generated and synthetic data.

| Public site | Admin dashboard |
|---|---|
| ![Public home page](docs/images/home.jpg) | ![Admin dashboard with record counts](docs/images/dashboard.png) |
| **Patients** | **Rooms** |
| ![Patient list with synthetic records](docs/images/patients.png) | ![Room availability table](docs/images/rooms.png) |

## Architecture

```mermaid
flowchart LR
    dev[git push] --> gl[GitLab repository]
    gl --> runner[Self-hosted GitLab Runner<br/>Docker executor]
    runner -->|test, build, up| host[(Docker host)]
    subgraph host_net[Compose project on the host]
        nginx[nginx<br/>127.0.0.1:8080] -->|FastCGI :9000| app[app<br/>PHP-FPM + Laravel]
        app --> db[(MySQL)]
        app --- up[[uploads volume]]
        nginx ---|read-only| up
    end
    host --- host_net
```

One multi-stage [Dockerfile](Dockerfile) produces both runtime images: `app` (PHP-FPM with production Composer dependencies) and `web` (NGINX with only the `public/` directory). A separate `test` stage runs PHPUnit and is skipped by normal builds.

## Pipeline

Defined in [.gitlab-ci.yml](.gitlab-ci.yml).

| Job | What it does |
|---|---|
| `unit_tests` | Builds the `test` stage, which runs PHPUnit including the access-control tests |
| `secret_scan` | Runs gitleaks over the full Git history |
| `dependency_audit` | `composer audit`; reports without blocking (see [Dependencies](#dependencies)) |
| `check_docker` | Confirms the runner can reach Docker and Compose |
| `build_deploy` | Only on the protected `main` branch: validates variables, builds, recreates `app` and `nginx`, then smoke-tests a PHP page through NGINX |

`build_deploy` refuses to run if `APP_KEY` or `DB_PASSWORD` differ from the values in the running container, so a changed CI variable cannot silently break encrypted sessions or database access. It never recreates the database container, and `resource_group` stops two deployments from overlapping.

The pipeline runs on GitLab (in a private project). The first version ran on 17 December 2026 on my own runner: `test_php`, `check_docker` and `build_deploy` all passed after the two failures described below. The `unit_tests`, `secret_scan`, `dependency_audit` jobs and the smoke test were added afterwards. I ran their commands locally; they have not yet run on the runner.

## Problems solved

| Symptom | Cause | Fix |
|---|---|---|
| Deploy job: `no such service: web` | `web` is the Dockerfile stage; the Compose service is `nginx` | Use service names in `docker compose` commands |
| Image build: `"/nginx.conf": not found` | The file existed locally but was never committed | Committed it |
| Pages failing only on Linux | Class references did not match file-name case (PSR-4 autoloading is case-sensitive there) | Corrected file names and references |
| Uploaded images returned 404 | NGINX and PHP-FPM had separate filesystems | Shared `uploads` volume, mounted read-only in NGINX |
| Public pages returned 500 on an empty database | Views assumed seeded settings | Added defaults |

## Security

- **Broken access control, fixed.** The `checksuperadmin` middleware had its check commented out, so any signed-in user could open the admin panel. I confirmed it against the running app (the accountant account got `200` on `/admin/dashboard`), restored the check, registered it as Livewire persistent middleware, and added [tests](tests/Feature/AdminAccessTest.php). The same request now returns `403`.
- Public registration is disabled.
- The seeder no longer creates accounts with hard-coded passwords.
- NGINX executes only `index.php`, hides its version and sets basic security headers.
- `APP_KEY` and database passwords are masked, protected GitLab CI/CD variables. None are committed.
- The published port is bound to `127.0.0.1`.

The runner's jobs control the host's Docker daemon, which is effectively root on that machine. That is acceptable for a single-user lab, not for a shared or production host.

### Dependencies

Laravel 8 is end of life. Updating packages within the existing version constraints reduced `composer audit --no-dev` from advisories in 16 packages to 39 advisories in 3 (`laravel/framework`, `league/flysystem`, `nesbot/carbon`), including one critical. Clearing them needs a major framework upgrade, which is outside this lab. Do not expose this application to the internet.

## Run it locally

Requires Docker with Compose.

```bash
cp .env.example .env
```

Fill in `APP_KEY`, `DB_PASSWORD` and `DB_ROOT_PASSWORD` in `.env`. An application key can be generated with:

```bash
docker run --rm php:8.3-cli php -r 'echo "base64:".base64_encode(random_bytes(32)).PHP_EOL;'
```

Start the stack with demo dependencies and seed it:

```bash
docker compose -f compose.yaml -f compose.demo.yaml up -d --build
docker compose exec app php artisan migrate --seed
```

The seeder prints the generated passwords for `admin@example.com` and `accountant@example.com`. Open <http://localhost:8080>.

Without `compose.demo.yaml` the image is built without development dependencies, as in deployment. Seeding needs them.

Run the tests:

```bash
docker build --target test .
```

## Known limitations

- The Nurses and Appointments admin pages return `500`: upstream references a nurse model and table that were never added.
- The accountant role has no pages of its own.
- No TLS, backups, or automated database migrations in the pipeline.
- MySQL moved from 8.0 to 8.4. Back up an existing 8.0 volume before recreating the database container.

## Contributions

Application: [Tauseed Zaman](https://github.com/tauseedzaman) and upstream contributors.

Deployment, pipeline, Linux fixes and security work: Nawaf Almatrafi. The later hardening changes were made with AI assistance, as recorded in the commit trailers.
