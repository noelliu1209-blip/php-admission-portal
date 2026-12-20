# Continuous integration and delivery

## Running today
The [verification workflow](../.github/workflows/verify.yml) runs on pull requests, pushes to main and manual dispatch. Each job uses a disposable Ubuntu runner with read-only repository access.

- **quality** builds the tool image and runs PHP syntax checks, PHPStan, Psalm taint analysis, PHPUnit and ESLint on a read-only checkout with container networking disabled during the checks.
- **package-and-trial** builds the application ZIP from an explicit file list. It extracts that ZIP into a new directory, starts Docker Compose and exercises the five browser/API cases, including database downtime. A second project tests concurrency, job recovery and live controls.

Check both jobs on the exact commit in [Actions](https://github.com/noelliu1209-blip/php-admission-portal/actions/workflows/verify.yml). CI tests the application archive. The separate two-page assessment is prepared and checked outside the public workflow.

## Release procedure
1. Inspect changes, test results and limitations. Update [CHANGELOG.md](../CHANGELOG.md).
2. Merge the reviewed pull request and verify the main run. Resolve a failed check before tagging.
3. Tag the verified commit and publish release notes. Confirm the tag resolves to the tested revision. GitHub supplies source archives. No server is deployed by this workflow.

## Proposed controlled deployment
Promote the same tested image digest to an isolated staging service after approval. Inject secrets through the deployment environment, verify a backup and review schema compatibility. Run a synthetic upload and retrieval check before promotion. Stop promotion on failed checks. Roll back only to a version that preserves data and preview restrictions. Rehearse coordinated database and file restoration. Follow the [monitoring plan](../development-framework/security/MONITORING.md).
