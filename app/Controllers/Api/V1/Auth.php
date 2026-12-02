<?php

namespace App\Controllers\Api\V1;

use App\Controllers\BaseController;

class Auth extends BaseController
{
    public function token()
    {
        $email = strtolower(trim((string) $this->request->getPost('email')));
        $password = (string) $this->request->getPost('password');
        $auth = auth('session');
        if (! $auth->attempt(['email' => $email, 'password' => $password])) {
            return $this->response->setStatusCode(401)->setJSON(['error' => 'Invalid email or password.']);
        }
        $user = $auth->user();
        if (! $user) {
            return $this->response->setStatusCode(401)->setJSON(['error' => 'Authentication failed.']);
        }

        $token = $user->generateAccessToken('API', ['api']);
        return $this->response->setJSON([
            'token' => $token->raw_token,
            'token_type' => 'Bearer',
            'expires_at' => $token->expires,
        ]);
    }

    public function printToken()
    {
        $email    = strtolower(trim((string) $this->request->getPost('email')));
        $password = (string) $this->request->getPost('password');
        $auth     = auth('session');

        if (! $auth->attempt(['email' => $email, 'password' => $password])) {
            return $this->response->setStatusCode(401)->setJSON(['error' => 'Invalid email or password.']);
        }

        $user = $auth->user();
        if (! $user || $user->inGroup('superadmin')) {
            return $this->response->setStatusCode(403)->setJSON(['error' => 'Only active pharmacy staff can create a printer token.']);
        }

        $db      = db_connect();
        $profile = $db->table('staff_profiles')->where('user_id', $user->id)->get()->getRowArray();
        $tenant  = $profile
            ? $db->table('tenants')->where('id', $profile['tenant_id'])->get()->getRowArray()
            : null;

        if ($profile === null || ! $profile['is_active'] || $tenant === null || $tenant['status'] !== 'active') {
            return $this->response->setStatusCode(403)->setJSON(['error' => 'An active pharmacy staff profile is required.']);
        }

        $branches = $db->table('branches')
            ->where('tenant_id', $tenant['id'])
            ->where('is_active', 1);
        if ($profile['role'] !== 'owner') {
            $branches->where('id', $profile['branch_id']);
        }
        if ($branches->countAllResults() === 0) {
            return $this->response->setStatusCode(403)->setJSON(['error' => 'An active branch is required to create a printer token.']);
        }

        $token = $user->generateAccessToken('Receipt Printer', ['print-jobs']);

        return $this->response->setJSON([
            'token'      => $token->raw_token,
            'token_type' => 'Bearer',
            'expires_at' => $token->expires,
            'scope'      => 'print-jobs',
        ]);
    }

    public function me()
    {
        $user = auth()->user();
        return $this->response->setJSON([
            'id' => $user->id,
            'email' => $user->email,
        ]);
    }

    public function revoke()
    {
        $raw = trim((string) $this->request->getHeaderLine('Authorization'));
        $raw = str_starts_with(strtolower($raw), 'bearer ') ? trim(substr($raw, 7)) : '';
        if ($raw !== '') {
            auth()->user()?->revokeAccessToken($raw);
        }
        return $this->response->setJSON(['revoked' => true]);
    }
}
