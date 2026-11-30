<?php
declare(strict_types=1);

namespace App\Core;

class SmsService {
    public static function create(?string $gatewayType = null): SmsGatewayInterface {
        $config = require dirname(__DIR__) . '/config/config.php';
        $gateway = $gatewayType ?: ($config['sms']['gateway'] ?? 'mock');

        return match ($gateway) {
            'fast2sms' => new Fast2SmsGateway($config['sms']['fast2sms_api_key'] ?? ''),
            default => new MockSmsGateway(),
        };
    }
}
