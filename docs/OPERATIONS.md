# Admission and incident runbook

Run commands in assignment/ using the same Compose project and port as setup. Use synthetic data. The basic profile is for local assessment. Its default is direct preview with no background scan.

## Live controls

```sh
docker compose exec -T web php /var/www/src/ops.php status
docker compose exec -T web php /var/www/src/ops.php peak
docker compose exec -T web php /var/www/src/ops.php emergency
docker compose exec -T web php /var/www/src/ops.php maintenance
docker compose exec -T web php /var/www/src/ops.php normal
```

Each command sets one mode, effective on the next capacity check. Status reports mode, last change, active reservations, job counts, oldest creation time by state, processing policy and recorded bytes. No public administrative route exists. A mode survives container restarts. Record operator, reason and time in your incident log.

| Mode | New unexpired reservations | Retry advice | Existing work |
|---|---:|---:|---|
| normal | ACTIVE_UPLOADS (default 10) | 10 s | continues |
| peak | at most 6 | 30 s | continues |
| emergency | at most 2 | 120 s | continues |
| maintenance | 0 | 300 s | blocks new saves, keeps receipt access and worker drain |

Lower caps do not cancel issued leases except that maintenance blocks saves. Load thresholds are starting values, not measured throughput. No automatic switch or FIFO waiting position is promised.

## Configuration and activation

Start with bash setup.sh. Append selected lines from .env.example to .env without replacing DB_PASS. Run bash setup.sh again to apply Compose settings and the additive database/resilience.sql migration. Back up both data volumes before upgrading a populated installation. Use a new project for experiments. Do not reuse v1.0 code with held files since it cannot enforce the new preview gate.

| Setting | Default and units | Action |
|---|---|---|
| ACTIVE_UPLOADS / RESERVATION_SECONDS | 10 / 180 seconds | Keep slots below DB capacity. Allow enough time for the slowest intended transfer. |
| MAX_PDF_MB / MAX_VIDEO_MB | 5 / 30 MiB | May be lowered to positive integers. PHP request ceiling is 40 MiB. |
| STORAGE_LIMIT_MB | 1024 MiB | Cap recorded content. Also keep at least 50 MiB free on the upload volume. |
| QUEUE_LIMIT / JOB_ATTEMPTS | 100 / 3 | Bound pending plus running jobs. Retries start at 10 seconds and double. |
| SCAN_TIMEOUT | 60 seconds | Socket I/O timeout. The scanner also needs compatible stream and archive limits. |
| WEB_CPU / WEB_MEMORY | 1 / 768m | Web container ceiling |
| DB_CPU / DB_MEMORY | 1 / 1536m | Database ceiling |
| WORKER_CPU / WORKER_MEMORY | 0.5 / 256m | Per replica |
| SCAN_CPU / SCAN_MEMORY | 1 / 4g | Allow extra host headroom for signature reloads. |

### Optional worker

Set PROCESSING=verify in .env for byte count, MIME recheck and a combined SHA-256 fingerprint. This is not antivirus. Start with `COMPOSE_PROFILES=processing bash setup.sh`. The database stores a job at commit. A receipt returns immediately with HTTP 202. Refresh after processing. Workers claim jobs in short MySQL transactions with SKIP LOCKED. Expired leases can be reclaimed. A lease token fences stale completions. Missing files or failures retry and eventually stay blocked. A job holds both attachments.

For optional ClamAV, set PROCESSING=scan and use `COMPOSE_PROFILES=processing,antivirus bash setup.sh`. Before accepting traffic, keep maintenance active and confirm fresh signatures and scanner readiness. Budget disk, network and RAM for the image and signature updates. No scanner port is published. Only an explicit clean INSTREAM response for both files releases a scan-required job. Outage, refusal and detection all hold the files. Never downgrade required scanning to work through a backlog. Switching defaults does not rescan existing records or remove existing job requirements. Live antivirus detection and signature updates require separate validation before relying on this profile.

## Incident response

1. Inspect status, `docker stats --no-stream`, `docker compose ps` and host free space. If the host is running out of disk, enter maintenance, inspect database, Docker cache and temporary files separately, and expand storage. Never delete live application volumes as a capacity fix.
2. For high CPU or growing wait times, enter peak, then emergency if backlog keeps increasing. Pause nonessential processing with `docker compose stop worker` only when needed. Held previews stay locked. To drain with spare resources use `docker compose up -d --scale worker=2 worker`. Extra workers can overload a shared scanner. Video conversion is not included.
3. If the scanner or database stops, restore that dependency and verify health. Workers retry pending work. Failed jobs require operator review. In the synthetic trial, resolve the cause and make a new submission. Do not mark failed rows ready manually.
4. For maintenance, stop new writes first. Preview needs a healthy database. During a DB outage the mode command itself may be unavailable. Stop web ingress if necessary. After recovery, check capacity across two observation windows, run a synthetic submission and return to normal.

## Boundaries

The browser reserves before transmitting the multipart body. A row lock serializes reservation changes and final storage commits. An unreserved POST cannot save files, but PHP receives its body before application code runs. This does not cap inbound bandwidth, concurrent network sockets or temporary upload space. Public deployments still need gateway body, connection and rate controls. An abandoned reservation expires. A retry of the same form key in the same session returns its first receipt. A fresh form is a new operation.
