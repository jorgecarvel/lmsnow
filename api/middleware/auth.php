<?php
// ============================================================
// LMSNow - Authentication Middleware
// ============================================================

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/JWT.php';

class Auth
{
    public static function requireAuth(?string $role = null): array
    {
        $token = self::extractToken();
        if (!$token) {
            self::unauthorized('No token provided');
        }

        try {
            $payload = JWT::decode($token);
        } catch (RuntimeException $e) {
            self::unauthorized($e->getMessage());
        }

        // Check blacklist
        if (self::isBlacklisted($payload['jti'] ?? '')) {
            self::unauthorized('Token revoked');
        }

        // Role check
        if ($role && !self::hasRole($payload['role'] ?? '', $role)) {
            self::forbidden('Insufficient permissions');
        }

        return $payload;
    }

    public static function generateToken(array $user): string
    {
        $jti = bin2hex(random_bytes(16));
        return JWT::encode([
            'iss'   => JWT_ISSUER,
            'aud'   => JWT_AUDIENCE,
            'iat'   => time(),
            'exp'   => time() + JWT_TTL,
            'jti'   => $jti,
            'sub'   => $user['id'],
            'email' => $user['email'],
            'role'  => $user['role'],
            'name'  => $user['full_name'],
        ]);
    }

    public static function revokeToken(string $token): void
    {
        try {
            $payload = JWT::decode($token);
            $jti     = $payload['jti'] ?? '';
            $exp     = $payload['exp'] ?? time() + JWT_TTL;
            if ($jti) {
                Database::query(
                    'INSERT IGNORE INTO token_blacklist (jti, expires_at) VALUES (?, FROM_UNIXTIME(?))',
                    [$jti, $exp]
                );
            }
        } catch (RuntimeException) {
            // already invalid
        }
    }

    private static function extractToken(): ?string
    {
        $h = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
        if (preg_match('/^Bearer\s+(.+)$/i', $h, $m)) {
            return $m[1];
        }
        // Fallback: query string (for EventSource / WebSocket)
        return $_GET['token'] ?? null;
    }

    private static function isBlacklisted(string $jti): bool
    {
        if (!$jti) return false;
        $row = Database::query('SELECT id FROM token_blacklist WHERE jti = ?', [$jti])->fetch();
        return (bool)$row;
    }

    private static function hasRole(string $userRole, string $required): bool
    {
        $hierarchy = ['viewer' => 1, 'analyst' => 2, 'admin' => 3];
        return ($hierarchy[$userRole] ?? 0) >= ($hierarchy[$required] ?? 999);
    }

    private static function unauthorized(string $msg): never
    {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => $msg]);
        exit;
    }

    private static function forbidden(string $msg): never
    {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => $msg]);
        exit;
    }
}
