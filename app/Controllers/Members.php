<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use App\Models\MemberModel;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Config\JWT as JWTConfig;

class Members extends BaseController
{
    // 🔒 Helper: Verify JWT
    private function verifyToken()
    {
        $authHeader = $this->request->getHeaderLine('Authorization');
        if (!$authHeader || strpos($authHeader, 'Bearer ') !== 0) {
            return ['error' => 'Authorization header missing or invalid'];
        }

        $token = substr($authHeader, 7);

        try {
            $decoded = JWT::decode($token, new Key(JWTConfig::$key, JWTConfig::$algorithm));
            return ['decoded' => $decoded];
        } catch (\Exception $e) {
            return ['error' => 'Invalid or expired token'];
        }
    }


public function create()
{
    $rules = [
        'name'     => 'required|min_length[3]',
        'email'    => 'required|valid_email|is_unique[members.email]',
        'password' => 'required|min_length[6]'
    ];

    if (! $this->validate($rules)) {
        
        $errors = $this->validator->getErrors();

  
        $firstError = reset($errors);

        return $this->response->setJSON([
            'status'  => 'error',
            'message' => $firstError ?? 'Validation failed',
            'errors'  => $errors 
        ])->setStatusCode(400);
    }

    $memberModel = new MemberModel();
    $data = $this->request->getJSON(true);
    $data['password'] = password_hash($data['password'], PASSWORD_DEFAULT);

    $data['role'] = 'USER';

    $memberModel->insert($data);

    return $this->response->setJSON([
        'status'  => 'success',
        'message' => 'Member created successfully'
    ])->setStatusCode(201);
}


    // 🟢 Protected: Get Members
    public function index()
    {
        $verify = $this->verifyToken();
        if (isset($verify['error'])) {
            return $this->response->setJSON(['status' => 'error', 'message' => $verify['error']])->setStatusCode(401);
        }
        $decoded = $verify['decoded'];
        if ($decoded->data->role !== 'ADMIN') {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Unauthorized Access'])->setStatusCode(403);
        }
        $memberModel = new MemberModel();
        $members = $memberModel->select('id, name, email, role, created_at')->findAll();
        return $this->response->setJSON($members);
    }

    // 🟢 Protected: Update Member (Admins only)
    public function update($id)
    {
        $verify = $this->verifyToken();
        if (isset($verify['error'])) {
            return $this->response->setJSON([
                'status'  => 'error',
                'message' => $verify['error']
            ])->setStatusCode(401);
        }

        $decoded = $verify['decoded'];
        if ($decoded->data->role !== 'ADMIN') {
            return $this->response->setJSON([
                'status'  => 'error',
                'message' => 'Only admins can update members'
            ])->setStatusCode(403);
        }

        $memberModel = new MemberModel();
        $data = $this->request->getJSON(true);

        $member = $memberModel->find($id);
        if (! $member) {
            return $this->response->setJSON([
                'status'  => 'error',
                'message' => "Member with ID {$id} not found"
            ])->setStatusCode(404);
        }

        if (isset($data['password'])) {
            $data['password'] = password_hash($data['password'], PASSWORD_DEFAULT);
        }

        $memberModel->update($id, $data);

        return $this->response->setJSON([
            'status'  => 'success',
            'message' => 'Member updated successfully'
        ]);
    }

    // 🟢 Protected: Delete Member (Admins only)
    public function delete($id)
    {
        $verify = $this->verifyToken();
        if (isset($verify['error'])) {
            return $this->response->setJSON([
                'status'  => 'error',
                'message' => $verify['error']
            ])->setStatusCode(401);
        }

        $decoded = $verify['decoded'];
        if ($decoded->data->role !== 'ADMIN') {
            return $this->response->setJSON([
                'status'  => 'error',
                'message' => 'Only admins can delete members'
            ])->setStatusCode(403);
        }

        $memberModel = new MemberModel();
        $member = $memberModel->find($id);

        if (! $member) {
            return $this->response->setJSON([
                'status'  => 'error',
                'message' => "Member with ID {$id} not found"
            ])->setStatusCode(404);
        }

        $memberModel->delete($id);

        return $this->response->setJSON([
            'status'  => 'success',
            'message' => 'Member deleted successfully'
        ]);
    }

    // 🟢 Login (Generate JWT with role)
    public function login()
    {
        $memberModel = new MemberModel();
        $data = $this->request->getJSON(true);

        if (!isset($data['email']) || !isset($data['password'])) {
            return $this->response->setJSON([
                'status'  => 'error',
                'message' => 'Email and password are required'
            ])->setStatusCode(400);
        }

        $member = $memberModel->where('email', $data['email'])->first();
        if (!$member || !password_verify($data['password'], $member['password'])) {
            return $this->response->setJSON([
                'status'  => 'error',
                'message' => 'Invalid email or password'
            ])->setStatusCode(401);
        }

        $payload = [
            'iss' => JWTConfig::$issuer,
            'aud' => JWTConfig::$audience,
            'iat' => time(),
            'exp' => time() + JWTConfig::$expiry,
            'data' => [
                'id'    => $member['id'],
                'email' => $member['email'],
                'name'  => $member['name'],
                'role'  => $member['role'] // include role in token
            ]
        ];

        $jwt = JWT::encode($payload, JWTConfig::$key, JWTConfig::$algorithm);

        return $this->response->setJSON([
            'status'  => 'success',
            'message' => 'Login successful',
            'token'   => $jwt
        ]);
    }
 public function profile()
{
    $authHeader = $this->request->getHeaderLine('Authorization');
    if (!$authHeader || strpos($authHeader, 'Bearer ') !== 0) {
        return $this->response->setJSON([
            'error'   => true,
            'message' => 'Authorization header missing or invalid'
        ])->setStatusCode(401);
    }

    $token = substr($authHeader, 7);

    try {
        $decoded = JWT::decode(
            $token,
            new Key(JWTConfig::$key, JWTConfig::$algorithm)
        );

        // Extract user data from token payload
        $userData = [
            'id'    => $decoded->data->id,
            'name'  => $decoded->data->name,
            'email' => $decoded->data->email,
            'role'  => $decoded->data->role
        ];

        // ✅ Return flat user object that matches frontend interface
        return $this->response->setJSON($userData)->setStatusCode(200);

    } catch (\Exception $e) {
        return $this->response->setJSON([
            'error'   => true,
            'message' => 'Invalid or expired token'
        ])->setStatusCode(401);
    }
}


}
