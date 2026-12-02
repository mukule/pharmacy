<?php

namespace App\Controllers;

class Home extends BaseController
{
    /** Sends each user to their landing page after login. */
    public function index()
    {
        $user = auth()->user();

        if ($user->inGroup('superadmin')) {
            return redirect()->to('/admin');
        }

        return redirect()->to($user->can('sales.create') && ! $user->can('dashboard.full') ? '/pos' : '/dashboard');
    }

    /** Fallback page served by the service worker when the device is offline. */
    public function offline()
    {
        return view('home/offline');
    }
}
