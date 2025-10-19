<?php

namespace Modules\User\Http\Controllers;

use App\Http\Controllers\Controller as ControllersController;
use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Modules\User\Entities\User;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Models\Permission;

use function PHPUnit\Framework\isNull;

class PermissionController extends ControllersController
{

    function __construct()
    {
        $this->middleware(PermissionMiddleware::class . ':view-permission', ['only' => ['index']]);
        $this->middleware(PermissionMiddleware::class . ':create-permission', ['only' => ['store']]);
        $this->middleware(PermissionMiddleware::class . ':update-permission', ['only' => ['update']]);
        $this->middleware(PermissionMiddleware::class . ':delete-permission', ['only' => ['destroy']]);
    }

    /**
     * Display a listing of the resource.
     * @return Renderable
     */
    public function index()
    {
        $permissions = Permission::orderBy('created_at', 'desc')->get();
        $groupes = $permissions->groupBy('group');
        return response()->json(['data' => $groupes], 200);
    }

    public function store(Request $request)
    {
        try {
            $request->validate([
                'name' => 'required|string',
                'label' => 'required|string',
                'group' => 'required|string',
            ]);

            Permission::create([
                'name' => $request->name,
                'label' => $request->label,
                'group' => $request->group,
            ]);

            return response('success', 200);
        } catch (\Throwable $th) {
            return response('error : ' . $th->getMessage(), 404);
        }
    }

    public function update(Request $request)
    {
        try {
            $request->validate([
                'id' => 'required|numeric',
                //'name' =>'required|string',
                'label' => 'required|string',
                'group' => 'required|string',
            ]);

            Permission::findOrFail($request->id)->update([
                //'name' => $request->name,
                'label' => $request->label,
                'group' => $request->group,
            ]);

            return response('success', 200);
        } catch (\Throwable $th) {
            return response('error : ' . $th->getMessage(), 404);
        }
    }

    public function destroy($id)
    {
        try {
            Permission::findOrFail($id)->delete();
            return response('success', 200);
        } catch (\Throwable $th) {
            return response('error : ' . $th->getMessage(), 404);
        }
    }
}
