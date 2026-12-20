# Development framework
Use this directory next to an independent assignment directory. Scripts accept an alternative application directory as the first argument. Browser cases and range tests are specific to the admission contract. Replace those when reusing the tooling.

From the project root, run quality checks against a read-only mount.

```bash
docker build -t portal-quality development-framework/docker
docker run --rm --network none -v "$PWD:/project:ro" portal-quality
```

Alternatively put PHP 8.3, PHPStan 2, Psalm 6, PHPUnit 12, Node 22 and ESLint 9 on PATH, then run `bash development-framework/scripts/quality.sh`. The script checks first-party code. Vendored jQuery retains its license.

For the browser test, install Python Playwright and Chromium with MP4 support. Use TRIAL_BROWSER to override /usr/bin/chromium. Choose a fresh disposable copy with no existing .env. To include the database outage case, run the following from the project root.

```bash
export WEB_PORT=3190 COMPOSE_PROJECT_NAME=portalqa
TEST_OUTAGE=yes bash development-framework/scripts/trial.sh
```

This temporarily stops the selected database and leaves synthetic records. Remove only that trial with `docker compose -f assignment/compose.yaml down -v` using the same environment. Optional fixture regeneration needs FFmpeg and ReportLab and runs from assignment/. Run python development-framework/scripts/package.py from the project root to export the standalone application. It uses an explicit file list. No assessment report is published by the workflow.

See [development flow](codex/DEVELOPMENT-FLOW.md), [coding rules](codex/RULES.md) and the [proposed monitoring plan](security/MONITORING.md).
