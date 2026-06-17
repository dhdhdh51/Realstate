<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\Role;
use App\Models\Permission;
use App\Core\Response;

class RoleController extends Controller
{
    public function index(): void
    {
        $roles = Role::all('id');
        // attach permission counts
        foreach ($roles as &$r) {
            $r['permission_count'] = count(Permission::idsForRole((int) $r['id']));
        }
        unset($r);

        $this->view('roles/index', [
            'pageTitle' => 'Roles & Permissions',
            'active' => 'roles',
            'roles' => $roles,
        ]);
    }

    public function edit(string $id): void
    {
        $role = Role::find((int) $id);
        if (!$role) {
            Response::abort(404, 'Role not found.');
        }
        $this->view('roles/edit', [
            'pageTitle' => 'Edit Role · ' . $role['name'],
            'active' => 'roles',
            'role' => $role,
            'grouped' => Permission::grouped(),
            'assigned' => Permission::idsForRole((int) $id),
        ]);
    }

    public function savePermissions(string $id): void
    {
        $this->validateCsrf();
        $role = Role::find((int) $id);
        if (!$role) {
            Response::abort(404, 'Role not found.');
        }
        if ($role['slug'] === Role::SUPER_ADMIN) {
            $this->flashError('The Super Admin / Boss role always has full access and cannot be restricted.');
            $this->back();
        }

        $permissionIds = array_map('intval', (array) $this->request->input('permissions', []));
        Permission::syncRole((int) $id, $permissionIds);
        $this->audit('update', 'Roles', "Updated permissions for role: {$role['name']}", ['count' => count($permissionIds)]);
        $this->flashSuccess('Permissions updated for ' . $role['name'] . '.');
        $this->redirect('/roles/' . $id);
    }
}
