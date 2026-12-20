# Changelog

## 1.2.2
- Changed the default local port to 8087. Existing WEB_PORT overrides still take precedence.

## 1.2.1
- Documented development rules, phases, review gates, CI, proposed deployment and security monitoring.
- Clarified the upload, private retrieval and error paths. Application code and database schema remain unchanged from 1.2.0.

## [1.2.0](https://github.com/noelliu1209-blip/php-admission-portal/releases/tag/v1.2.0)
- Added live limits, audited changes, worker pause/resume and rollback through ops.sh.
- Verified effective settings and unchanged container identities during runtime changes.

## [1.1.0](https://github.com/noelliu1209-blip/php-admission-portal/releases/tag/v1.1.0)
- Added admission reservations, replay-safe receipts, operating modes and optional background verification.
- Added concurrency and recovery tests. Scanner outage was simulated. Live malware detection was not verified.

## [1.0.0](https://github.com/noelliu1209-blip/php-admission-portal/releases/tag/v1.0.0)
- Published the standalone form, MySQL schema, private file previews, synthetic samples and separate quality framework.
