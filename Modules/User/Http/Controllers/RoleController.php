<?php

namespace Modules\User\Http\Controllers;

use App\Http\Controllers\Controller as ControllersController;
use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\Request;
use Modules\User\Entities\User;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Middleware\PermissionMiddleware;

class RoleController extends ControllersController
{
    function __construct()
    {
        $this->middleware(PermissionMiddleware::class . ':view-role', ['only' => ['roles', 'index']]);
        $this->middleware(PermissionMiddleware::class . ':create-role', ['only' => ['store']]);
        $this->middleware(PermissionMiddleware::class . ':update-role', ['only' => ['update']]);
        $this->middleware(PermissionMiddleware::class . ':delete-role', ['only' => ['destroy']]);
        $this->middleware(PermissionMiddleware::class . ':assign-role', ['only' => ['assignRoles']]);
        $this->middleware(PermissionMiddleware::class . ':assign-permissions', ['only' => ['assignPermissionsToRole']]);
    }
    public function index()
    {
        return Role::with('permissions')->orderBy('created_at', 'desc')->get();
    }
    public function all()
    {
        // Fetch roles in descending order of creation
        $roles = Role::latest()->get(); // Alternatively: Role::orderBy('created_at', 'desc')->get();
        $permissions = Permission::all();
        $permissions->each(function ($permission) {
            $temp = $permission->name;
            $permission->name = $permission->label;
            $permission->label = $temp;
        });
        $groups = $permissions->groupBy('group');
        $gr_names = $permissions->pluck('group')->unique();
        foreach ($roles as $role) {
            $role->allowedPermissions = $role->permissions->groupBy('group')->map(function ($permissions) {
                return $permissions->map(function ($permission) {
                    $temp = $permission->name;
                    $permission->name = $permission->label;
                    $permission->label = $temp;
                    return $permission;
                });
            });
            foreach ($gr_names as $group) {
                if (!$role->allowedPermissions->has($group)) {
                    $role->allowedPermissions[$group] = [];
                }
            }
        }
        return response()->json(["roles" => $roles, "permissions" => $groups], 200);
    }
    public function store(Request $request)
    {
        try {
            $request->validate([
                'name' => 'required|string',
                'group' => 'required',
            ]);
            Role::create([
                'name' => $request->name,
                'group' => $request->group,
            ]);
            return response('success', 201);
        } catch (\Throwable $th) {
            return response('error', 404);
        }
    }
    public function update(Request $request, $id)
    {
        try {
            $request->validate([
                'id' => 'required',
                'name' => 'required|string',
                'group' => 'required',
            ]);
            Role::find($request->id)->update([
                'name' => $request->name,
                'group' => $request->group,
            ]);

            return response('success', 201);
        } catch (\Throwable $th) {
            return response('error:' . $th->getMessage(), 404);
        }
    }
    public function destroy($id)
    {
        Role::find($id)->delete();
        return response('deleted', 200);
    }
    public function assignRoles(Request $request)
    {
        try {
            $request->validate([
                'id' => 'required|numeric',
                'roles' => 'required|array'
            ]);
            $user = User::findOrFail($request->id);
            $user->syncRoles([$request->roles]);
        } catch (\Throwable $th) {
            return response('error : ' . $th->getMessage(), 404);
        }
    }
    public function assignPermissionsToRole(Request $request)
    {
        try {
            $request->validate([
                'role_id' => 'required|numeric',
                'permissions' => 'required|array'
            ]);
            $role = Role::findOrFail($request->role_id);
            $role->syncPermissions([$request->permissions]);
            return response()->json("l affectation des permissions est terminé avec succès", 200);
        } catch (\Throwable $th) {
            return response('error : ' . $th->getMessage(), 404);
        }
    }
}
