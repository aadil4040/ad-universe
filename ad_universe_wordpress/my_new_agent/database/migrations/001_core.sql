-- TITAN V1 control-plane schema
-- MySQL 8.4; apply to a new, dedicated control-plane database.
-- This is not the schema for client applications or tenant business data.

CREATE TABLE IF NOT EXISTS users (
  id CHAR(36) PRIMARY KEY,
  email VARCHAR(320) NOT NULL UNIQUE,
  display_name VARCHAR(160) NOT NULL,
  password_hash VARCHAR(255) NULL,
  identity_provider VARCHAR(40) NOT NULL DEFAULT 'local',
  identity_subject VARCHAR(255) NULL,
  status ENUM('invited','active','suspended','disabled') NOT NULL DEFAULT 'invited',
  mfa_enabled BOOLEAN NOT NULL DEFAULT FALSE,
  created_at TIMESTAMP(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  updated_at TIMESTAMP(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  UNIQUE KEY uq_user_identity (identity_provider, identity_subject)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS roles (
  id CHAR(36) PRIMARY KEY,
  name VARCHAR(80) NOT NULL UNIQUE,
  description VARCHAR(255) NULL,
  created_at TIMESTAMP(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS user_roles (
  user_id CHAR(36) NOT NULL,
  role_id CHAR(36) NOT NULL,
  scope_type ENUM('global','project') NOT NULL DEFAULT 'global',
  scope_id CHAR(36) NOT NULL DEFAULT '00000000-0000-0000-0000-000000000000',
  created_at TIMESTAMP(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  PRIMARY KEY (user_id, role_id, scope_type, scope_id),
  CONSTRAINT fk_ur_user FOREIGN KEY (user_id) REFERENCES users(id),
  CONSTRAINT fk_ur_role FOREIGN KEY (role_id) REFERENCES roles(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS clients (
  id CHAR(36) PRIMARY KEY,
  legal_name VARCHAR(200) NOT NULL,
  display_name VARCHAR(160) NOT NULL,
  status ENUM('prospect','active','paused','closed') NOT NULL DEFAULT 'prospect',
  metadata JSON NULL,
  created_at TIMESTAMP(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  updated_at TIMESTAMP(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  KEY idx_clients_status (status)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS projects (
  id CHAR(36) PRIMARY KEY,
  client_id CHAR(36) NULL,
  code VARCHAR(40) NOT NULL UNIQUE,
  name VARCHAR(200) NOT NULL,
  description TEXT NULL,
  project_type ENUM('client_service','internal_product','platform') NOT NULL,
  status ENUM('draft','discovery','planned','in_progress','blocked','review','completed','archived') NOT NULL DEFAULT 'draft',
  priority ENUM('low','normal','high','critical') NOT NULL DEFAULT 'normal',
  repository_url VARCHAR(500) NULL,
  default_branch VARCHAR(120) NOT NULL DEFAULT 'main',
  created_by CHAR(36) NOT NULL,
  created_at TIMESTAMP(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  updated_at TIMESTAMP(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  CONSTRAINT fk_projects_client FOREIGN KEY (client_id) REFERENCES clients(id),
  CONSTRAINT fk_projects_creator FOREIGN KEY (created_by) REFERENCES users(id),
  KEY idx_projects_status (status),
  KEY idx_projects_client (client_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS departments (
  id CHAR(36) PRIMARY KEY,
  code VARCHAR(50) NOT NULL UNIQUE,
  name VARCHAR(120) NOT NULL,
  description TEXT NULL,
  created_at TIMESTAMP(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS agents (
  id CHAR(36) PRIMARY KEY,
  code VARCHAR(80) NOT NULL UNIQUE,
  name VARCHAR(160) NOT NULL,
  department_id CHAR(36) NOT NULL,
  role_description TEXT NOT NULL,
  instruction_version VARCHAR(40) NOT NULL,
  model_profile VARCHAR(80) NOT NULL,
  status ENUM('configured','enabled','disabled','retired') NOT NULL DEFAULT 'configured',
  max_concurrency INT NOT NULL DEFAULT 1,
  tool_policy JSON NOT NULL,
  created_at TIMESTAMP(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  updated_at TIMESTAMP(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  CONSTRAINT fk_agents_department FOREIGN KEY (department_id) REFERENCES departments(id),
  KEY idx_agents_department_status (department_id, status)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS tasks (
  id CHAR(36) PRIMARY KEY,
  project_id CHAR(36) NOT NULL,
  parent_task_id CHAR(36) NULL,
  assigned_agent_id CHAR(36) NULL,
  created_by CHAR(36) NOT NULL,
  title VARCHAR(240) NOT NULL,
  description MEDIUMTEXT NULL,
  task_type VARCHAR(80) NOT NULL,
  status ENUM('backlog','ready','queued','running','blocked','review','approved','rejected','completed','cancelled') NOT NULL DEFAULT 'backlog',
  priority ENUM('low','normal','high','critical') NOT NULL DEFAULT 'normal',
  input_payload JSON NULL,
  output_payload JSON NULL,
  acceptance_criteria JSON NULL,
  due_at DATETIME(6) NULL,
  started_at DATETIME(6) NULL,
  completed_at DATETIME(6) NULL,
  created_at TIMESTAMP(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  updated_at TIMESTAMP(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  CONSTRAINT fk_tasks_project FOREIGN KEY (project_id) REFERENCES projects(id),
  CONSTRAINT fk_tasks_parent FOREIGN KEY (parent_task_id) REFERENCES tasks(id),
  CONSTRAINT fk_tasks_agent FOREIGN KEY (assigned_agent_id) REFERENCES agents(id),
  CONSTRAINT fk_tasks_creator FOREIGN KEY (created_by) REFERENCES users(id),
  KEY idx_tasks_project_status (project_id, status),
  KEY idx_tasks_agent_status (assigned_agent_id, status),
  KEY idx_tasks_priority (priority, created_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS task_dependencies (
  task_id CHAR(36) NOT NULL,
  depends_on_task_id CHAR(36) NOT NULL,
  PRIMARY KEY (task_id, depends_on_task_id),
  CONSTRAINT fk_td_task FOREIGN KEY (task_id) REFERENCES tasks(id) ON DELETE CASCADE,
  CONSTRAINT fk_td_dependency FOREIGN KEY (depends_on_task_id) REFERENCES tasks(id) ON DELETE CASCADE,
  CONSTRAINT chk_td_not_self CHECK (task_id <> depends_on_task_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS agent_runs (
  id CHAR(36) PRIMARY KEY,
  task_id CHAR(36) NOT NULL,
  agent_id CHAR(36) NOT NULL,
  workflow_id VARCHAR(180) NOT NULL,
  temporal_run_id VARCHAR(180) NULL,
  status ENUM('queued','running','waiting_approval','succeeded','failed','cancelled') NOT NULL DEFAULT 'queued',
  model_profile VARCHAR(80) NOT NULL,
  input_tokens BIGINT UNSIGNED NOT NULL DEFAULT 0,
  output_tokens BIGINT UNSIGNED NOT NULL DEFAULT 0,
  estimated_cost_usd DECIMAL(14,6) NULL,
  started_at DATETIME(6) NULL,
  ended_at DATETIME(6) NULL,
  error_code VARCHAR(80) NULL,
  error_summary TEXT NULL,
  trace_reference VARCHAR(255) NULL,
  created_at TIMESTAMP(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  CONSTRAINT fk_runs_task FOREIGN KEY (task_id) REFERENCES tasks(id),
  CONSTRAINT fk_runs_agent FOREIGN KEY (agent_id) REFERENCES agents(id),
  KEY idx_runs_task (task_id, created_at),
  KEY idx_runs_status (status, created_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS approvals (
  id CHAR(36) PRIMARY KEY,
  project_id CHAR(36) NOT NULL,
  task_id CHAR(36) NULL,
  requested_by_agent_id CHAR(36) NULL,
  requested_by_user_id CHAR(36) NULL,
  action_type VARCHAR(100) NOT NULL,
  action_digest CHAR(64) NOT NULL,
  action_payload JSON NOT NULL,
  impact_summary TEXT NOT NULL,
  rollback_plan TEXT NULL,
  status ENUM('pending','approved','rejected','expired','executed','execution_failed','cancelled') NOT NULL DEFAULT 'pending',
  requested_at TIMESTAMP(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  expires_at DATETIME(6) NOT NULL,
  decided_by_user_id CHAR(36) NULL,
  decided_at DATETIME(6) NULL,
  decision_comment TEXT NULL,
  executed_at DATETIME(6) NULL,
  CONSTRAINT fk_approvals_project FOREIGN KEY (project_id) REFERENCES projects(id),
  CONSTRAINT fk_approvals_task FOREIGN KEY (task_id) REFERENCES tasks(id),
  CONSTRAINT fk_approvals_agent FOREIGN KEY (requested_by_agent_id) REFERENCES agents(id),
  CONSTRAINT fk_approvals_request_user FOREIGN KEY (requested_by_user_id) REFERENCES users(id),
  CONSTRAINT fk_approvals_decider FOREIGN KEY (decided_by_user_id) REFERENCES users(id),
  KEY idx_approvals_status_expiry (status, expires_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS project_memory (
  id CHAR(36) PRIMARY KEY,
  project_id CHAR(36) NOT NULL,
  memory_type ENUM('requirement','decision','architecture','technical','bug','release','client_preference','other') NOT NULL,
  title VARCHAR(240) NOT NULL,
  content MEDIUMTEXT NOT NULL,
  source_reference VARCHAR(500) NULL,
  version INT NOT NULL DEFAULT 1,
  created_by_user_id CHAR(36) NULL,
  created_by_agent_id CHAR(36) NULL,
  created_at TIMESTAMP(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  updated_at TIMESTAMP(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  CONSTRAINT fk_memory_project FOREIGN KEY (project_id) REFERENCES projects(id),
  CONSTRAINT fk_memory_user FOREIGN KEY (created_by_user_id) REFERENCES users(id),
  CONSTRAINT fk_memory_agent FOREIGN KEY (created_by_agent_id) REFERENCES agents(id),
  KEY idx_memory_project_type (project_id, memory_type)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS artifacts (
  id CHAR(36) PRIMARY KEY,
  project_id CHAR(36) NOT NULL,
  task_id CHAR(36) NULL,
  artifact_type VARCHAR(80) NOT NULL,
  object_key VARCHAR(700) NOT NULL,
  file_name VARCHAR(255) NOT NULL,
  content_type VARCHAR(160) NULL,
  size_bytes BIGINT UNSIGNED NULL,
  sha256 CHAR(64) NULL,
  created_at TIMESTAMP(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  CONSTRAINT fk_artifacts_project FOREIGN KEY (project_id) REFERENCES projects(id),
  CONSTRAINT fk_artifacts_task FOREIGN KEY (task_id) REFERENCES tasks(id),
  KEY idx_artifacts_project (project_id, created_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS deployments (
  id CHAR(36) PRIMARY KEY,
  project_id CHAR(36) NOT NULL,
  environment ENUM('development','staging','production') NOT NULL,
  release_version VARCHAR(100) NOT NULL,
  commit_sha CHAR(40) NOT NULL,
  status ENUM('planned','awaiting_approval','approved','running','succeeded','failed','rolled_back') NOT NULL,
  approval_id CHAR(36) NULL,
  initiated_by_agent_id CHAR(36) NULL,
  started_at DATETIME(6) NULL,
  completed_at DATETIME(6) NULL,
  deployment_metadata JSON NULL,
  created_at TIMESTAMP(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  CONSTRAINT fk_deploy_project FOREIGN KEY (project_id) REFERENCES projects(id),
  CONSTRAINT fk_deploy_approval FOREIGN KEY (approval_id) REFERENCES approvals(id),
  CONSTRAINT fk_deploy_agent FOREIGN KEY (initiated_by_agent_id) REFERENCES agents(id),
  KEY idx_deploy_project_env (project_id, environment, created_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS audit_events (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  actor_type ENUM('user','agent','service','system') NOT NULL,
  actor_id VARCHAR(100) NOT NULL,
  project_id CHAR(36) NULL,
  event_type VARCHAR(120) NOT NULL,
  resource_type VARCHAR(100) NOT NULL,
  resource_id VARCHAR(100) NOT NULL,
  request_id VARCHAR(100) NULL,
  event_payload JSON NULL,
  occurred_at TIMESTAMP(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  KEY idx_audit_project_time (project_id, occurred_at),
  KEY idx_audit_actor_time (actor_type, actor_id, occurred_at),
  KEY idx_audit_resource (resource_type, resource_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS integrations (
  id CHAR(36) PRIMARY KEY,
  provider VARCHAR(80) NOT NULL,
  display_name VARCHAR(160) NOT NULL,
  status ENUM('configured','connected','disabled','error') NOT NULL DEFAULT 'configured',
  secret_reference VARCHAR(500) NOT NULL,
  configuration JSON NULL,
  created_at TIMESTAMP(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  updated_at TIMESTAMP(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  KEY idx_integrations_provider (provider, status)
) ENGINE=InnoDB;
