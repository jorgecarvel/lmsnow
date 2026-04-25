-- ============================================================
-- LMSNow - Gestión de Incidentes en Entornos Moodle
-- Schema SQL - MySQL 8.0+
-- ============================================================

CREATE DATABASE IF NOT EXISTS lmsnow CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE lmsnow;

-- -------------------------
-- Usuarios del sistema
-- -------------------------
CREATE TABLE IF NOT EXISTS users (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username    VARCHAR(80)  NOT NULL UNIQUE,
    email       VARCHAR(180) NOT NULL UNIQUE,
    password    VARCHAR(255) NOT NULL,           -- bcrypt hash
    full_name   VARCHAR(120) NOT NULL,
    role        ENUM('admin','analyst','viewer') NOT NULL DEFAULT 'analyst',
    is_active   TINYINT(1) NOT NULL DEFAULT 1,
    last_login  DATETIME NULL,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- -------------------------
-- Sesiones JWT revocadas (blacklist)
-- -------------------------
CREATE TABLE IF NOT EXISTS token_blacklist (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    jti         VARCHAR(64) NOT NULL UNIQUE,     -- JWT ID
    expires_at  DATETIME NOT NULL,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_jti (jti),
    INDEX idx_expires (expires_at)
) ENGINE=InnoDB;

-- -------------------------
-- Instancias / Agentes Moodle monitorizados
-- -------------------------
CREATE TABLE IF NOT EXISTS moodle_agents (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name            VARCHAR(120) NOT NULL,
    url             VARCHAR(255) NOT NULL,
    token           VARCHAR(40)  NOT NULL,       -- Moodle REST token
    os_type         ENUM('Linux','Windows','macOS','Other') NOT NULL DEFAULT 'Linux',
    status          ENUM('active','inactive','error') NOT NULL DEFAULT 'active',
    moodle_version  VARCHAR(20) NULL,
    last_seen       DATETIME NULL,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- -------------------------
-- Incidentes
-- -------------------------
CREATE TABLE IF NOT EXISTS incidents (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title           VARCHAR(255) NOT NULL,
    description     TEXT NULL,
    severity        ENUM('critical','high','medium','low','info') NOT NULL DEFAULT 'medium',
    status          ENUM('open','in_progress','resolved','closed','false_positive') NOT NULL DEFAULT 'open',
    category        VARCHAR(80) NULL,
    agent_id        INT UNSIGNED NULL,
    assigned_to     INT UNSIGNED NULL,
    created_by      INT UNSIGNED NOT NULL,
    source          ENUM('manual','wazuh','moodle','python_agent') NOT NULL DEFAULT 'manual',
    rule_id         VARCHAR(20) NULL,
    mitre_tactic    VARCHAR(80) NULL,
    mitre_technique VARCHAR(20) NULL,
    raw_log         TEXT NULL,
    resolved_at     DATETIME NULL,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (agent_id)    REFERENCES moodle_agents(id) ON DELETE SET NULL,
    FOREIGN KEY (assigned_to) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (created_by)  REFERENCES users(id),
    INDEX idx_severity  (severity),
    INDEX idx_status    (status),
    INDEX idx_created   (created_at),
    INDEX idx_agent     (agent_id)
) ENGINE=InnoDB;

-- -------------------------
-- Comentarios en incidentes
-- -------------------------
CREATE TABLE IF NOT EXISTS incident_comments (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    incident_id INT UNSIGNED NOT NULL,
    user_id     INT UNSIGNED NOT NULL,
    comment     TEXT NOT NULL,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (incident_id) REFERENCES incidents(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id)     REFERENCES users(id)
) ENGINE=InnoDB;

-- -------------------------
-- Alertas (eventos de seguridad raw)
-- -------------------------
CREATE TABLE IF NOT EXISTS alerts (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    agent_id        INT UNSIGNED NULL,
    rule_id         VARCHAR(20) NULL,
    rule_level      TINYINT UNSIGNED NOT NULL DEFAULT 3,
    rule_description VARCHAR(255) NULL,
    mitre_tactic    VARCHAR(80) NULL,
    mitre_technique VARCHAR(20) NULL,
    user_name       VARCHAR(120) NULL,           -- usuario Moodle involucrado
    source_ip       VARCHAR(45) NULL,
    event_time      DATETIME NOT NULL,
    raw_data        JSON NULL,
    incident_id     INT UNSIGNED NULL,           -- si fue escalado a incidente
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (agent_id)    REFERENCES moodle_agents(id) ON DELETE SET NULL,
    FOREIGN KEY (incident_id) REFERENCES incidents(id) ON DELETE SET NULL,
    INDEX idx_level     (rule_level),
    INDEX idx_event     (event_time),
    INDEX idx_agent     (agent_id),
    INDEX idx_incident  (incident_id)
) ENGINE=InnoDB;

-- -------------------------
-- Eventos Moodle crudos (webhook / polling)
-- -------------------------
CREATE TABLE IF NOT EXISTS moodle_events (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    agent_id        INT UNSIGNED NULL,
    event_name      VARCHAR(150) NOT NULL,
    event_component VARCHAR(100) NULL,
    user_id_moodle  INT NULL,
    user_fullname   VARCHAR(180) NULL,
    context_id      INT NULL,
    object_id       INT NULL,
    object_table    VARCHAR(80) NULL,
    ip_address      VARCHAR(45) NULL,
    timecreated     DATETIME NOT NULL,
    raw_payload     JSON NULL,
    processed       TINYINT(1) NOT NULL DEFAULT 0,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (agent_id) REFERENCES moodle_agents(id) ON DELETE SET NULL,
    INDEX idx_event_name (event_name),
    INDEX idx_time       (timecreated),
    INDEX idx_processed  (processed)
) ENGINE=InnoDB;

-- -------------------------
-- MITRE ATT&CK catálogo (subset relevante para Moodle/LMS)
-- -------------------------
CREATE TABLE IF NOT EXISTS mitre_techniques (
    technique_id    VARCHAR(20) PRIMARY KEY,
    tactic          VARCHAR(80) NOT NULL,
    name            VARCHAR(120) NOT NULL,
    description     TEXT NULL,
    INDEX idx_tactic (tactic)
) ENGINE=InnoDB;

-- -------------------------
-- Configuración del sistema
-- -------------------------
CREATE TABLE IF NOT EXISTS system_config (
    config_key      VARCHAR(80) PRIMARY KEY,
    config_value    TEXT NULL,
    updated_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- -------------------------
-- Audit log
-- -------------------------
CREATE TABLE IF NOT EXISTS audit_log (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id     INT UNSIGNED NULL,
    action      VARCHAR(120) NOT NULL,
    entity      VARCHAR(80) NULL,
    entity_id   INT UNSIGNED NULL,
    ip_address  VARCHAR(45) NULL,
    details     JSON NULL,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_user   (user_id),
    INDEX idx_action (action),
    INDEX idx_time   (created_at)
) ENGINE=InnoDB;
