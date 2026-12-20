# Delivery phases and acceptance evidence

| Phase | Deliverable | Exit check |
|---|---|---|
| 1. Define | [Data model](DATABASE.md) and [request flow](ARCHITECTURE.md) | Trace one application, two files and the receipt through storage and retrieval. |
| 2. Implement | [Standalone application](../assignment/) | Install from a clean package. Submit the synthetic example without development tools. |
| 3. Verify | [QA suite](TESTING.md) | Check both files, video seek, invalid fields, file rejection and database downtime. |
| 4. Recover | [Operations](OPERATIONS.md) | Exercise competing reservations, expired work, pause/resume and rollback. |
| 5. Release | [CI evidence](CI-CD.md) and [change record](../CHANGELOG.md) | Match the tested revision to the release. Check public links and inspect the archive. |
| 6. Operate (proposed) | [Monitoring](../development-framework/security/MONITORING.md) | Assign alert ownership, test notification delivery and rehearse restore before accepting live data. |

Reopen the relevant phase when a check fails. Preserve the failing input as a synthetic regression case and record the retest outcome.
