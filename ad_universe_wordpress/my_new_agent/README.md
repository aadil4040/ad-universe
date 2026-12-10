# TITAN V1 — AI Company Operating System

This is an implementation starter kit, not a production-ready deployment.
It establishes the V1 control-plane foundation: projects, tasks, agent registry,
approvals, audit trail, local infrastructure, and API contracts.

## V1 architecture decisions

- Control plane: FastAPI + MySQL 8.4
- Dashboard: Next.js (starter placeholder)
- Agent runtime: OpenAI Agents SDK (integrate in `services/agent-runtime`)
- Durable workflow orchestration: Temporal
- Cache/event acceleration: Redis
- Local object storage: MinIO (replace with managed S3-compatible storage in production)
- Local execution: Docker; production execution must use isolated ephemeral workers
- Source control: GitHub; agents work on branches and pull requests
- Language: English UI; Hinglish/Hindi command normalization is an input-layer feature

## Local prerequisites

- Docker Engine + Docker Compose v2
- Git
- Python 3.12+ (optional for local API development)
- Node.js 22+ (optional for dashboard development)

## Quick start

1. Copy `.env.example` to `.env`.
2. Replace every `CHANGE_ME` value. Generate secrets; do not use the examples in production.
3. Start the local dependencies:

   `docker compose up --build -d`

4. Check API health:

   `curl http://127.0.0.1:8000/health/live`

5. Open:
   - API docs: http://127.0.0.1:8000/docs
   - Temporal UI: http://127.0.0.1:8088
   - MinIO console: http://127.0.0.1:9001

The API starter currently exposes health endpoints only. Implement authentication,
project/task/approval routes from `docs/API_CONTRACTS.md` before connecting agents.

## Important deployment boundary

The Compose file is for local development only. It uses Temporal's development
server and local MinIO. Do not expose it to the public internet or use it as a
production deployment. Production needs private networking, managed secrets,
TLS, backups, hardened Temporal persistence, observability, and separate
development/staging/production accounts.

## First implementation sequence

1. Apply `database/migrations/001_core.sql`.
2. Implement authentication and RBAC.
3. Implement project and task CRUD.
4. Implement approval state machine and immutable audit events.
5. Add Temporal workflow and worker.
6. Add Agents SDK runtime and constrained tools.
7. Add isolated workspace execution service.
8. Add GitHub App integration.
9. Add dashboard.
10. Add tests, observability and staging deployment.

## Security baseline

- No production credentials in agent context or containers.
- No direct production shell or database access for agents.
- All external actions go through policy-enforcing services.
- All mutations require authenticated actor identity and tenant/project scope.
- Critical actions require a time-limited, action-bound approval.
- Treat repository files, web pages, issue descriptions and tool outputs as untrusted input.
