<?php

namespace App\Controllers\Api;

use CodeIgniter\RESTful\ResourceController;

/**
 * Uganda SMS API
 *
 * POST /api/v1/sms/send
 * Header: X-API-Key: <client key>
 * Body (JSON): { "phone": "0772123456" | ["0772123456", "0701234567"], "message": "Hello" }
 */
class SmsController extends ResourceController
{
    protected $format = 'json';

    private const MAX_RECIPIENTS = 100;
    private const MAX_MESSAGE_LENGTH = 918; // 6 SMS parts

    public function __construct()
    {
        helper('sms');
    }

    public function send()
    {
        $input = $this->request->getJSON(true) ?? $this->request->getPost();

        $phones  = $input['phone'] ?? null;
        $message = trim((string) ($input['message'] ?? ''));

        // ---- Validate message ----
        if ($message === '') {
            return $this->failValidationErrors(['message' => 'The message field is required.']);
        }
        if (mb_strlen($message) > self::MAX_MESSAGE_LENGTH) {
            return $this->failValidationErrors([
                'message' => 'Message must not exceed ' . self::MAX_MESSAGE_LENGTH . ' characters.',
            ]);
        }

        // ---- Validate phone(s) ----
        if (empty($phones)) {
            return $this->failValidationErrors(['phone' => 'The phone field is required.']);
        }

        $phones = is_array($phones) ? $phones : [$phones];

        if (count($phones) > self::MAX_RECIPIENTS) {
            return $this->failValidationErrors([
                'phone' => 'A maximum of ' . self::MAX_RECIPIENTS . ' numbers is allowed per request.',
            ]);
        }

        $valid   = [];
        $invalid = [];
        foreach ($phones as $p) {
            $n = normalize_ug_number((string) $p);
            $n ? $valid[] = $n : $invalid[] = $p;
        }

        if ($invalid) {
            return $this->failValidationErrors([
                'phone' => 'Invalid Ugandan mobile number(s): ' . implode(', ', $invalid),
            ]);
        }

        $valid = array_values(array_unique($valid));

        // ---- Send ----
        $result = send_egosms($valid, $message);

        if (!$result['success']) {
            return $this->respond([
                'status'  => 'error',
                'message' => $result['error'],
                'gateway' => $result['gateway_response'],
            ], 502);
        }

        return $this->respond([
            'status'     => 'success',
            'message'    => 'SMS submitted successfully',
            'recipients' => $valid,
            'gateway'    => $result['gateway_response'],
        ], 200);
    }
}
