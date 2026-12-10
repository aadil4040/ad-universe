# TITAN V1 Agent Workforce

This directory contains 33 individual role definitions. They are logical
specialist identities; do not run all agents concurrently by default.

## Activation policy
- Start with 8 active roles: CEO, CTO, Project Director, Business Analyst,
  UI/UX Designer, Backend Engineer, React Developer and QA Automation.
- Activate other specialists only when the task graph requires them.
- Enforce per-agent concurrency, model budget and tool allowlists.
- The orchestrator owns task assignment; agents do not self-assign privileged work.

## Required execution envelope
Every invocation must include task ID, project ID, agent code, instruction version,
objective, allowed tools, acceptance criteria, deadline, environment and input
artifact references.

## Review policy
- Code: peer review + automated tests + security checks.
- Database: schema review + migration rehearsal.
- Design: design-system and responsive review.
- Production: owner approval bound to exact release digest.
- Agent configuration changes: versioned, reviewed and audited.

## Workforce count
33 configured specialist roles across executive, design, engineering,
applications, business systems and quality/security.
