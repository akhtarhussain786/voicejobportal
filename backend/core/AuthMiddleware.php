<?php
declare(strict_types=1);

namespace App\Core;

use Exception;

class AuthMiddleware {
    /**
     * Authenticate the request via JWT Bearer token and optionally enforce role
     *
     * @param Request $request
     * @param array $allowedRoles Array of allowed roles or empty for any authenticated user
     * @return array The authenticated user record
     * @throws Exception
     */
    public static function authenticate(Request $request, array $allowedRoles = []): array {
        $token = $request->bearerToken();
        if (!$token) {
            throw new Exception("Authorization token is missing. Please provide 'Authorization: Bearer <token>' header.", 401);
        }

        $decoded = JWTHandler::decodeToken($token);
        if (!$decoded || !isset($decoded['sub'])) {
            throw new Exception("Invalid token payload.", 401);
        }

        $userId = (int)$decoded['sub'];
        $user = Database::fetchOne("SELECT id, mobile, role, status, created_at FROM users WHERE id = :id LIMIT 1", [
            ':id' => $userId
        ]);

        if (!$user) {
            throw new Exception("User not found or account no longer exists.", 401);
        }

        if ($user['status'] !== 'active') {
            throw new Exception("User account is " . $user['status'] . ". Access denied.", 403);
        }

        if (!empty($allowedRoles) && !in_array($user['role'], $allowedRoles, true)) {
            throw new Exception("Access denied. Insufficient permissions for role '{$user['role']}'.", 403);
        }

        $request->setUser($user);
        return $user;
    }
}
