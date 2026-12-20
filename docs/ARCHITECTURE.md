# Submission and retrieval

```mermaid
flowchart LR
  Browser -->|CSRF and declared sizes| Reserve[reserve.php]
  Reserve -->|slot or retry advice| Browser
  Browser -->|multipart POST| Submit[submit.php]
  Submit -->|bound SQL| DB[(MySQL)]
  Submit -->|random keys| Files[(Private files volume)]
  DB -->|optional job| Worker[Verification worker]
  Worker -->|state| DB
  Browser -->|session, reference and type| Preview[preview.php]
  Preview -->|check state and metadata| DB
  Files -->|stream| Preview
  Preview -->|200 or 206| Browser
```

1. index.php issues a form key and session token. jQuery checks size before requesting a slot. PHP receives multipart bodies before application checks, so this gate cannot enforce network bandwidth.
2. submit.php validates text and both files, then checks capacity again under a database lock. Each upload moves from PHP temporary storage to /private/uploads/ under a random key. Only metadata and applicant text enter MySQL. A successful commit returns 201 or 202 for queued work. Replaying the same request key in the owning session can recover the receipt.
3. The browser opens the receipt. preview.php verifies ownership and type, releases the session lock and queries MySQL. Unfinished jobs block access. The PDF viewer and video player fetch server bytes through the same endpoint. Invalid single ranges return 416.
4. Invalid fields and unsupported attachments return 422. On a write exception, PHP attempts to unlink moved files and roll back the active transaction. A storage or database failure returns a generic 503. A crash can leave orphan files. Back up both stores together.
