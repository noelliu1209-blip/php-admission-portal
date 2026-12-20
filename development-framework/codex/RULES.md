# Engineering rules

Use these review criteria with [AGENTS.md](AGENTS.md). This file documents team practice. Only the checks listed in [CI](../../docs/CI-CD.md) run automatically.

| Area | Review criterion | Evidence |
|---|---|---|
| Inputs | Validate scalar fields, bounds, allowed values, both files and actual byte counts on the server. | Rejected fields and uploads leave counts unchanged. |
| Data | Bind SQL values, use transactions for metadata and compensate for moved files on exceptions. | Test with a disposable DB, including a controlled outage. |
| Privacy | Require session ownership on every retrieval. Keep originals outside the web root and ignore user-supplied storage paths. | Compare returned bytes and repeat in another session. |
| Browser | Render untrusted text through safe text APIs. Send a CSRF token and reserve capacity before file transfer. | Exercise successful and rejected requests with synthetic records. |
| Recovery | Preserve scan requirements through retries. Keep unfinished files inaccessible. | Simulate a lost lease and unavailable scanner. |
| Release | Keep secrets, uploaded content, personal identifiers and private reports out of source and archives. | Review the diff and ZIP manifest. Verify installation from a fresh directory. |

Record skipped checks and limitations. Update tests, the affected runbook and [changelog](../../CHANGELOG.md) together when behavior changes.
