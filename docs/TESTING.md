# Local verification
Run the [framework checks](../development-framework/README.md) against a dedicated trial. The browser suite uses the synthetic CSV, PDF and MP4 and checks row and file counts.

| Case | Local observation |
|---|---|
| Valid form | One application, two file records and two files added |
| Reload and preview | Exact bytes recovered, playback after seeking, separate session denied |
| Invalid fields | Blank name, invalid email and unknown programme returned 422 |
| Invalid attachment | Text labelled PDF and oversized PDF returned 422 without extra writes |
| Database stopped | Generic 503 and unchanged counts after restart |

The outage case requires TEST_OUTAGE=yes. Range unit tests cover open, suffix, clamped and invalid requests. GitHub workflow results apply only to the revision each run tested.

## Capacity and recovery suite
Use a fresh disposable project. Run from assignment/ with Python Playwright and Chromium. This test modifies timestamps and simulates an unavailable scanner. It must never run against a real dataset.
```bash
export COMPOSE_PROJECT_NAME=resqa WEB_PORT=3191 PROCESSING=verify QUEUE_LIMIT=3
bash setup.sh
docker compose --profile processing build worker
python ../development-framework/tests/Recovery/capacity.py
```
Four clients compete for two emergency slots. The suite checks expiry, maintenance, repeated submission, backlog rejection, a reclaimed lease and blocked previews after an unavailable scan. It does not measure maximum production throughput.

The recovery suite also changes live slot, queue, retry, storage and attachment settings, rejects an above-ceiling value, verifies the rendered limit and actual attachment rejection, and checks history and rollback. It starts a worker while paused, verifies no claim, resumes it and compares container IDs and StartedAt timestamps across changes. This demonstrates live control without restart. It does not benchmark throughput.
