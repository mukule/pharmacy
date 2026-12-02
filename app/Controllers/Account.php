<?php

namespace App\Controllers;

use App\Libraries\StockException;

class Account extends BaseController
{
    public function index()
    {
        $user = auth()->user();
        return view('account/index', [
            'title' => 'My account',
            'active' => '',
            'user' => $user,
            'profile' => current_profile(),
        ]);
    }

    public function password()
    {
        $password = (string) $this->request->getPost('password');
        $confirm = (string) $this->request->getPost('password_confirm');
        if ($password !== $confirm) {
            return redirect()->back()->with('error', 'The passwords do not match.');
        }
        if (mb_strlen($password) < 8) {
            return redirect()->back()->with('error', 'Password must be at least 8 characters.');
        }

        $user = auth()->user();
        $user->fill(['password' => $password]);
        if (! auth()->getProvider()->save($user)) {
            return redirect()->back()->with('error', 'Could not update password.');
        }

        return redirect()->to('account')->with('message', 'Password updated.');
    }
}
