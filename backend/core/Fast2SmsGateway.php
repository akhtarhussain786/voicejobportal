<?php
declare(strict_types=1);

namespace App\Core;

class Fast2SmsGateway implements SmsGatewayInterface {
    private string $apiKey;

    public function __construct(string $apiKey) {
        $this->apiKey = $apiKey;
    }

    public function sendOtp(string $mobile, string $otp): bool {
        if (empty($this->apiKey)) {
            error_log("Fast2SMS API key is not configured.");
            return false;
        }

        $fields = [
            'variables_values' => $otp,
            'route'            => 'otp',
            'numbers'          => $mobile,
        ];

        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => "https://www.fast2sms.com/dev/bulkV2",
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => "",
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => "POST",
            CURLOPT_POSTFIELDS => json_encode($fields),
            CURLOPT_HTTPHEADER => [
                "authorization: " . $this->apiKey,
                "accept: */*",
                "cache-control: no-cache",
                "content-type: application/json",
            ],
        ]);

        $response = curl_exec($ch);
        $err = curl_error($ch);
        curl_close($ch);

        if ($err) {
            error_log("Fast2SMS cURL Error: " . $err);
            return false;
        }

        $result = json_decode((string)$response, true);
        return isset($result['return']) && $result['return'] === true;
    }

    public function getName(): string {
        return 'fast2sms';
    }
}
