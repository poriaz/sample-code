<?php

/**
 * Excerpt — JWT Bearer authentication filter (CodeIgniter 4 pattern).
 *
 * Demonstrates: Authorization header parsing, token decode, session bridge
 * for downstream controllers, 401 JSON responses on failure.
 *
 * Not runnable standalone.
 */

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Services;
use Exception;

class JwtAuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $header = $request->getHeaderLine('Authorization');
        $token  = null;

        if ($header !== '' && preg_match('/Bearer\s(\S+)/', $header, $matches)) {
            $token = $matches[1];
        }

        if ($token === null || $token === '') {
            return service('response')
                ->setStatusCode(401)
                ->setJSON(['success' => false, 'message' => 'Access denied. Token required.']);
        }

        try {
            $decoded = Services::jwt()->decode($token);
            session()->set('token_data', json_encode($decoded));
        } catch (Exception $ex) {
            return service('response')
                ->setStatusCode(401)
                ->setJSON(['success' => false, 'message' => 'Access denied. Invalid token.']);
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}
