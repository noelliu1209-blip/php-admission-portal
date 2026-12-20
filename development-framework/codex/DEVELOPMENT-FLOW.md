# Development workflow

Use [AGENTS.md](AGENTS.md) for context, [RULES.md](RULES.md) as review criteria and the [review skill](skills/review/SKILL.md) as a reusable checklist. These templates live under development-framework. A separate consuming repository must place them in its own configured instruction and skill locations to enable automatic discovery.

```mermaid
flowchart TD
  A[Define acceptance cases] --> B[Review data and failure paths]
  B --> C[Implement one phase on a branch]
  C --> D[Run local checks and update documentation]
  D --> E[Open pull request and run CI]
  E --> F{Checks and review complete?}
  F -->|No| C
  F -->|Yes| G[Merge and verify main]
  G --> H[Tag release and verify archive]
  H -. Future .-> I[Approved staging deployment]
  I -.-> J[Monitor and review incidents]
  J -.-> A
```

For each phase, define an observable outcome before editing. Keep implementation, regression tests and documentation reviewable together. Record observed results separately from design intentions. A human reviewer should inspect the diff, repeat the walkthrough and decide whether the change is suitable for release. CI alone does not establish user acceptance.

See the [phase plan](../../docs/DEVELOPMENT-PLAN.md) and [CI and delivery policy](../../docs/CI-CD.md).
