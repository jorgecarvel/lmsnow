<?php
// ============================================================
// LMSNow - Auth Controller
// ============================================================

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../middleware/JWT.php';
require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../middleware/response.php';

class AuthController
{
    public function login(): never
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            errorResponse('Method not allowed', 405);
        }

        $body = json_decode(file_get_contents('php://input'), true) ?? [];
        $username = trim($body['username'] ?? '');
        $password = $body['password'] ?? '';

        if (!$username || !$password) {
            errorResponse('Username and password are required');
        }

        $user = Database::query(
            'SELECT * FROM users WHERE (username = ? OR email = ?) AND is_active = 1 LIMIT 1',
            [$username, $username]
        )->fetch();

        if (!$user || !password_verify($password, $user['password'])) {
            // Audit failed login
            $this->audit(null, 'login_failed', 'user', null, ['username' => $username]);
            errorResponse('Invalid credentials', 401);
        }

        $token = Auth::generateToken($user);

        // Update last login
        Database::query('UPDATE users SET last_login = NOW() WHERE id = ?', [$user['id']]);

        $this->audit($user['id'], 'login', 'user', $user['id']);

        successResponse([
            'token'      => $token,
            'expires_in' => JWT_TTL,
            'user'       => [
                'id'        => $user['id'],
                'username'  => $user['username'],
                'full_name' => $user['full_name'],
                'email'     => $user['email'],
                'role'      => $user['role'],
            ],
        ], 'Login successful');
    }

    public function logout(): never
    {
        $payload = Auth::requireAuth();

        $token = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
        if (str_starts_with($token, 'Bearer ')) {
            Auth::revokeToken(substr($token, 7));
        }

        $this->audit($payload['sub'], 'logout', 'user', $payload['sub']);
        successResponse(null, 'Logged out successfully');
    }

    public function me(): never
    {
        $payload = Auth::requireAuth();

        $user = Database::query(
            'SELECT id, username, email, full_name, role, last_login, created_at FROM users WHERE id = ?',
            [$payload['sub']]
        )->fetch();

        if (!$user) errorResponse('User not found', 404);
        successResponse($user);
    }

    public function changePassword(): never
    {
        $payload = Auth::requireAuth();
        $body    = json_decode(file_get_contents('php://input'), true) ?? [];
        $current = $body['current_password'] ?? '';
        $new     = $body['new_password'] ?? '';

        if (!$current || !$new) {
            errorResponse('current_password and new_password are required');
        }

        if (strlen($new) < 8) {
            errorResponse('New password must be at least 8 characters');
        }

        $user = Database::query('SELECT * FROM users WHERE id = ?', [$payload['sub']])->fetch();
        if (!$user || !password_verify($current, $user['password'])) {
            errorResponse('Current password is incorrect', 401);
        }

        $hash = password_hash($new, PASSWORD_BCRYPT, ['cost' => 12]);
        Database::query('UPDATE users SET password = ? WHERE id = ?', [$hash, $payload['sub']]);

        $this->audit($payload['sub'], 'password_changed', 'user', $payload['sub']);
        successResponse(null, 'Password changed successfully');
    }

    private function audit(?int $userId, string $action, string $entity, ?int $entityId, array $details = []): void
    {
        Database::query(
            'INSERT INTO audit_log (user_id, action, entity, entity_id, ip_address, details) VALUES (?,?,?,?,?,?)',
            [
                $userId,
                $action,
                $entity,
                $entityId,
                $_SERVER['REMOTE_ADDR'] ?? null,
                $details ? json_encode($details) : null,
            ]
        );
    }
}
