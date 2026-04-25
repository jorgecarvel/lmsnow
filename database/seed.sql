-- ============================================================
-- LMSNow - Seed data
-- ============================================================
USE lmsnow;

-- Admin user (password: Admin1234!)
INSERT INTO users (username, email, password, full_name, role) VALUES
('admin', 'admin@lmsnow.local', '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Administrador', 'admin'),
('analyst1', 'analyst1@lmsnow.local', '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Ana García', 'analyst'),
('viewer1',  'viewer1@lmsnow.local',  '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Carlos Pérez', 'viewer')
ON DUPLICATE KEY UPDATE id=id;

-- Moodle agents
INSERT INTO moodle_agents (name, url, token, os_type, moodle_version, last_seen) VALUES
('Moodle Principal', 'https://moodle.universidad.edu', 'abc123token000000000000000000000001', 'Linux', '4.3', NOW()),
('Moodle Campus Sur',  'https://campus-sur.universidad.edu', 'abc123token000000000000000000000002', 'Linux', '4.2', NOW()),
('Moodle Posgrado',   'https://posgrado.universidad.edu', 'abc123token000000000000000000000003', 'Windows', '4.1', DATE_SUB(NOW(), INTERVAL 2 HOUR))
ON DUPLICATE KEY UPDATE id=id;

-- MITRE techniques (Moodle-relevant)
INSERT INTO mitre_techniques (technique_id, tactic, name, description) VALUES
('T1078', 'Initial Access',      'Valid Accounts',             'Adversaries may obtain and abuse credentials.'),
('T1110', 'Credential Access',   'Brute Force',                'Adversaries may use brute force techniques.'),
('T1110.001', 'Credential Access', 'Password Guessing',        'Guessing common passwords.'),
('T1059', 'Execution',           'Command and Scripting Interpreter', 'Adversaries may abuse command interpreters.'),
('T1566', 'Initial Access',      'Phishing',                   'Adversaries may send phishing messages.'),
('T1496', 'Impact',              'Resource Hijacking',         'Adversaries may leverage systems to mine cryptocurrency.'),
('T1190', 'Initial Access',      'Exploit Public-Facing Application', 'Exploiting weakness in an internet-facing host.'),
('T1136', 'Persistence',         'Create Account',             'Creating a local or domain account.'),
('T1098', 'Persistence',         'Account Manipulation',       'Adversaries may manipulate accounts.'),
('T1003', 'Credential Access',   'OS Credential Dumping',      'Dumping credentials.')
ON DUPLICATE KEY UPDATE name=VALUES(name);

-- Sample alerts (last 30 days)
INSERT INTO alerts (agent_id, rule_id, rule_level, rule_description, mitre_tactic, mitre_technique, user_name, source_ip, event_time) VALUES
(1, '5710', 12, 'Multiple failed SSH/login attempts', 'Credential Access', 'T1110', 'jdoe', '192.168.1.100', DATE_SUB(NOW(), INTERVAL 1 HOUR)),
(1, '5716', 10, 'Authentication failure', 'Initial Access', 'T1078', 'msmith', '10.0.0.55', DATE_SUB(NOW(), INTERVAL 2 HOUR)),
(2, '5715', 8,  'Successful login after multiple failures', 'Initial Access', 'T1078', 'bwilson', '172.16.0.20', DATE_SUB(NOW(), INTERVAL 3 HOUR)),
(1, '5503', 9,  'User enumeration attempt', 'Discovery', NULL, NULL, '203.0.113.5', DATE_SUB(NOW(), INTERVAL 4 HOUR)),
(3, '5712', 7,  'Login from unusual country', 'Initial Access', 'T1078', 'cjohnson', '5.10.20.30', DATE_SUB(NOW(), INTERVAL 5 HOUR)),
(2, '31101', 12,'Web application attack', 'Initial Access', 'T1190', NULL, '198.51.100.9', DATE_SUB(NOW(), INTERVAL 6 HOUR)),
(1, '5710', 11, 'Brute force attempt on Moodle', 'Credential Access', 'T1110.001', 'admin', '45.33.32.156', DATE_SUB(NOW(), INTERVAL 7 HOUR)),
(1, '5716', 5,  'Authentication failure - unknown user', 'Credential Access', 'T1110', NULL, '192.168.2.200', DATE_SUB(NOW(), INTERVAL 8 HOUR)),
(2, '5503', 6,  'Password change outside working hours', 'Persistence', 'T1098', 'dperez', '10.0.1.5', DATE_SUB(NOW(), INTERVAL 10 HOUR)),
(3, '5710', 12, 'Multiple failed logins - course access', 'Credential Access', 'T1110', 'estudent99', '192.168.3.10', DATE_SUB(NOW(), INTERVAL 12 HOUR));

-- Sample incidents
INSERT INTO incidents (title, description, severity, status, category, agent_id, assigned_to, created_by, source, rule_id, mitre_tactic, mitre_technique) VALUES
('Ataque de fuerza bruta en Moodle Principal', 'Se detectaron más de 50 intentos fallidos de login desde IP 45.33.32.156 en menos de 10 minutos.', 'critical', 'in_progress', 'Credential Attack', 1, 2, 1, 'wazuh', '5710', 'Credential Access', 'T1110.001'),
('Inicio de sesión sospechoso desde país inusual', 'Usuario cjohnson accedió desde IP geolocalizada en Rusia cuando su acceso habitual es España.', 'high', 'open', 'Suspicious Access', 3, NULL, 1, 'python_agent', '5712', 'Initial Access', 'T1078'),
('Ataque a aplicación web - Moodle Campus Sur', 'Detectadas peticiones con patrones de SQLi/XSS en parámetros de formularios.', 'high', 'open', 'Web Attack', 2, 2, 1, 'wazuh', '31101', 'Initial Access', 'T1190'),
('Enumeración de usuarios', 'Solicitudes sistemáticas al endpoint de recuperación de contraseña intentando enumerar usuarios válidos.', 'medium', 'resolved', 'Reconnaissance', 1, 2, 1, 'moodle', '5503', 'Discovery', NULL),
('Cambio de contraseña fuera de horario', 'Usuario dperez cambió su contraseña a las 02:30 AM desde IP interna inusual.', 'low', 'closed', 'Anomalous Behavior', 2, NULL, 2, 'python_agent', '5503', 'Persistence', 'T1098');

-- System config defaults
INSERT INTO system_config (config_key, config_value) VALUES
('alert_retention_days', '90'),
('auto_incident_level', '10'),
('moodle_poll_interval', '300'),
('wazuh_api_url', 'https://wazuh.local:55000'),
('wazuh_api_user', 'wazuh-wui'),
('smtp_host', ''),
('smtp_port', '587'),
('notify_email', 'admin@lmsnow.local')
ON DUPLICATE KEY UPDATE config_value=VALUES(config_value);
