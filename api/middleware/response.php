<?php
// ============================================================
// LMSNow - Response Helper
// ============================================================

function jsonResponse(mixed $data, int $code = 200): never
{
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function successResponse(mixed $data, string $message = 'OK', int $code = 200): never
{
    jsonResponse(['success' => true, 'message' => $message, 'data' => $data], $code);
}

function errorResponse(string $message, int $code = 400, array $errors = []): never
{
    $body = ['success' => false, 'message' => $message];
    if ($errors) $body['errors'] = $errors;
    jsonResponse($body, $code);
}

function paginatedResponse(array $items, int $total, int $page, int $perPage): never
{
    jsonResponse([
        'success'    => true,
        'data'       => $items,
        'pagination' => [
            'total'       => $total,
            'page'        => $page,
            'per_page'    => $perPage,
            'total_pages' => (int)ceil($total / $perPage),
        ],
    ]);
}

function setCorsHeaders(): void
{
    $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
    if (in_array($origin, CORS_ORIGINS, true)) {
        header("Access-Control-Allow-Origin: $origin");
    } else {
        header('Access-Control-Allow-Origin: *');
    }
    header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');
    header('Access-Control-Allow-Credentials: true');
    header('Content-Type: application/json; charset=utf-8');

    if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
        http_response_code(204);
        exit;
    }
}
