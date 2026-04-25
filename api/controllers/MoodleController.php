<?php
// ============================================================
// LMSNow - Moodle Integration Controller
// ============================================================

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../middleware/response.php';

class MoodleController
{
    // GET /api/moodle/agents
    public function agents(): never
    {
        Auth::requireAuth();
        $agents = Database::query('SELECT * FROM moodle_agents ORDER BY name')->fetchAll();
        successResponse($agents);
    }

    // POST /api/moodle/agents
    public function storeAgent(): never
    {
        $payload = Auth::requireAuth('admin');
        $body    = json_decode(file_get_contents('php://input'), true) ?? [];

        if (empty($body['name']) || empty($body['url']) || empty($body['token'])) {
            errorResponse('name, url and token are required');
        }

        Database::query(
            'INSERT INTO moodle_agents (name, url, token, os_type) VALUES (?,?,?,?)',
            [$body['name'], $body['url'], $body['token'], $body['os_type'] ?? 'Linux']
        );

        successResponse(null, 'Agent registered', 201);
    }

    // GET /api/moodle/agents/{id}/test
    public function testAgent(int $id): never
    {
        Auth::requireAuth('analyst');
        $agent = Database::query('SELECT * FROM moodle_agents WHERE id = ?', [$id])->fetch();
        if (!$agent) errorResponse('Agent not found', 404);

        $result = $this->callMoodleAPI($agent, 'core_webservice_get_site_info');
        if ($result['success']) {
            Database::query(
                "UPDATE moodle_agents SET status = 'active', last_seen = NOW(), moodle_version = ? WHERE id = ?",
                [$result['data']['release'] ?? null, $id]
            );
        } else {
            Database::query("UPDATE moodle_agents SET status = 'error' WHERE id = ?", [$id]);
        }

        successResponse($result);
    }

    // POST /api/moodle/webhook  (called by Moodle logstore_standard plugin or similar)
    public function webhook(): never
    {
        // Webhook doesn't require JWT – uses shared secret header
        $secret = $_SERVER['HTTP_X_LMSNOW_SECRET'] ?? '';
        $cfg    = Database::query("SELECT config_value FROM system_config WHERE config_key = 'webhook_secret'")->fetchColumn();

        if ($cfg && $secret !== $cfg) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Forbidden']);
            exit;
        }

        $body   = json_decode(file_get_contents('php://input'), true) ?? [];
        $events = is_array($body) && isset($body[0]) ? $body : [$body];

        $processed = 0;
        foreach ($events as $evt) {
            if (empty($evt['eventname'])) continue;

            $agentId = $this->resolveAgentByUrl($evt['agent_url'] ?? '');

            Database::query(
                "INSERT INTO moodle_events
                 (agent_id, event_name, event_component, user_id_moodle, user_fullname, context_id, object_id, object_table, ip_address, timecreated, raw_payload)
                 VALUES (?,?,?,?,?,?,?,?,?,FROM_UNIXTIME(?),?)",
                [
                    $agentId,
                    $evt['eventname'],
                    $evt['component']    ?? null,
                    $evt['userid']       ?? null,
                    $evt['userfullname'] ?? null,
                    $evt['contextid']    ?? null,
                    $evt['objectid']     ?? null,
                    $evt['objecttable']  ?? null,
                    $evt['ip']           ?? null,
                    $evt['timecreated']  ?? time(),
                    json_encode($evt),
                ]
            );

            // Auto-detect suspicious events → create alert
            $this->analyzeEvent($evt, $agentId);
            $processed++;
        }

        successResponse(['processed' => $processed], "Webhook received");
    }

    // GET /api/moodle/events
    public function events(): never
    {
        Auth::requireAuth();

        $page    = max(1, (int)($_GET['page'] ?? 1));
        $perPage = min(100, (int)($_GET['per_page'] ?? 25));
        $offset  = ($page - 1) * $perPage;

        $total = Database::query('SELECT COUNT(*) FROM moodle_events')->fetchColumn();
        $rows  = Database::query(
            "SELECT me.*, ma.name as agent_name
             FROM moodle_events me
             LEFT JOIN moodle_agents ma ON ma.id = me.agent_id
             ORDER BY me.timecreated DESC LIMIT $perPage OFFSET $offset"
        )->fetchAll();

        paginatedResponse($rows, (int)$total, $page, $perPage);
    }

    // GET /api/moodle/agents/{id}/logs  — pull logs from Moodle via REST
    public function pullLogs(int $id): never
    {
        Auth::requireAuth('analyst');
        $agent = Database::query('SELECT * FROM moodle_agents WHERE id = ?', [$id])->fetch();
        if (!$agent) errorResponse('Agent not found', 404);

        $since = $_GET['since'] ?? (string)(time() - 3600);
        $result = $this->callMoodleAPI($agent, 'core_reportbuilder_retrieve_report', [
            'reportid' => 1,
        ]);

        // Alternative: use standard log endpoint
        $result = $this->callMoodleAPI($agent, 'core_table_get_dynamic_table_content', []);

        successResponse($result, 'Logs retrieved from Moodle');
    }

    // ----------------------------------------
    // Private helpers
    // ----------------------------------------

    private function callMoodleAPI(array $agent, string $wsFunction, array $params = []): array
    {
        $url = rtrim($agent['url'], '/') . '/webservice/rest/server.php';
        $postData = array_merge($params, [
            'wstoken'       => $agent['token'],
            'wsfunction'    => $wsFunction,
            'moodlewsrestformat' => 'json',
        ]);

        $ctx = stream_context_create([
            'http' => [
                'method'  => 'POST',
                'header'  => 'Content-Type: application/x-www-form-urlencoded',
                'content' => http_build_query($postData),
                'timeout' => 10,
            ],
            'ssl' => ['verify_peer' => false],
        ]);

        $response = @file_get_contents($url, false, $ctx);
        if ($response === false) {
            return ['success' => false, 'error' => 'Connection failed to ' . $agent['url']];
        }

        $data = json_decode($response, true);
        if (isset($data['exception'])) {
            return ['success' => false, 'error' => $data['message'] ?? $data['exception']];
        }

        return ['success' => true, 'data' => $data];
    }

    private function resolveAgentByUrl(string $url): ?int
    {
        if (!$url) return null;
        $row = Database::query('SELECT id FROM moodle_agents WHERE url = ? LIMIT 1', [$url])->fetch();
        return $row ? (int)$row['id'] : null;
    }

    private function analyzeEvent(array $evt, ?int $agentId): void
    {
        $suspicious = [
            '\core\event\user_login_failed'    => ['rule_id' => '5710', 'level' => 8,  'tactic' => 'Credential Access', 'technique' => 'T1110'],
            '\core\event\user_password_updated' => ['rule_id' => '5712', 'level' => 6,  'tactic' => 'Persistence',       'technique' => 'T1098'],
            '\core\event\user_created'          => ['rule_id' => '5713', 'level' => 5,  'tactic' => 'Persistence',       'technique' => 'T1136'],
            '\core\event\course_deleted'        => ['rule_id' => '5720', 'level' => 9,  'tactic' => 'Impact',            'technique' => null],
            '\core\event\user_deleted'          => ['rule_id' => '5721', 'level' => 9,  'tactic' => 'Impact',            'technique' => null],
            '\core\event\role_assigned'         => ['rule_id' => '5714', 'level' => 7,  'tactic' => 'Privilege Escalation','technique' => 'T1098'],
        ];

        $evtName = $evt['eventname'] ?? '';
        if (!isset($suspicious[$evtName])) return;

        $rule = $suspicious[$evtName];
        Database::query(
            "INSERT INTO alerts (agent_id, rule_id, rule_level, rule_description, mitre_tactic, mitre_technique, user_name, source_ip, event_time, raw_data)
             VALUES (?,?,?,?,?,?,?,?,FROM_UNIXTIME(?),?)",
            [
                $agentId,
                $rule['rule_id'],
                $rule['level'],
                $evtName,
                $rule['tactic'],
                $rule['technique'],
                $evt['userfullname'] ?? null,
                $evt['ip'] ?? null,
                $evt['timecreated'] ?? time(),
                json_encode($evt),
            ]
        );
    }
}
