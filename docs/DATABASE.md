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
