<?php

/**
 * Excerpt — JWT login endpoint (CodeIgniter 4 REST pattern).
 *
 * Demonstrates: validation config, password_verify, JWT encode,
 * consistent JSON envelope via JsonResponseTrait.
 *
 * Not runnable standalone.
 */

namespace App\Controllers;

use App\Models\UserModel;
use App\Traits\JsonResponseTrait;
use CodeIgniter\RESTful\ResourceController;
use Config\Services;

class UserAuthController extends ResourceController
{
    use JsonResponseTrait;

    public function login()
    {
        $rules = config('Validation')->userLogin;

        if (! $this->validate($rules)) {
            return $this->respondValidationErrors();
        }

        $userModel = new UserModel();
        $email     = $this->request->getVar('email');
        $password  = $this->request->getVar('password');
        $user      = $userModel->where('email', $email)->first();

        if ($user === null || ! password_verify($password, $user['password'])) {
            return $this->respondError('Invalid username or password.', 401);
        }

        $jwtService = Services::jwt();
        $token      = $jwtService->encode($jwtService->buildPayload($user));

        return $this->respondSuccess(['token' => $token]);
    }
}
