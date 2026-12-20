# MySQL schema
```mermaid
erDiagram
    applications ||--|{ application_files : owns
    applications {
        char reference PK
        varchar full_name
        varchar email
        varchar phone
        enum programme
        varchar statement_text
        timestamp created_at
    }
    application_files {
        char reference PK,FK
        enum kind PK
        char storage_key UK
        enum mime
        int bytes
    }
```
The [DDL](../assignment/database/schema.sql) uses InnoDB and utf8mb4. A composite key allows at most one row per file kind. PHP requires both kinds before committing. A cascading delete covers metadata only. File contents live in the files volume. The samples are inputs, so no seed records are required.

## Runtime configuration
database/resilience.sql is additive. operations provides the single admission lock and mode. Each CLI change locks that row, validates server-side ceilings and appends a control_history snapshot together with its label, command, mode and pause state. The latest committed snapshot supplies limit overrides. processing_control is read under a shared lock while a worker claims work. No processing lock spans file I/O. No configuration writes are exposed over HTTP.
