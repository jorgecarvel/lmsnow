<?php
// ============================================================
// LMSNow - Incident Controller (CRUD)
// ============================================================

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../middleware/response.php';

class IncidentController
{
    public function index(): never
    {
        $payload = Auth::requireAuth();

        $page    = max(1, (int)($_GET['page'] ?? 1));
        $perPage = min(MAX_PAGE_SIZE, max(1, (int)($_GET['per_page'] ?? DEFAULT_PAGE_SIZE)));
        $offset  = ($page - 1) * $perPage;

        $where  = ['1=1'];
        $params = [];

        if ($s = $_GET['status'] ?? '') {
            $where[] = 'i.status = ?'; $params[] = $s;
        }
        if ($sv = $_GET['severity'] ?? '') {
            $where[] = 'i.severity = ?'; $params[] = $sv;
        }
        if ($a = $_GET['agent_id'] ?? '') {
            $where[] = 'i.agent_id = ?'; $params[] = (int)$a;
        }
        if ($q = $_GET['q'] ?? '') {
            $where[] = '(i.title LIKE ? OR i.description LIKE ?)';
            $params[] = "%$q%"; $params[] = "%$q%";
        }
        if ($from = $_GET['from'] ?? '') {
            $where[] = 'i.created_at >= ?'; $params[] = $from;
        }
        if ($to = $_GET['to'] ?? '') {
            $where[] = 'i.created_at <= ?'; $params[] = $to;
        }
        $validKnn = ['unclassified', 'confirmed', 'reclassified'];
        if (($ks = $_GET['knn_status'] ?? '') && in_array($ks, $validKnn, true)) {
            $where[] = 'i.knn_status = ?'; $params[] = $ks;
        }

        $whereStr = implode(' AND ', $where);

        $total = Database::query(
            "SELECT COUNT(*) FROM incidents i WHERE $whereStr", $params
        )->fetchColumn();

        $rows = Database::query(
            "SELECT i.*,
                    u1.full_name as assigned_name,
                    u2.full_name as creator_name,
                    ma.name as agent_name
             FROM incidents i
             LEFT JOIN users u1 ON u1.id = i.assigned_to
             LEFT JOIN users u2 ON u2.id = i.created_by
             LEFT JOIN moodle_agents ma ON ma.id = i.agent_id
             WHERE $whereStr
             ORDER BY i.created_at DESC
             LIMIT $perPage OFFSET $offset",
            $params
        )->fetchAll();

        paginatedResponse($rows, (int)$total, $page, $perPage);
    }

    public function show(int $id): never
    {
        Auth::requireAuth();

        $incident = Database::query(
            "SELECT i.*,
                    u1.full_name as assigned_name,
                    u2.full_name as creator_name,
                    ma.name as agent_name, ma.url as agent_url, ma.os_type
             FROM incidents i
             LEFT JOIN users u1 ON u1.id = i.assigned_to
             LEFT JOIN users u2 ON u2.id = i.created_by
             LEFT JOIN moodle_agents ma ON ma.id = i.agent_id
             WHERE i.id = ?",
            [$id]
        )->fetch();

        if (!$incident) errorResponse('Incident not found', 404);

        // Load comments
        $comments = Database::query(
            "SELECT ic.*, u.full_name, u.username
             FROM incident_comments ic
             JOIN users u ON u.id = ic.user_id
             WHERE ic.incident_id = ?
             ORDER BY ic.created_at ASC",
            [$id]
        )->fetchAll();

        // Load related alerts
        $alerts = Database::query(
            "SELECT * FROM alerts WHERE incident_id = ? ORDER BY event_time DESC LIMIT 20",
            [$id]
        )->fetchAll();

        $incident['comments'] = $comments;
        $incident['alerts']   = $alerts;

        successResponse($incident);
    }

    public function store(): never
    {
        $payload = Auth::requireAuth('analyst');
        $body    = json_decode(file_get_contents('php://input'), true) ?? [];

        $errors = $this->validate($body);
        if ($errors) errorResponse('Validation failed', 422, $errors);

        $db = Database::getInstance();
        $db->prepare(
            "INSERT INTO incidents
             (title, description, severity, status, category, agent_id, assigned_to, created_by, source, rule_id, mitre_tactic, mitre_technique, raw_log)
             VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)"
        )->execute([
            $body['title'],
            $body['description'] ?? null,
            $body['severity']    ?? 'medium',
            $body['status']      ?? 'open',
            $body['category']    ?? null,
            $body['agent_id']    ? (int)$body['agent_id'] : null,
            $body['assigned_to'] ? (int)$body['assigned_to'] : null,
            $payload['sub'],
            $body['source']          ?? 'manual',
            $body['rule_id']         ?? null,
            $body['mitre_tactic']    ?? null,
            $body['mitre_technique'] ?? null,
            $body['raw_log']         ?? null,
        ]);

        $id = (int)$db->lastInsertId();
        $this->audit($payload['sub'], 'incident_created', 'incident', $id);

        $incident = Database::query('SELECT * FROM incidents WHERE id = ?', [$id])->fetch();
        successResponse($incident, 'Incident created', 201);
    }

    public function update(int $id): never
    {
        $payload  = Auth::requireAuth('analyst');
        $body     = json_decode(file_get_contents('php://input'), true) ?? [];
        $incident = Database::query('SELECT * FROM incidents WHERE id = ?', [$id])->fetch();

        if (!$incident) errorResponse('Incident not found', 404);

        $fields = [];
        $params = [];

        $allowed = ['title','description','severity','status','category','agent_id','assigned_to','source','rule_id','mitre_tactic','mitre_technique','raw_log'];
        foreach ($allowed as $f) {
            if (array_key_exists($f, $body)) {
                $fields[] = "$f = ?";
                $params[] = $body[$f] ?: null;
            }
        }

        // Auto-set resolved_at
        if (isset($body['status']) && in_array($body['status'], ['resolved','closed'], true)) {
            $fields[] = 'resolved_at = NOW()';
        }

        if (!$fields) errorResponse('No fields to update');

        $params[] = $id;
        Database::query("UPDATE incidents SET " . implode(', ', $fields) . " WHERE id = ?", $params);
        $this->audit($payload['sub'], 'incident_updated', 'incident', $id, $body);

        successResponse(Database::query('SELECT * FROM incidents WHERE id = ?', [$id])->fetch(), 'Incident updated');
    }

    public function destroy(int $id): never
    {
        $payload = Auth::requireAuth('admin');
        $row     = Database::query('SELECT id FROM incidents WHERE id = ?', [$id])->fetch();
        if (!$row) errorResponse('Incident not found', 404);

        Database::query('DELETE FROM incidents WHERE id = ?', [$id]);
        $this->audit($payload['sub'], 'incident_deleted', 'incident', $id);
        successResponse(null, 'Incident deleted');
    }

    public function addComment(int $id): never
    {
        $payload = Auth::requireAuth();
        $body    = json_decode(file_get_contents('php://input'), true) ?? [];
        $comment = trim($body['comment'] ?? '');

        if (!$comment) errorResponse('Comment text is required');
        $row = Database::query('SELECT id FROM incidents WHERE id = ?', [$id])->fetch();
        if (!$row) errorResponse('Incident not found', 404);

        Database::query(
            'INSERT INTO incident_comments (incident_id, user_id, comment) VALUES (?,?,?)',
            [$id, $payload['sub'], $comment]
        );

        successResponse(null, 'Comment added', 201);
    }

    // ---- KNN: classify one incident ------------------------------

    public function classify(int $id): never
    {
        $payload  = Auth::requireAuth('analyst');
        $incident = Database::query(
            'SELECT id, title, description, severity, source, mitre_technique, category
             FROM incidents WHERE id = ?',
            [$id]
        )->fetch();

        if (!$incident) errorResponse('Incident not found', 404);

        require_once __DIR__ . '/../services/KnnClassifier.php';
        $knn    = new KnnClassifier();
        $result = $knn->classify($incident);

        if ($result['category'] === null) {
            errorResponse(
                'Not enough labelled training data. Add a category to at least one incident first.',
                422,
                ['training_size' => $result['training_size']]
            );
        }

        Database::query(
            'UPDATE incidents SET knn_predicted_category = ?, knn_confidence = ? WHERE id = ?',
            [$result['category'], $result['confidence'], $id]
        );

        $this->audit($payload['sub'], 'knn_classified', 'incident', $id, [
            'predicted' => $result['category'],
            'confidence' => $result['confidence'],
        ]);

        successResponse(array_merge($result, ['incident_id' => $id]), 'KNN classification complete');
    }

    // ---- KNN: classify all unclassified incidents ----------------

    public function classifyAll(): never
    {
        $payload = Auth::requireAuth('analyst');

        require_once __DIR__ . '/../services/KnnClassifier.php';
        $knn = new KnnClassifier();

        if ($knn->getTrainingCount() === 0) {
            errorResponse(
                'No labelled training data. Assign a category to at least one incident first.',
                422
            );
        }

        $force     = (bool)(json_decode(file_get_contents('php://input'), true)['force'] ?? false);
        $whereClip = $force ? '1=1' : 'knn_predicted_category IS NULL';

        $incidents = Database::query(
            "SELECT id, title, description, severity, source, mitre_technique, category
             FROM incidents WHERE $whereClip"
        )->fetchAll();

        $classified = 0;
        foreach ($incidents as $inc) {
            $result = $knn->classify($inc);
            if ($result['category'] === null) continue;

            Database::query(
                'UPDATE incidents SET knn_predicted_category = ?, knn_confidence = ? WHERE id = ?',
                [$result['category'], $result['confidence'], $inc['id']]
            );
            $classified++;
        }

        $this->audit($payload['sub'], 'knn_classify_all', 'incident', 0, [
            'classified' => $classified, 'total' => count($incidents),
        ]);

        successResponse(
            ['classified' => $classified, 'total' => count($incidents),
             'training_size' => $knn->getTrainingCount()],
            "Classified $classified of " . count($incidents) . " incidents"
        );
    }

    // ---- KNN: human validation (confirm or reclassify) -----------

    public function validateCategory(int $id): never
    {
        $payload  = Auth::requireAuth('analyst');
        $body     = json_decode(file_get_contents('php://input'), true) ?? [];
        $incident = Database::query(
            'SELECT id, knn_predicted_category FROM incidents WHERE id = ?', [$id]
        )->fetch();

        if (!$incident) errorResponse('Incident not found', 404);

        $action   = ($body['action'] ?? 'confirm') === 'reclassify' ? 'reclassify' : 'confirm';
        $category = trim($body['category'] ?? $incident['knn_predicted_category'] ?? '');

        if ($category === '') errorResponse('category is required');

        $knnStatus = $action === 'reclassify' ? 'reclassified' : 'confirmed';

        Database::query(
            'UPDATE incidents
             SET category = ?, knn_status = ?, knn_validated_by = ?, knn_validated_at = NOW()
             WHERE id = ?',
            [$category, $knnStatus, $payload['sub'], $id]
        );

        $this->audit($payload['sub'], 'knn_validated', 'incident', $id, [
            'action' => $action, 'category' => $category,
        ]);

        successResponse(
            ['id' => $id, 'category' => $category, 'knn_status' => $knnStatus],
            'Category validated'
        );
    }

    // ---- internal validation -------------------------------------

    private function validate(array $body): array
    {
        $errors = [];
        if (empty($body['title'])) $errors['title'] = 'Title is required';
        if (strlen($body['title'] ?? '') > 255) $errors['title'] = 'Title too long';
        $validSev = ['critical','high','medium','low','info'];
        if (isset($body['severity']) && !in_array($body['severity'], $validSev, true)) {
            $errors['severity'] = 'Invalid severity';
        }
        return $errors;
    }

    private function audit(int $userId, string $action, string $entity, int $entityId, array $details = []): void
    {
        Database::query(
            'INSERT INTO audit_log (user_id, action, entity, entity_id, ip_address, details) VALUES (?,?,?,?,?,?)',
            [$userId, $action, $entity, $entityId, $_SERVER['REMOTE_ADDR'] ?? null, $details ? json_encode($details) : null]
        );
    }
}
