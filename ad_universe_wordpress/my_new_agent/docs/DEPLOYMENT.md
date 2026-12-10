# TITAN V1 Deployment Guide

## A. Local development

1. Install Docker Engine and Compose v2.
2. Copy `.env.example` to `.env`.
3. Generate unique local secrets.
4. Start: `docker compose up --build -d`
5. Check API: `curl http://127.0.0.1:8000/health/live`
6. Inspect logs: `docker compose logs -f api`
7. Stop: `docker compose down`
8. Remove local data only when intentionally resetting: `docker compose down -v`

The Compose file uses a Temporal development server. It is intentionally not
a production topology.

## B. Dedicated cloud production topology

Deploy into a private cloud network with separate accounts/projects for
development, staging and production.

Recommended components:
- Managed Kubernetes or a hardened VM/container platform.
- Managed MySQL with automated backups, point-in-time recovery and private endpoint.
- Managed Redis or private Redis cluster.
- Temporal Cloud or self-hosted Temporal with production persistence and HA.
- S3-compatible object storage with encryption and versioning.
- Managed secret store.
- Container registry with image signing and vulnerability scanning.
- Central logs, metrics, traces and alerting.
- WAF, TLS termination and private service networking.

Do not expose MySQL, Redis, Temporal frontend or object-storage admin interfaces
to the public internet.

## C. CI/CD stages

1. Pull request: lint, unit tests, type checks, dependency and secret scanning.
2. Build: produce immutable container image and SBOM.
3. Sign: sign image and attach provenance.
4. Staging: deploy automatically after required reviews.
5. Verification: migrations rehearsal, smoke tests, integration tests and
   security checks.
6. Production proposal: create an approval request bound to image digest,
   commit SHA, migration checksum, environment and rollback plan.
7. Owner approval: approve that exact proposal.
8. Deployment service: independently validate approval and policy, then deploy.
9. Post-deploy: health checks, synthetic tests and monitoring.
10. Rollback: automatically halt/rollback on defined health failure where safe;
    destructive database rollback requires a separately tested recovery plan.

## D. Operational readiness gates

Before production:
- OIDC/MFA and RBAC complete.
- Tenant/project isolation tests pass.
- Approval digest and replay tests pass.
- Backup restore drill passes.
- Secret scanning and image scanning pass.
- Rate limiting and audit logging enabled.
- Incident response contacts and runbooks exist.
- Recovery objectives (RPO/RTO) approved by owner.
- Data retention and privacy policy documented.

## E. Initial sizing

Do not size production by the number of configured agent roles. Size by concurrent
agent runs, workspace CPU/RAM, model throughput, artifact volume and workflow load.
Start with a small HA control plane and autoscaled ephemeral workers. Load-test
before committing to large fixed capacity.
