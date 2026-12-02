<?php

namespace App\Controllers\Auth;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\Shield\Authentication\Authenticators\Session;
use CodeIgniter\Shield\Validation\ValidationRules;

class LoginController extends BaseController
{
    public function loginView()
    {
        if (auth()->loggedIn()) {
            return redirect()->to(config('Auth')->loginRedirect())->withCookies();
        }

        /** @var Session $authenticator */
        $authenticator = auth('session')->getAuthenticator();

        if ($authenticator->hasAction()) {
            return redirect()->route('auth-action-show');
        }

        return view(setting('Auth.views')['login']);
    }

    public function loginAction(): RedirectResponse
    {
        $identifier = trim((string) $this->request->getPost('identifier'));
        $password = (string) $this->request->getPost('password');
        $rules = [
            'identifier' => [
                'label' => 'Email or username',
                'rules' => 'required|max_length[254]',
            ],
            'password' => (new ValidationRules())->getPasswordRules(),
        ];

        if (! $this->validateData(
            ['identifier' => $identifier, 'password' => $password],
            $rules,
            [],
            config('Auth')->DBGroup,
        )) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $credentials = filter_var($identifier, FILTER_VALIDATE_EMAIL)
            ? ['email' => strtolower($identifier), 'password' => $password]
            : ['username' => $identifier, 'password' => $password];

        /** @var Session $authenticator */
        $authenticator = auth('session')->getAuthenticator();
        $result = $authenticator
            ->remember((bool) $this->request->getPost('remember'))
            ->attempt($credentials);

        if (! $result->isOK()) {
            return redirect()->route('login')->withInput()->with('error', $result->reason());
        }

        if ($authenticator->hasAction()) {
            return redirect()->route('auth-action-show')->withCookies();
        }

        return redirect()->to(config('Auth')->loginRedirect())->withCookies();
    }
}
