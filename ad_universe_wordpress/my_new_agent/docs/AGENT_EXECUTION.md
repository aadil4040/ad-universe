# Agent execution contract

Every agent run receives a validated task envelope:

```json
{
  "task_id": "uuid",
  "project_id": "uuid",
  "agent_code": "laravel",
  "instruction_version": "1.0.0",
  "objective": "Implement the assigned API endpoint",
  "input_refs": ["artifact://..."],
  "allowed_tools": ["repo.read", "workspace.write", "test.run"],
  "acceptance_criteria": ["Tests pass", "No secrets committed"],
  "deadline": "2026-12-03T10:00:00Z",
  "environment": "development"
}
```

## Runtime sequence

1. Validate identity, project membership, task state and tool policy.
2. Load only project-scoped memory relevant to the task.
3. Start an agent run and a durable Temporal workflow.
4. Create a short-lived isolated workspace for code tasks.
5. Provide the agent only the repository subset and tools it needs.
6. Record tool calls, artifacts, model usage and state transitions.
7. Run automated tests and independent review.
8. If a critical action is proposed, create an approval request and pause.
9. Revalidate approval digest, expiry, actor and one-time use.
10. Execute through a narrow deployment service, not through agent shell access.
11. Persist final report, evidence and audit events.

## Tool policy

Tools are capabilities, not generic shell access. Examples:
- `repo.read`: read authorized repository content.
- `workspace.write`: write within assigned workspace only.
- `test.run`: run approved test commands in an ephemeral container.
- `ci.run`: trigger approved CI workflow.
- `deployment.propose`: create deployment proposal, never deploy.
- `approval.request`: request an owner decision.
- `artifact.write`: upload project-scoped artifacts.

Never expose unrestricted shell, Docker socket, cloud root credentials, production
database credentials or unrestricted internet access to an agent.
