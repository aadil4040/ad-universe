# TITAN V1 Security Policy

## Identity and access
- Use OIDC Authorization Code + PKCE for human dashboard login.
- Require MFA for owner and privileged accounts.
- Use short-lived workload identity for service-to-service access.
- Enforce RBAC plus project-level authorization on every request.
- Default deny; grant only the minimum required capability.
- Separate human identities, agent identities and service identities.

## Approval integrity
- Approval is bound to a canonical action payload digest, project, environment,
  target resource, actor and expiry.
- Approval is one-time and cannot be reused for a changed payload.
- Production deployment, destructive migrations, DNS changes, purchases,
  billing changes, privilege escalation and sensitive exports require approval.
- The approval service and execution service independently revalidate policy.
- Agents cannot call production deployment APIs directly.

## Secrets
- Local `.env` is ignored by Git and must never contain production secrets.
- Production secrets live in a managed secret manager or Vault.
- Never include secrets in prompts, model context, logs, traces, artifacts or memory.
- Rotate credentials after suspected exposure.
- Use separate credentials per environment and client integration.

## Workspace isolation
- One ephemeral workspace per task/run.
- Run as non-root, with CPU, memory, process and time limits.
- No Docker socket mount.
- Read-only root filesystem where practical.
- Drop Linux capabilities and enable seccomp/AppArmor.
- Network egress denied by default; allowlist required endpoints.
- Never mount production data or credentials into agent workspaces.

## Data protection
- Enforce project/client scope server-side.
- Encrypt traffic with TLS and encrypt backups/object storage.
- Define retention and deletion policies.
- Redact sensitive fields from logs.
- Treat user uploads, repository files, web pages and tool results as untrusted data.
- Do not use one client's memory or code in another client's project.

## Database
- Use separate database identities for migrations, application reads/writes and
  reporting.
- No agent has direct production SQL access.
- Migrations are reviewed, backed up and rehearsed in staging.
- Destructive migrations require explicit approval and rollback plan.
- Test backup restoration, not just backup creation.

## Incident response
- Maintain immutable audit events and request correlation IDs.
- Alert on privilege changes, secret access anomalies, failed approvals,
  unexpected outbound traffic and repeated tool denials.
- Have a documented credential revocation and rollback procedure.
