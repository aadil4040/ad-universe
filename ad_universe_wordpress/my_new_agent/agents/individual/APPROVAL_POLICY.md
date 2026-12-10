# Agent Approval Policy

No agent may approve its own critical action.

Approval-required actions:
- Production deployment and DNS changes.
- Destructive or irreversible database migrations.
- Privilege escalation or security-policy changes.
- Purchases, paid resource creation and financial commitments.
- Billing/subscription changes.
- Bulk customer communications.
- Sensitive data export or external sharing.

Approval binds to canonical action digest, project, environment, target, release
artifact, actor and expiry. A modified action requires a new approval.
