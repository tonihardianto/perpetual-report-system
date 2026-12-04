<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class RoleManagementController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('permission:manage roles');
    }

    public function index()
    {
        $roles = Role::with('permissions')->get();
        return view('admin.roles.index', compact('roles'));
    }

    public function create()
    {
        $permissions = Permission::all()->groupBy(function($permission) {
            // Group permissions by category based on naming pattern
            $parts = explode(' ', $permission->name);
            
            // Special handling for compound names
            if (count($parts) >= 2) {
                // database-maintenance, master-data, etc
                if (str_contains($permission->name, 'database-maintenance') || 
                    str_contains($permission->name, 'database') || 
                    str_contains($permission->name, 'backup')) {
                    return 'Database Maintenance';
                }
                if (str_contains($permission->name, 'master-data')) {
                    return 'Master Data';
                }
                if (str_contains($permission->name, 'stock-opname')) {
                    return 'Stock Opname';
                }
            }
            
            // Default grouping by first word
            return ucfirst($parts[0]);
        });
        
        return view('admin.roles.create', compact('permissions'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255|unique:roles,name',
            'permissions' => 'array',
            'permissions.*' => 'exists:permissions,name',
        ]);

        $role = Role::create(['name' => $data['name']]);

        if (!empty($data['permissions'])) {
            $role->givePermissionTo($data['permissions']);
            \App\Models\AuditLog::catat('role.permission', "Permission role {$role->name} diatur", $role, ['permission' => ['lama' => null, 'baru' => implode(', ', $data['permissions'])]]);
        }

        return redirect()->route('admin.roles.index')->with('success', 'Role created successfully.');
    }

    public function edit(Role $role)
    {
        $permissions = Permission::all()->groupBy(function($permission) {
            // Group permissions by category based on naming pattern
            $parts = explode(' ', $permission->name);
            
            // Special handling for compound names
            if (count($parts) >= 2) {
                // database-maintenance, master-data, etc
                if (str_contains($permission->name, 'database-maintenance') || 
                    str_contains($permission->name, 'database') || 
                    str_contains($permission->name, 'backup')) {
                    return 'Database Maintenance';
                }
                if (str_contains($permission->name, 'master-data')) {
                    return 'Master Data';
                }
                if (str_contains($permission->name, 'stock-opname')) {
                    return 'Stock Opname';
                }
            }
            
            // Default grouping by first word
            return ucfirst($parts[0]);
        });
        
        return view('admin.roles.edit', compact('role', 'permissions'));
    }

    public function update(Request $request, Role $role)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255|unique:roles,name,' . $role->id,
            'permissions' => 'array',
            'permissions.*' => 'exists:permissions,name',
        ]);

        $role->update(['name' => $data['name']]);

        // Sync permissions (remove old, add new)
        $permissions = $data['permissions'] ?? [];
        $lama = $role->permissions->pluck('name')->sort()->values()->all();
        $role->syncPermissions($permissions);
        $baru = collect($permissions)->sort()->values()->all();
        if ($lama !== $baru) {
            \App\Models\AuditLog::catat('role.permission', "Permission role {$role->name} diubah", $role, [
                'ditambah' => ['lama' => null, 'baru' => implode(', ', array_diff($baru, $lama)) ?: null],
                'dicabut' => ['lama' => implode(', ', array_diff($lama, $baru)) ?: null, 'baru' => null],
            ]);
        }

        return redirect()->route('admin.roles.index')->with('success', 'Role updated successfully.');
    }

    public function destroy(Role $role)
    {
        // Prevent deleting if role has users
        if ($role->users()->count() > 0) {
            return redirect()->route('admin.roles.index')->with('error', 'Cannot delete role that has users assigned.');
        }

        $role->delete();
        return redirect()->route('admin.roles.index')->with('success', 'Role deleted successfully.');
    }
}
