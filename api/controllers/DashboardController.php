<?php
// ============================================================
// LMSNow - Dashboard Controller
// ============================================================

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../middleware/response.php';

class DashboardController
{
    public function stats(): never
    {
        Auth::requireAuth();

        $dateFrom = $_GET['from'] ?? date('Y-m-01');
        $dateTo   = $_GET['to']   ?? date('Y-m-d');

        // Totals
        $total = Database::query(
            'SELECT COUNT(*) as cnt FROM alerts WHERE event_time BETWEEN ? AND DATE_ADD(?, INTERVAL 1 DAY)',
            [$dateFrom, $dateTo]
        )->fetchColumn();

        $level12 = Database::query(
            'SELECT COUNT(*) as cnt FROM alerts WHERE rule_level >= 12 AND event_time BETWEEN ? AND DATE_ADD(?, INTERVAL 1 DAY)',
            [$dateFrom, $dateTo]
        )->fetchColumn();

        $authFailures = Database::query(
            "SELECT COUNT(*) FROM alerts WHERE rule_description LIKE '%fail%' AND event_time BETWEEN ? AND DATE_ADD(?, INTERVAL 1 DAY)",
            [$dateFrom, $dateTo]
        )->fetchColumn();

        $authSuccess = Database::query(
            "SELECT COUNT(*) FROM alerts WHERE rule_description LIKE '%success%' AND event_time BETWEEN ? AND DATE_ADD(?, INTERVAL 1 DAY)",
            [$dateFrom, $dateTo]
        )->fetchColumn();

        $openIncidents = Database::query(
            "SELECT COUNT(*) FROM incidents WHERE status IN ('open','in_progress')"
        )->fetchColumn();

        $criticalIncidents = Database::query(
            "SELECT COUNT(*) FROM incidents WHERE severity = 'critical' AND status NOT IN ('closed','resolved')"
        )->fetchColumn();

        // Alerts level evolution (per hour for last 24h, per day otherwise)
        $evolution = $this->alertsEvolution($dateFrom, $dateTo);

        // MITRE ATT&CK distribution
        $mitre = Database::query(
            "SELECT mitre_tactic as tactic, COUNT(*) as cnt
             FROM alerts
             WHERE mitre_tactic IS NOT NULL
               AND event_time BETWEEN ? AND DATE_ADD(?, INTERVAL 1 DAY)
             GROUP BY mitre_tactic
             ORDER BY cnt DESC
             LIMIT 8",
            [$dateFrom, $dateTo]
        )->fetchAll();

        // Top 5 agents by alert count
        $topAgents = Database::query(
            "SELECT ma.name, ma.os_type, COUNT(a.id) as cnt
             FROM moodle_agents ma
             LEFT JOIN alerts a ON a.agent_id = ma.id
               AND a.event_time BETWEEN ? AND DATE_ADD(?, INTERVAL 1 DAY)
             GROUP BY ma.id, ma.name, ma.os_type
             ORDER BY cnt DESC
             LIMIT 5",
            [$dateFrom, $dateTo]
        )->fetchAll();

        // Alerts evolution per agent (top 5)
        $agentEvolution = $this->agentEvolution($dateFrom, $dateTo);

        // Recent security alerts
        $recentAlerts = Database::query(
            "SELECT a.*, ma.name as agent_name
             FROM alerts a
             LEFT JOIN moodle_agents ma ON ma.id = a.agent_id
             ORDER BY a.event_time DESC
             LIMIT 10"
        )->fetchAll();

        // Incidents by severity
        $incidentsBySeverity = Database::query(
            "SELECT severity, COUNT(*) as cnt FROM incidents
             WHERE created_at BETWEEN ? AND DATE_ADD(?, INTERVAL 1 DAY)
             GROUP BY severity",
            [$dateFrom, $dateTo]
        )->fetchAll();

        successResponse([
            'summary' => [
                'total_alerts'      => (int)$total,
                'level12_alerts'    => (int)$level12,
                'auth_failures'     => (int)$authFailures,
                'auth_successes'    => (int)$authSuccess,
                'open_incidents'    => (int)$openIncidents,
                'critical_incidents'=> (int)$criticalIncidents,
            ],
            'alerts_evolution'    => $evolution,
            'mitre_distribution'  => $mitre,
            'top_agents'          => $topAgents,
            'agent_evolution'     => $agentEvolution,
            'recent_alerts'       => $recentAlerts,
            'incidents_by_severity' => $incidentsBySeverity,
        ]);
    }

    private function alertsEvolution(string $from, string $to): array
    {
        $diff = (strtotime($to) - strtotime($from)) / 86400;

        if ($diff <= 2) {
            // Hourly
            $rows = Database::query(
                "SELECT DATE_FORMAT(event_time, '%Y-%m-%d %H:00') as ts,
                        SUM(rule_level >= 12) as l12,
                        SUM(rule_level >= 8 AND rule_level < 12) as l8,
                        SUM(rule_level >= 4 AND rule_level < 8) as l4,
                        SUM(rule_level < 4) as l3,
                        COUNT(*) as total
                 FROM alerts
                 WHERE event_time BETWEEN ? AND DATE_ADD(?, INTERVAL 1 DAY)
                 GROUP BY ts ORDER BY ts",
                [$from, $to]
            )->fetchAll();
        } else {
            // Daily
            $rows = Database::query(
                "SELECT DATE(event_time) as ts,
                        SUM(rule_level >= 12) as l12,
                        SUM(rule_level >= 8 AND rule_level < 12) as l8,
                        SUM(rule_level >= 4 AND rule_level < 8) as l4,
                        SUM(rule_level < 4) as l3,
                        COUNT(*) as total
                 FROM alerts
                 WHERE event_time BETWEEN ? AND DATE_ADD(?, INTERVAL 1 DAY)
                 GROUP BY DATE(event_time) ORDER BY ts",
                [$from, $to]
            )->fetchAll();
        }

        return $rows;
    }

    private function agentEvolution(string $from, string $to): array
    {
        $agents = Database::query(
            "SELECT id, name FROM moodle_agents ORDER BY id LIMIT 5"
        )->fetchAll();

        $result = [];
        foreach ($agents as $agent) {
            $rows = Database::query(
                "SELECT DATE(event_time) as ts, COUNT(*) as cnt
                 FROM alerts
                 WHERE agent_id = ? AND event_time BETWEEN ? AND DATE_ADD(?, INTERVAL 1 DAY)
                 GROUP BY DATE(event_time) ORDER BY ts",
                [$agent['id'], $from, $to]
            )->fetchAll();

            $result[] = [
                'agent' => $agent['name'],
                'data'  => $rows,
            ];
        }

        return $result;
    }
}
