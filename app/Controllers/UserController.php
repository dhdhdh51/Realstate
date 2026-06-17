<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Models\User;
use App\Models\Role;
use App\Models\Permission;
use App\Core\Validator;
use App\Core\Response;

class UserController extends Controller
{
    public function index(): void
    {
        $this->view('users/index', [
            'pageTitle' => 'User Accounts',
            'active' => 'users',
            'users' => User::withRole(),
            'roles' => Role::all('name'),
            'grouped' => Permission::grouped(),
        ]);
    }

    public function store(): void
    {
        $this->validateCsrf();
        $data = $this->request->only(['name', 'email', 'password', 'role_id', 'phone']);

        $v = Validator::make($data, [
            'name' => 'required|min:2',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|min:8',
            'role_id' => 'required|numeric',
        ]);
        if ($v->fails()) {
            $v->flash();
            $this->flashError('Please correct the errors and try again.');
            $this->back();
        }

        $id = User::createUser([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
            'role_id' => (int) $data['role_id'],
            'phone' => $data['phone'] ?? null,
            'is_active' => 1,
        ]);
        $this->audit('create', 'Users', "Created user account: {$data['email']}", ['user_id' => $id]);
        $this->flashSuccess('User account created.');
        $this->back();
    }

    public function update(string $id): void
    {
        $this->validateCsrf();
        $user = User::find((int) $id);
        if (!$user) {
            Response::abort(404, 'User not found.');
        }

        $payload = [
            'name' => trim((string) $this->request->input('name')),
            'role_id' => (int) $this->request->input('role_id'),
            'phone' => $this->request->input('phone'),
            'is_active' => (int) $this->request->input('is_active', 1),
        ];
        if ($this->request->input('password')) {
            $payload['password'] = password_hash((string) $this->request->input('password'), PASSWORD_BCRYPT);
        }
        User::update((int) $id, $payload);
        $this->audit('update', 'Users', "Updated user account: {$user['email']}");
        $this->flashSuccess('User updated.');
        $this->back();
    }

    public function savePermissions(string $id): void
    {
        $this->validateCsrf();
        $user = User::find((int) $id);
        if (!$user) {
            Response::abort(404, 'User not found.');
        }

        $db = Database::instance();
        $db->execute('DELETE FROM user_permissions WHERE user_id = ?', [(int) $id]);
        $permissionIds = array_map('intval', (array) $this->request->input('permissions', []));
        foreach ($permissionIds as $pid) {
            $db->insert(
                'INSERT INTO user_permissions (user_id, permission_id, granted, created_at, updated_at) VALUES (?, ?, 1, ?, ?)',
                [(int) $id, $pid, now(), now()]
            );
        }
        $this->audit('update', 'Users', "Updated direct permissions for user: {$user['email']}", ['count' => count($permissionIds)]);
        $this->flashSuccess('Extra permissions saved for ' . $user['name'] . '.');
        $this->back();
    }
}
