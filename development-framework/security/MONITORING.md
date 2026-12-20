# Security monitoring proposal

Only the [documented CI checks](../../docs/CI-CD.md) are active. The measures below require a hosting environment, assigned responders and alert configuration. These are starting thresholds to calibrate during a controlled trial.

| Frequency | Signal and proposed tooling | Owner and action |
|---|---|---|
| Continuous | Redacted error events in Sentry. Alert when 5xx exceeds 2% for five minutes with at least 100 requests. | On-call engineer checks dependency health and recent releases. |
| Continuous | Prometheus and Grafana for volume usage, pending age, retries and scanner readiness. Warn at 75% disk or five minutes of backlog. Escalate at 90% or 15 minutes. | Operations applies the [runbook](../../docs/OPERATIONS.md). Keep required scans enforced. |
| Daily | Review failed checks, scanner outages and unusual 403 or 429 trends. | Service owner checks whether traffic is legitimate and records an incident if needed. |
| Weekly | Review dependency advisories, including vendored jQuery. Add Dependabot for supported manifests and Actions, and Trivy for built images. | Maintainer tracks affected versions and patches through a tested pull request. |
| Monthly | Review outstanding patches and restore a matched database and upload backup in isolation. | Operators compare record counts and sample file contents. Record recovery time. |
| Quarterly | Review privileged access, retention, notification routing and incident exercises. | Security owner removes stale access and confirms closure evidence. |

Never export submitted text, attachments, tokens, cookies, raw URLs or receipt references to monitoring services. Use aggregate metrics and sanitized incident IDs. Route urgent findings privately. Record owner, severity, deadline, mitigation and retest evidence. Confirm recovery over two observation windows before closing the incident.
