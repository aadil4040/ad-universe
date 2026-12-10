# V1 Implementation Backlog

## Sprint 0 — Foundation
- [ ] Create private GitHub organization and `titan-v1` repository
- [ ] Establish branch protection and CODEOWNERS
- [ ] Start local Compose stack
- [ ] Apply core SQL migration
- [ ] Add linting, formatting and CI checks

## Sprint 1 — Identity and control plane
- [ ] OIDC login + MFA
- [ ] Users, roles and project-scoped permissions
- [ ] Project CRUD
- [ ] Audit event middleware
- [ ] API request IDs and structured logs

## Sprint 2 — Tasks and approvals
- [ ] Task CRUD and dependency validation
- [ ] Agent registry loader
- [ ] Approval state machine
- [ ] Action digest canonicalization
- [ ] Replay/expiry/role tests

## Sprint 3 — Workflow runtime
- [ ] Temporal workflow and worker
- [ ] Agent SDK adapter
- [ ] Task envelope validation
- [ ] Tool allowlist and guardrails
- [ ] Retry, timeout and cancellation behavior

## Sprint 4 — Workspace execution
- [ ] Ephemeral isolated workspaces
- [ ] Git branch and PR integration
- [ ] Test runner allowlist
- [ ] Artifact storage and checksums
- [ ] Workspace cleanup and quota enforcement

## Sprint 5 — Dashboard
- [ ] Project overview
- [ ] Agent registry and health
- [ ] Task board
- [ ] Approval centre
- [ ] Run trace and artifact viewer
- [ ] English UI and Hinglish command input

## Sprint 6 — Quality and staging
- [ ] Unit/integration/E2E suite
- [ ] Security threat model review
- [ ] Tenant/project isolation tests
- [ ] Backup and restore drill
- [ ] Staging deployment and runbooks

## Definition of Done
A feature is complete only when implementation, tests, authorization, audit
events, documentation and acceptance evidence are present.
