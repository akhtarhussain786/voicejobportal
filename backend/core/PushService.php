<?php
declare(strict_types=1);

namespace App\Core;

use Firebase\JWT\JWT;

/**
 * Firebase Cloud Messaging (HTTP v1) push dispatcher.
 *
 * Fully functional, but inert until credentials are configured: set
 * FCM_PROJECT_ID and FCM_CREDENTIALS_PATH (absolute path to a Firebase
 * service-account JSON) in .env. When unconfigured, send() is a safe no-op
 * so in-app notifications keep working without push.
 *
 * Uses the modern HTTP v1 API (the legacy fcm/send server-key API was shut
 * down by Google in 2024). The OAuth2 bearer token is minted locally with
 * the firebase/php-jwt library and cached until it expires.
 */
class PushService
{
    private const SCOPE = 'https://www.googleapis.com/auth/firebase.messaging';
    private const TOKEN_URI = 'https://oauth2.googleapis.com/token';

    private static function config(): array
    {
        $config = require dirname(__DIR__) . '/config/config.php';
        return $config['push'] ?? [];
    }

    /** True when a project id and a readable service-account file are set. */
    public static function isConfigured(): bool
    {
        $c = self::config();
        $projectId = (string)($c['fcm_project_id'] ?? '');
        $credPath = (string)($c['fcm_credentials'] ?? '');
        return $projectId !== '' && $credPath !== '' && is_readable($credPath);
    }

    /**
     * Dispatch a notification to a list of FCM registration tokens.
     *
     * @param string[] $tokens
     * @return array{enabled:bool,sent:int,failed:int,error?:string}
     */
    public static function send(array $tokens, string $title, string $body, array $data = []): array
    {
        $tokens = array_values(array_filter(array_map('strval', $tokens), static fn($t) => $t !== ''));

        if (!self::isConfigured()) {
            return ['enabled' => false, 'sent' => 0, 'failed' => 0];
        }
        if (empty($tokens)) {
            return ['enabled' => true, 'sent' => 0, 'failed' => 0];
        }

        try {
            $accessToken = self::accessToken();
        } catch (\Throwable $e) {
            return ['enabled' => true, 'sent' => 0, 'failed' => count($tokens), 'error' => $e->getMessage()];
        }

        $projectId = (string)(self::config()['fcm_project_id'] ?? '');
        $endpoint = "https://fcm.googleapis.com/v1/projects/{$projectId}/messages:send";

        // FCM data payload values must be strings.
        $stringData = [];
        foreach ($data as $k => $v) {
            $stringData[(string)$k] = is_scalar($v) ? (string)$v : json_encode($v);
        }

        $sent = 0;
        $failed = 0;
        foreach ($tokens as $token) {
            $message = [
                'message' => [
                    'token' => $token,
                    'notification' => [
                        'title' => $title,
                        'body'  => $body,
                    ],
                ],
            ];
            if (!empty($stringData)) {
                $message['message']['data'] = $stringData;
            }

            [$status] = self::httpPost(
                $endpoint,
                json_encode($message),
                [
                    'Authorization: Bearer ' . $accessToken,
                    'Content-Type: application/json',
                ]
            );

            if ($status >= 200 && $status < 300) {
                $sent++;
            } else {
                $failed++;
            }
        }

        return ['enabled' => true, 'sent' => $sent, 'failed' => $failed];
    }

    /** Mint (and cache) a short-lived OAuth2 access token from the service account. */
    private static function accessToken(): string
    {
        $credPath = (string)(self::config()['fcm_credentials'] ?? '');
        $cacheFile = sys_get_temp_dir() . '/fcm_access_' . md5($credPath) . '.json';

        if (is_readable($cacheFile)) {
            $cached = json_decode((string)file_get_contents($cacheFile), true);
            if (is_array($cached) && ($cached['expires'] ?? 0) > time() + 60 && !empty($cached['token'])) {
                return (string)$cached['token'];
            }
        }

        $raw = file_get_contents($credPath);
        if ($raw === false) {
            throw new \RuntimeException('Unable to read FCM service account file.');
        }
        $sa = json_decode($raw, true);
        if (!is_array($sa) || empty($sa['client_email']) || empty($sa['private_key'])) {
            throw new \RuntimeException('Invalid FCM service account JSON.');
        }

        $now = time();
        $assertion = JWT::encode(
            [
                'iss'   => $sa['client_email'],
                'scope' => self::SCOPE,
                'aud'   => self::TOKEN_URI,
                'iat'   => $now,
                'exp'   => $now + 3600,
            ],
            (string)$sa['private_key'],
            'RS256'
        );

        [$status, $resp] = self::httpPost(
            self::TOKEN_URI,
            http_build_query([
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion'  => $assertion,
            ]),
            ['Content-Type: application/x-www-form-urlencoded']
        );

        $json = json_decode((string)$resp, true);
        if ($status < 200 || $status >= 300 || empty($json['access_token'])) {
            throw new \RuntimeException('FCM token exchange failed (HTTP ' . $status . ').');
        }

        $token = (string)$json['access_token'];
        $expires = $now + (int)($json['expires_in'] ?? 3600);
        @file_put_contents($cacheFile, json_encode(['token' => $token, 'expires' => $expires]));

        return $token;
    }

    /**
     * @return array{0:int,1:string} [httpStatus, responseBody]
     */
    private static function httpPost(string $url, string $body, array $headers): array
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $body,
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 15,
        ]);
        $resp = curl_exec($ch);
        $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        return [$status, $resp === false ? '' : (string)$resp];
    }
}
