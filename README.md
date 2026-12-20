# PHP Admission Portal

[![Verify application](https://github.com/noelliu1209-blip/php-admission-portal/actions/workflows/verify.yml/badge.svg)](https://github.com/noelliu1209-blip/php-admission-portal/actions/workflows/verify.yml)
![PHP 8.3](https://img.shields.io/badge/PHP-8.3-505790) ![MySQL 8.4](https://img.shields.io/badge/MySQL-8.4-185a78)

Applicants submit a form, one PDF and a short video. A private receipt lets them review both files in the same browser session. Use fictional data only.

| Start here | Contents |
|---|---|
| [Application](assignment/) | Standalone PHP, jQuery, SQL, Docker Compose and [sample files](assignment/samples/) |
| [Development framework](development-framework/) | Code checks, PHPUnit, browser tests and packaging |
| [Architecture](docs/ARCHITECTURE.md) · [Database](docs/DATABASE.md) | Request flow, data model and trade-offs |
| [Testing](docs/TESTING.md) · [Security](docs/SECURITY.md) · [AI use](docs/AI-DEVELOPMENT.md) | Evidence, assumptions and limitations |
| [Automation](.github/workflows/) | Checks for changes to the application and tooling |

## Try it locally

With Docker Compose v2, Bash and OpenSSL, run the following from this directory.

```bash
cd assignment
bash setup.sh
```

Open http://127.0.0.1:8087/ and follow the [sample walkthrough](assignment/README.md). No development tools are needed to run the form.

![Admission form](docs/screenshots/form.png)
![Receipt with the reference masked for publication](docs/screenshots/receipt.png)

## Capacity and recovery
See the [operator runbook](docs/OPERATIONS.md) for live modes, queue limits, worker profiles and failure handling.

## Engineering documentation
[Development phases](docs/DEVELOPMENT-PLAN.md) · [Workflow](development-framework/codex/DEVELOPMENT-FLOW.md) · [Rules](development-framework/codex/RULES.md) · [CI and delivery](docs/CI-CD.md) · [Monitoring roadmap](development-framework/security/MONITORING.md) · [Changelog](CHANGELOG.md)
