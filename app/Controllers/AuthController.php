<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Auth;
use App\Core\Session;
use App\Core\Validator;
use App\Models\AuditLog;

class AuthController extends Controller
{
    public function redirectRoot(): void
    {
        $this->redirect(Auth::check() ? '/dashboard' : '/login');
    }

    public function showLogin(): void
    {
        $this->view('auth/login', ['pageTitle' => 'Sign In'], 'auth');
    }

    public function login(): void
    {
        $this->validateCsrf();
        $data = $this->request->only(['email', 'password']);

        $v = Validator::make($data, [
            'email' => 'required|email',
            'password' => 'required',
        ]);
        if ($v->fails()) {
            $v->flash();
            $this->flashError('Please enter a valid email and password.');
            $this->back();
        }

        if (!Auth::attempt((string) $data['email'], (string) $data['password'])) {
            Session::put('_old', ['email' => $data['email']]);
            $this->flashError('Invalid credentials or your account is inactive.');
            $this->back();
        }

        AuditLog::log('login', 'Auth', 'User signed in.');
        $this->redirect('/dashboard');
    }

    public function logout(): void
    {
        $this->validateCsrf();
        AuditLog::log('logout', 'Auth', 'User signed out.');
        Auth::logout();
        $this->flashSuccess('You have been signed out.');
        $this->redirect('/login');
    }
}
