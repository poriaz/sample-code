<?php

/**
 * Excerpt — Thin REST controller for creating a listing (CodeIgniter 4 pattern).
 *
 * Demonstrates: controller delegates validation and persistence to services;
 * category-aware rules; location verification; consistent JSON responses.
 *
 * Not runnable standalone.
 */

namespace App\Controllers;

use App\Traits\JsonResponseTrait;
use CodeIgniter\RESTful\ResourceController;
use Config\Services;

class AdApiController extends ResourceController
{
    use JsonResponseTrait;

    public function store()
    {
        $category = (int) $this->request->getVar('categoryId');
        $rules    = Services::listingValidation()->rulesForCategory($category);

        if (! $this->validate($rules)) {
            return $this->respondValidationErrors();
        }

        if (! Services::listingValidation()->verifyLocation($this->request)) {
            return $this->respondError('Country, state, and city do not match.', 400);
        }

        $data      = Services::listingValidation()->mapRequestToRow($this->request, $this->getUserId());
        $listingId = Services::listingService()->save($data);

        return $this->respondSuccess([
            'message'    => 'Listing saved successfully.',
            'resourceId' => $listingId,
        ]);
    }

    private function getUserId(): int
    {
        $token = json_decode(session()->get('token_data') ?? '', true);

        return (int) ($token['user_id'] ?? 0);
    }
}
