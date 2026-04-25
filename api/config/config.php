<?php
// ============================================================
// LMSNow - Application Configuration
// ============================================================

define('APP_NAME',    'LMSNow - Gestión de Incidentes Moodle');
define('APP_VERSION', '1.0.0');
define('APP_ENV',     getenv('APP_ENV') ?: 'development');
define('BASE_URL',    getenv('BASE_URL') ?: 'http://localhost:8080/lmsnow');

// JWT
define('JWT_SECRET',      getenv('JWT_SECRET') ?: 'lmsnow_super_secret_key_change_in_production_2024!');
define('JWT_ISSUER',      'lmsnow');
define('JWT_AUDIENCE',    'lmsnow-api');
define('JWT_TTL',         3600);     // 1 hour
define('JWT_REFRESH_TTL', 86400);    // 24 hours

// CORS
define('CORS_ORIGINS', [
    'http://localhost:8080',
    'http://localhost:8080',
    'http://127.0.0.1',
    BASE_URL,
]);

// Pagination
define('DEFAULT_PAGE_SIZE', 25);
define('MAX_PAGE_SIZE',     100);

// Wazuh
define('WAZUH_API_URL',  getenv('WAZUH_API_URL')  ?: 'https://localhost:55000');
define('WAZUH_API_USER', getenv('WAZUH_API_USER') ?: 'wazuh-wui');
define('WAZUH_API_PASS', getenv('WAZUH_API_PASS') ?: '');

// Timezone
date_default_timezone_set('Europe/Madrid');

// Error reporting (disable in production)
if (APP_ENV === 'development') {
    error_reporting(E_ALL);
    ini_set('display_errors', 0);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}
