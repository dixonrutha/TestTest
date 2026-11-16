<?php

/*
|--------------------------------------------------------------------------
| SMS Helper (Uganda / EgoSMS)
|--------------------------------------------------------------------------
| Credentials are read from .env — never hard-code them here.
|
|   EGOSMS_USERNAME = your_username
|   EGOSMS_PASSWORD = your_password_or_api_key
|   EGOSMS_SENDER_ID = Ecowater
*/

if (!function_exists('normalize_ug_number')) {
    /**
     * Normalises a Ugandan mobile number to 2567XXXXXXXX.
     * Accepts: 07XXXXXXXX, 7XXXXXXXX, 2567XXXXXXXX, +256 7XX XXX XXX
     * Returns null if the number is not a valid Ugandan mobile number.
     */
    function normalize_ug_number(string $phone): ?string
    {
        $n = preg_replace('/[^0-9]/', '', $phone);

        if (strlen($n) === 10 && $n[0] === '0') {
            $n = '256' . substr($n, 1);
        } elseif (strlen($n) === 9) {
            $n = '256' . $n;
        }

        return preg_match('/^2567\d{8}$/', $n) ? $n : null;
    }
}

if (!function_exists('send_egosms')) {
    /**
     * Sends one message to one or many Ugandan numbers through EgoSMS.
     *
     * @param string|string[] $to       Already-normalised number(s) (2567XXXXXXXX)
     * @param string          $message
     * @param string|null     $senderId Optional override of EGOSMS_SENDER_ID
     *
     * @return array ['success' => bool, 'gateway_response' => array|null, 'error' => string|null]
     */
    function send_egosms($to, string $message, ?string $senderId = null): array
    {
        $client = \Config\Services::curlrequest();
        $db     = \Config\Database::connect();

        $url      = env('EGOSMS_URL', 'https://comms.egosms.co/api/v1/json/');
        $username = env('EGOSMS_USERNAME');
        $password = env('EGOSMS_PASSWORD');
        $senderId = $senderId ?: env('EGOSMS_SENDER_ID', 'Ecowater');

        if (empty($username) || empty($password)) {
            return ['success' => false, 'gateway_response' => null, 'error' => 'SMS gateway is not configured'];
        }

        $numbers = is_array($to) ? $to : [$to];

        $msgdata = [];
        foreach ($numbers as $number) {
            $msgdata[] = [
                'number'   => $number,
                'message'  => $message,
                'senderid' => $senderId,
                'priority' => '0',
            ];
        }

        $payload = [
            'method'   => 'SendSms',
            'userdata' => ['username' => $username, 'password' => $password],
            'msgdata'  => $msgdata,
        ];

        // Copy for logging with the password removed
        $logPayload = $payload;
        $logPayload['userdata']['password'] = '***';

        try {
            $response = $client->post($url, [
                'headers'     => ['Content-Type' => 'application/json'],
                'body'        => json_encode($payload),
                'timeout'     => 30,
                'http_errors' => false,
            ]);

            $responseData = json_decode($response->getBody(), true);

            $db->table('eco_test')->insert([
                'data' => json_encode([
                    'gateway'         => 'EgoSMS',
                    'request_payload' => $logPayload,
                    'response'        => $responseData,
                ], JSON_PRETTY_PRINT),
            ]);

            $ok = is_array($responseData)
                && strtoupper($responseData['Status'] ?? '') === 'OK';

            return [
                'success'          => $ok,
                'gateway_response' => $responseData,
                'error'            => $ok ? null : ($responseData['Message'] ?? 'Gateway rejected the request'),
            ];
        } catch (\Throwable $e) {
            log_message('error', 'EgoSMS Error: ' . $e->getMessage());

            $db->table('eco_test')->insert([
                'data' => json_encode([
                    'gateway'         => 'EgoSMS',
                    'request_payload' => $logPayload,
                    'error'           => $e->getMessage(),
                ], JSON_PRETTY_PRINT),
            ]);

            return ['success' => false, 'gateway_response' => null, 'error' => 'Could not reach SMS gateway'];
        }
    }
}
