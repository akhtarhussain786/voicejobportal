<?php
declare(strict_types=1);

namespace App\Core;

use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Firebase\JWT\ExpiredException;
use Firebase\JWT\SignatureInvalidException;
use Firebase\JWT\BeforeValidException;
use Exception;

class JWTHandler {
    private static function getConfig(): array {
        $appConfig = require dirname(__DIR__) . '/config/config.php';
        return $appConfig['jwt'] ?? [
            'secret' => 'VoiceJobPortalStage1SuperSecretKey2026ChangeInProduction!',
            'algorithm' => 'HS256',
            'expiry' => 604800,
            'issuer' => 'voicejobportal.in',
        ];
    }

    public static function generateToken(array $customClaims): string {
        $config = self::getConfig();
        $now = time();

        $payload = array_merge([
            'iss' => $config['issuer'] ?? 'voicejobportal.in',
            'aud' => $config['issuer'] ?? 'voicejobportal.in',
            'iat' => $now,
            'nbf' => $now,
            'exp' => $now + (int)($config['expiry'] ?? 604800),
        ], $customClaims);

        return JWT::encode($payload, $config['secret'], $config['algorithm'] ?? 'HS256');
    }

    public static function generateUserToken(int $userId, string $mobile, string $role): string {
        return self::generateToken([
            'sub'    => $userId,
            'mobile' => $mobile,
            'role'   => $role,
        ]);
    }

    public static function decodeToken(string $token): ?array {
        $config = self::getConfig();

        try {
            $decoded = JWT::decode($token, new Key($config['secret'], $config['algorithm'] ?? 'HS256'));
            $payload = (array)$decoded;

            // Verify the issuer claim matches this application (defence in depth
            // on top of signature/expiry checks performed by the JWT library).
            $expectedIssuer = $config['issuer'] ?? 'voicejobportal.in';
            if (isset($payload['iss']) && $payload['iss'] !== $expectedIssuer) {
                throw new Exception("Token issuer mismatch.", 401);
            }

            return $payload;
        } catch (ExpiredException $e) {
            throw new Exception("Authentication token has expired. Please log in again.", 401, $e);
        } catch (SignatureInvalidException $e) {
            throw new Exception("Invalid token signature.", 401, $e);
        } catch (BeforeValidException $e) {
            throw new Exception("Token is not valid yet.", 401, $e);
        } catch (Exception $e) {
            throw new Exception("Invalid authentication token: " . $e->getMessage(), 401, $e);
        }
    }
}
