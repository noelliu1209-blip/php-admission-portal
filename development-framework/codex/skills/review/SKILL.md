---
name: admission-review
description: Review local PHP admission changes before release.
---
Compare the changed contract to its tests. Check invalid, denied and successful outcomes with synthetic data. Run quality.sh and trial.sh from the framework scripts directory with an explicit disposable application path and project name. Review packaging and preserve local credentials. Record skipped checks.
