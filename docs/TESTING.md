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
