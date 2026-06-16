<?php

/**
 * Reusable JSON response envelope for REST API controllers.
 *
 * Demonstrates: consistent success/error shape, validation error passthrough,
 * CSRF hash rotation for hybrid web-AJAX endpoints.
 */

namespace App\Traits;

use CodeIgniter\HTTP\ResponseInterface;

trait JsonResponseTrait
{
    protected function respondSuccess(array $payload = [], int $status = 200): ResponseInterface
    {
        return $this->response
            ->setStatusCode($status)
            ->setJSON(array_merge(['success' => true], $payload));
    }

    protected function respondError(string $message, int $status = 400, array $errors = []): ResponseInterface
    {
        $body = ['success' => false, 'message' => $message];

        if ($errors !== []) {
            $body['errors'] = $errors;
        }

        return $this->response->setStatusCode($status)->setJSON($body);
    }

    protected function respondSuccessWithCsrf(array $payload = [], int $status = 200): ResponseInterface
    {
        return $this->respondSuccess(array_merge($payload, [
            'csrf' => csrf_hash(),
        ]), $status);
    }

    protected function respondValidationErrors(): ResponseInterface
    {
        return $this->respondError('Validation failed.', 400, $this->validator->getErrors());
    }
}
