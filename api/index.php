<?php
// ============================================================
// LMSNow - API Entry Point
// ============================================================

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/middleware/response.php';

setCorsHeaders();

try {
    require_once __DIR__ . '/routes/routes.php';
} catch (PDOException $e) {
    error_log('[DB] ' . $e->getMessage());
    errorResponse('Database error', 500);
} catch (Throwable $e) {
    error_log('[APP] ' . $e->getMessage());
    if (APP_ENV === 'development') {
        errorResponse($e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine(), 500);
    }
    errorResponse('Internal server error', 500);
}
