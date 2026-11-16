<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Services;

/**
 * Checks the X-API-Key header against SMS_API_KEYS in .env
 * (comma-separated, one key per client):
 *
 *   SMS_API_KEYS = key_for_client_a,key_for_client_b
 */
class ApiKeyFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $provided = $request->getHeaderLine('X-API-Key');

        $allowed = array_filter(array_map('trim', explode(',', (string) env('SMS_API_KEYS', ''))));

        foreach ($allowed as $key) {
            if ($provided !== '' && hash_equals($key, $provided)) {
                return; // authorised
            }
        }

        return Services::response()
            ->setStatusCode(401)
            ->setJSON(['status' => 'error', 'message' => 'Unauthorized: missing or invalid API key']);
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        // nothing
    }
}
