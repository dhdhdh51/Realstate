<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Auth;
use App\Models\User;
use App\Models\Employee;

class ProfileController extends Controller
{
    public function show(): void
    {
        $user = Auth::user();
        $employee = Auth::employee();
        $this->view('profile/show', [
            'pageTitle' => 'My Profile',
            'user' => $user,
            'employee' => $employee,
        ]);
    }

    public function update(): void
    {
        $this->validateCsrf();
        $user = Auth::user();
        User::update((int) $user['id'], [
            'name' => trim((string) $this->request->input('name')),
            'phone' => trim((string) $this->request->input('phone')),
        ]);
        $this->flashSuccess('Profile updated.');
        $this->back();
    }

    public function changePassword(): void
    {
        $this->validateCsrf();
        $user = Auth::user();
        $current = (string) $this->request->input('current_password');
        $new = (string) $this->request->input('new_password');

        if (!password_verify($current, $user['password'])) {
            $this->flashError('Current password is incorrect.');
            $this->back();
        }
        if (strlen($new) < 8) {
            $this->flashError('New password must be at least 8 characters.');
            $this->back();
        }
        User::update((int) $user['id'], ['password' => password_hash($new, PASSWORD_BCRYPT)]);
        $this->audit('password_change', 'Profile', 'Password changed.');
        $this->flashSuccess('Password changed successfully.');
        $this->back();
    }
}
