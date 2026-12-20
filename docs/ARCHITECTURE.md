# Request flow
```mermaid
flowchart LR
  Browser -->|multipart POST| Submit[PHP submission]
  Submit -->|bound inserts| DB[(MySQL)]
  Submit -->|random key| Files[(Private volume)]
  Browser -->|GET with session| Preview[PHP preview]
  Preview -->|lookup by reference and type| DB
  Files -->|stream| Preview
  Preview -->|200 or 206| Browser
```

Native PHP keeps the three entry points visible without a framework bootstrap. jQuery sends FormData and reports upload progress. The server issues a fresh opaque reference, then redirects through client-side navigation to a reloadable receipt. PHP releases the session lock before streaming to allow concurrent media requests. Keeping binaries separate reduces database payloads but requires coordinated backup and cleanup. A process crash can leave orphan files.
