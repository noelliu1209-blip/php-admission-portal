# Admission and incident runbook

Run commands in assignment/ using the same Compose project and port as setup. Use synthetic data. The basic profile is for local assessment. Its default is direct preview with no background scan.

## Change a running trial

Run these commands from the application directory. Use bash ops.sh if your ZIP utility drops executable bits. Set OPS_OPERATOR to a non-sensitive incident label, for example OPS_OPERATOR=shift-2. It is a self-reported label, not authentication. Only trusted Docker operators should have this access.

| Change | Command | Recreate? | Rebuild? |
|---|---|---|---|
| Live mode and limits | bash ops.sh mode peak or set commands below | No | No |
| Stop new job claims | bash ops.sh pause processing | No | No |
| Resume existing workers | bash ops.sh resume processing | No | No |
| Scale an existing worker image | docker compose --profile processing up -d --no-build --scale worker=2 worker | Added replicas only | No |
| Change .env ceilings, driver, CPU, memory or timeout | docker compose up -d --no-build with the same profiles | Changed services | No |
| Edit PHP, JS, bundled php.ini or Dockerfile | bash setup.sh with the same profiles | Changed services | Yes |
| Install this upgrade | Back up, then bash setup.sh to build images and apply additive SQL | Yes | Yes |

A restart alone does not load changed Compose environment variables. Include COMPOSE_PROFILES=processing or COMPOSE_PROFILES=processing,antivirus when relevant. Starting a missing image requires a build or pull. Do not change database credentials through these controls.

### Incident quick reference

Inspect status and history before changing anything. Save the previous values privately if you need an exact rollback. Each command commits separately.

```sh
bash ops.sh status
bash ops.sh history
bash ops.sh mode peak
bash ops.sh set active_uploads 3
bash ops.sh set queue_limit 50
bash ops.sh set retry_after 45
bash ops.sh set max_pdf_mb 3
bash ops.sh set max_video_mb 15
bash ops.sh set storage_limit_mb 512
```

These are examples, not a preset. Limits are positive integers. Use status to see ceilings, overrides, effective values, processing policy, pause flag, revision, stored bytes, job counts and active leases. Storage and file sizes are MiB. retry_after is 1 to 3600 seconds and overrides mode advice including maintenance. The smaller of the environment ceiling, mode cap and requested limit wins for upload slots. A new storage quota never removes files. Avoid lowering published file limits during an open intake without notice.

- If submissions spike, use mode peak, then mode emergency. Confirm 429 and Retry-After on excess reservations. The browser waits for a manual retry.
- If the queue grows, check oldest job time and dependency health. Lower queue_limit to bound new work. Check spare memory before scaling. A full queue returns 503. Basic mode has no queue.
- If workers exhaust CPU, use pause processing. Existing claims may finish. New work can still queue. Use mode maintenance as well to stop submissions. Resume does not start stopped containers or bypass checks.
- If file sizes change, reload the form. The preflight checks declared bytes and the final save checks actual bytes under the admission lock. Previously issued reservations can fail new size or storage checks. The browser has no live push connection.
- If the DB is down the CLI cannot change state. Restore it first. Freeze ingress at the service layer if needed.

### Roll back deliberately

```sh
bash ops.sh unset retry_after
bash ops.sh resume processing
bash ops.sh mode normal
bash ops.sh history
```

Use unset KEY to remove one override, or set KEY VALUE to restore a recorded value. Mode normal alone retains overrides and pause state. **bash ops.sh restore normal** clears ALL overrides, returns to normal and resumes claims. It does not change .env or reset data. Verify with status. History shows the last 20 revisions. Changes persist in MySQL across restarts. Restrict database access and plan retention for this log.

### Mode defaults

| Mode | New unexpired reservations | Retry advice | Existing work |
|---|---:|---:|---|
| normal | ACTIVE_UPLOADS (default 10) | 10 s | continues |
| peak | at most 6 | 30 s | continues |
| emergency | at most 2 | 120 s | continues |
| maintenance | 0 | 300 s | blocks new saves, keeps receipt access and worker drain |

Lower caps do not cancel issued leases except that maintenance blocks saves. Load thresholds are starting values, not measured throughput. No automatic switch or FIFO waiting position is promised.

## Configuration and activation

Start with bash setup.sh. Append selected lines from .env.example to .env without replacing DB_PASS. Use the matrix above for subsequent changes. setup.sh also applies the additive database/resilience.sql migration. Back up both data volumes before upgrading a populated installation. Use a new project for experiments. Do not reuse v1.0 code with held files since it cannot enforce the new preview gate.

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
