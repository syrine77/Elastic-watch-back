<?php

namespace Modules\User\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use OwenIt\Auditing\Models\Audit;
use Spatie\Permission\Middleware\PermissionMiddleware;


class AuditController extends Controller
{
    function __construct()
    {
        $this->middleware(PermissionMiddleware::class . ':view-audit', ['only' => ['index']]);
    }

    /**
     * Display a listing of the resource.
     * @return \Illuminate\Http\JsonResponse
     */
    public function index(Request $request)
    {
        $query = Audit::orderBy('created_at', 'desc');

        // Apply filtering if 'filter' parameter is present
        if ($request->has('filter') && $request->filter) {
            $filter = $request->filter;
            $query->where('auditable_type', 'LIKE', "%$filter%");
        }
        $audits = $query->get();

        return response()->json(['data' => $audits], 200);
    }
}
