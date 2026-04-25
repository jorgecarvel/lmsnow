<?php
// ============================================================
// LMSNow - Router
// ============================================================

require_once __DIR__ . '/../controllers/AuthController.php';
require_once __DIR__ . '/../controllers/DashboardController.php';
require_once __DIR__ . '/../controllers/IncidentController.php';
require_once __DIR__ . '/../controllers/AlertController.php';
require_once __DIR__ . '/../controllers/MoodleController.php';

function route(string $method, string $pattern, callable $handler): bool
{
    $uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    // Strip base path
    $base = parse_url(BASE_URL, PHP_URL_PATH) . '/api';
    $uri  = substr($uri, strlen($base));
    if ($uri === false) $uri = '/';

    // Convert :param to named regex groups
    $regex = preg_replace('/:([a-zA-Z_]+)/', '(?P<$1>[^/]+)', $pattern);
    $regex = "#^$regex$#";

    if ($_SERVER['REQUEST_METHOD'] !== strtoupper($method)) return false;
    if (!preg_match($regex, $uri, $matches)) return false;

    // Extract named params
    $params = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);
    call_user_func_array($handler, array_values($params));
    return true;
}

$auth      = new AuthController();
$dashboard = new DashboardController();
$incidents = new IncidentController();
$alerts    = new AlertController();
$moodle    = new MoodleController();

// Auth
route('POST', '/auth/login',           [$auth, 'login']);
route('POST', '/auth/logout',          [$auth, 'logout']);
route('GET',  '/auth/me',              [$auth, 'me']);
route('POST', '/auth/change-password', [$auth, 'changePassword']);

// Dashboard
route('GET', '/dashboard/stats', [$dashboard, 'stats']);

// Incidents  (static routes first, :id patterns after)
route('GET',    '/incidents',                      [$incidents, 'index']);
route('POST',   '/incidents',                      [$incidents, 'store']);
route('POST',   '/incidents/knn-classify-all',     [$incidents, 'classifyAll']);
route('GET',    '/incidents/:id',                  fn($id) => $incidents->show((int)$id));
route('PUT',    '/incidents/:id',                  fn($id) => $incidents->update((int)$id));
route('DELETE', '/incidents/:id',                  fn($id) => $incidents->destroy((int)$id));
route('POST',   '/incidents/:id/comments',         fn($id) => $incidents->addComment((int)$id));
route('POST',   '/incidents/:id/knn-classify',     fn($id) => $incidents->classify((int)$id));
route('POST',   '/incidents/:id/knn-validate',     fn($id) => $incidents->validateCategory((int)$id));

// Alerts
route('GET',  '/alerts',              [$alerts, 'index']);
route('POST', '/alerts/ingest',       [$alerts, 'ingest']);
route('POST', '/alerts/:id/escalate', fn($id) => $alerts->escalate((int)$id));

// Moodle
route('GET',  '/moodle/agents',                [$moodle, 'agents']);
route('POST', '/moodle/agents',                [$moodle, 'storeAgent']);
route('GET',  '/moodle/agents/:id/test',       fn($id) => $moodle->testAgent((int)$id));
route('GET',  '/moodle/agents/:id/logs',       fn($id) => $moodle->pullLogs((int)$id));
route('POST', '/moodle/webhook',               [$moodle, 'webhook']);
route('GET',  '/moodle/events',                [$moodle, 'events']);

// 404
errorResponse('Route not found', 404);
