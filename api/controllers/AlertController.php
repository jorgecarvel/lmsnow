<?php
// ============================================================
// LMSNow - Alert Controller
// ============================================================

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../middleware/response.php';

class AlertController
{
    public function index(): never
    {
        Auth::requireAuth();

        $page    = max(1, (int)($_GET['page'] ?? 1));
        $perPage = min(MAX_PAGE_SIZE, (int)($_GET['per_page'] ?? DEFAULT_PAGE_SIZE));
        $offset  = ($page - 1) * $perPage;

        $where  = ['1=1'];
        $params = [];

        if ($level = $_GET['min_level'] ?? '') {
            $where[] = 'a.rule_level >= ?'; $params[] = (int)$level;
        }
        if ($agent = $_GET['agent_id'] ?? '') {
            $where[] = 'a.agent_id = ?'; $params[] = (int)$agent;
        }
        if ($from = $_GET['from'] ?? '') {
            $where[] = 'a.event_time >= ?'; $params[] = $from;
        }
        if ($to = $_GET['to'] ?? '') {
            $where[] = 'a.event_time <= ?'; $params[] = $to;
        }

        $whereStr = implode(' AND ', $where);

        $total = Database::query(
            "SELECT COUNT(*) FROM alerts a WHERE $whereStr", $params
        )->fetchColumn();

        $rows = Database::query(
            "SELECT a.*, ma.name as agent_name, ma.os_type
             FROM alerts a
             LEFT JOIN moodle_agents ma ON ma.id = a.agent_id
             WHERE $whereStr
             ORDER BY a.event_time DESC
             LIMIT $perPage OFFSET $offset",
            $params
        )->fetchAll();

        paginatedResponse($rows, (int)$total, $page, $perPage);
    }

    // POST /api/alerts/{id}/escalate  →  creates incident
    public function escalate(int $id): never
    {
        $payload = Auth::requireAuth('analyst');
        $alert   = Database::query('SELECT * FROM alerts WHERE id = ?', [$id])->fetch();
        if (!$alert) errorResponse('Alert not found', 404);

        $body = json_decode(file_get_contents('php://input'), true) ?? [];
        $title = $body['title'] ?? $alert['rule_description'] ?? "Alert #$id escalated";

        $db = Database::getInstance();
        $db->prepare(
            "INSERT INTO incidents
             (title, description, severity, status, agent_id, created_by, source, rule_id, mitre_tactic, mitre_technique, raw_log)
             VALUES (?,?,?,?,?,?,?,?,?,?,?)"
        )->execute([
            $title,
            $body['description'] ?? null,
            $this->levelToSeverity($alert['rule_level']),
            'open',
            $alert['agent_id'],
            $payload['sub'],
            'wazuh',
            $alert['rule_id'],
            $alert['mitre_tactic'],
            $alert['mitre_technique'],
            json_encode($alert['raw_data']),
        ]);

        $incidentId = (int)$db->lastInsertId();
        Database::query('UPDATE alerts SET incident_id = ? WHERE id = ?', [$incidentId, $id]);

        successResponse(['incident_id' => $incidentId], 'Alert escalated to incident', 201);
    }

    // POST /api/alerts/ingest  — used by Python agent / Wazuh webhook
    public function ingest(): never
    {
        // Simple API key auth for agent ingestion
        $apiKey  = $_SERVER['HTTP_X_API_KEY'] ?? '';
        $cfgKey  = Database::query("SELECT config_value FROM system_config WHERE config_key = 'ingest_api_key'")->fetchColumn();
        if ($cfgKey && $apiKey !== $cfgKey) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Forbidden']);
            exit;
        }

        $body   = json_decode(file_get_contents('php://input'), true) ?? [];
        $events = isset($body[0]) ? $body : [$body];

        $inserted = 0;
        foreach ($events as $e) {
            if (empty($e['rule_level'])) continue;
            Database::query(
                "INSERT INTO alerts (agent_id, rule_id, rule_level, rule_description, mitre_tactic, mitre_technique, user_name, source_ip, event_time, raw_data)
                 VALUES (?,?,?,?,?,?,?,?,?,?)",
                [
                    $e['agent_id']   ?? null,
                    $e['rule_id']    ?? null,
                    (int)$e['rule_level'],
                    $e['rule_description'] ?? null,
                    $e['mitre_tactic']     ?? null,
                    $e['mitre_technique']  ?? null,
                    $e['user_name']        ?? null,
                    $e['source_ip']        ?? null,
                    $e['event_time']       ?? date('Y-m-d H:i:s'),
                    isset($e['raw_data']) ? json_encode($e['raw_data']) : null,
                ]
            );
            $inserted++;
        }

        successResponse(['inserted' => $inserted], 'Alerts ingested');
    }

    private function levelToSeverity(int $level): string
    {
        return match(true) {
            $level >= 12 => 'critical',
            $level >= 9  => 'high',
            $level >= 6  => 'medium',
            $level >= 3  => 'low',
            default      => 'info',
        };
    }
}
