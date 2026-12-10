# ChatGPT Work integration

ChatGPT Work is the human-facing workbench, not the source of truth for execution.

## V1 integration pattern
- Keep canonical projects, tasks, approvals and artifacts in TITAN.
- Provide a documented, authenticated integration API.
- Expose only narrow actions through a controlled MCP server or supported
  connector interface where available.
- Suggested read tools: list_projects, get_project_status, list_tasks,
  get_approval_queue, get_agent_health, fetch_artifact_metadata.
- Suggested write tools: create_project, create_task, request_approval.
- Do not expose execute_production_deployment as a direct model tool.
- For deployment, Work may create or inspect an approval; the separate owner
  approval service authorizes the exact action.

## Command language
Accept English and Hindi/Hinglish commands. Normalize the request into a
structured task contract, show the interpreted objective and scope, and retain
the original user instruction for audit. Ask for clarification only when an
essential requirement is missing.

## Limitation
The actual Work connector/MCP deployment and account permissions must be
validated during integration. Do not assume that a chat session automatically
has access to TITAN's private cloud.
