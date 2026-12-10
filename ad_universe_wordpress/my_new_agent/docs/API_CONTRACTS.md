# TITAN V1 API Contracts

Base path: `/api/v1`. All endpoints except health and OIDC callback require
authenticated identity. Use OIDC Authorization Code + PKCE for the dashboard.
Service-to-service calls use short-lived workload identities.

## Common headers

- `Authorization: Bearer <access_token>`
- `X-Request-ID: <uuid>` (generated if absent)
- `Idempotency-Key: <uuid>` for mutation endpoints that may be retried

## Projects

### POST `/projects`
Request:
```json
{
  "code": "CLIENT-001",
  "name": "Client Website",
  "description": "Premium e-commerce build",
  "project_type": "client_service",
  "client_id": null,
  "priority": "high"
}
```
Response `201`:
```json
{
  "id": "uuid",
  "code": "CLIENT-001",
  "name": "Client Website",
  "status": "draft",
  "created_at": "2026-12-02T10:00:00Z"
}
```

### GET `/projects?status=in_progress&limit=50&cursor=...`
Returns only projects visible to the authenticated user.

### GET `/projects/{project_id}`
Returns project details and authorized summary.

## Tasks

### POST `/projects/{project_id}/tasks`
Request:
```json
{
  "title": "Create technical architecture",
  "description": "Prepare V1 architecture and ADRs",
  "task_type": "architecture",
  "assigned_agent_code": "chief_architect",
  "priority": "high",
  "acceptance_criteria": [
    "Architecture diagram included",
    "Service boundaries documented",
    "Security boundaries documented"
  ],
  "input_payload": {}
}
```

### POST `/tasks/{task_id}/dispatch`
Queues a task only if prerequisites and policy checks pass.
Response `202`: `{ "task_id": "uuid", "status": "queued", "workflow_id": "..." }`

### GET `/tasks/{task_id}`
Returns status, assignee, dependencies and output references.

### POST `/tasks/{task_id}/cancel`
Requires `task.cancel` permission and records an audit event.

## Approvals

### GET `/approvals?status=pending`
Lists approval requests visible to the owner/authorized approver.

### POST `/approvals/{approval_id}/decision`
Request:
```json
{
  "decision": "approve",
  "comment": "Approved for staging release",
  "expected_action_digest": "64-character-lowercase-hex-sha256-digest"
}
```
The API must verify that the digest matches the exact action payload and that
the request has not expired or already been consumed. A changed action requires
a new approval. Approval does not itself execute the action; it authorizes the
policy-enforcing execution service to execute that exact action once.

## Agent registry

- `GET /agents`
- `GET /agents/{agent_id}`
- `POST /agents/{agent_id}/enable` (admin permission)
- `POST /agents/{agent_id}/disable` (admin permission)

Agent configuration changes are versioned and audited.

## Project memory

- `POST /projects/{project_id}/memory`
- `GET /projects/{project_id}/memory?type=decision`
- `GET /projects/{project_id}/memory/{memory_id}`

Memory entries have provenance, author, version and project scope. Never store
credentials, private keys, passwords or raw access tokens in project memory.

## Deployments

- `POST /projects/{project_id}/deployments` creates a deployment proposal.
- `GET /projects/{project_id}/deployments`
- `POST /deployments/{deployment_id}/execute` is callable only by the deployment
  service after policy evaluation and a valid owner approval for production.

## Error format

```json
{
  "error": {
    "code": "APPROVAL_REQUIRED",
    "message": "This action requires owner approval.",
    "request_id": "uuid"
  }
}
```

Use standard HTTP status codes: 400 validation, 401 unauthenticated, 403
unauthorized, 404 unavailable/not visible, 409 state conflict, 422 semantic
validation, 429 rate limit, 500 unexpected server error.
