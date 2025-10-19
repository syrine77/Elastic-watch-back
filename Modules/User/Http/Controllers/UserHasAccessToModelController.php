<?php

namespace Modules\User\Http\Controllers;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Modules\User\Entities\UserHasAccessToModel;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\User\Entities\User;

class UserHasAccessToModelController extends Controller
{
    protected array $frontendToBackendModelMap = [
        'site' => \Modules\Site\Entities\Site::class,
        'space' => \Modules\Espace\Entities\Espace::class,
        'position' => \Modules\Position\Entities\Position::class,
        'device' => \Modules\Device\Entities\Device::class,
        'deviceserial' => \Modules\DeviceSerial\Entities\DeviceSerial::class,
        'indice' => \Modules\Indice\Entities\Indice::class,
    ];

    protected array $frontendDisplayNames = [
        'site' => 'Sites',
        'space' => 'Spaces',
        'position' => 'Positions',
        'device' => 'Devices',
        'deviceserial' => 'Device Serials',
        'indice' => 'Indices',
    ];

    public function __construct()
    {
        $this->middleware(PermissionMiddleware::class . ':view-acl', ['only' => ['index', 'getUserAcls']]);
        $this->middleware(PermissionMiddleware::class . ':create-acl', ['only' => ['store', 'assignAcls']]);
        $this->middleware(PermissionMiddleware::class . ':update-acl', ['only' => ['update']]);
        $this->middleware(PermissionMiddleware::class . ':delete-acl', ['only' => ['destroy']]);
    }

    public function index()
    {
        $data = UserHasAccessToModel::withoutGlobalScopes()
            ->with(['user' => fn($query) => $query->withoutGlobalScopes()])
            ->latest()
            ->get()
            ->groupBy('user_id')
            ->map(fn($acls) => [
                'user' => $acls->first()->user,
                'acls' => $acls->map->only(['id', 'accessible_id', 'accessible_type', 'created_at']),
            ])
            ->values();

        return response()->json($data);
    }

    public function getUserAcls($userId)
    {
        try {
            Log::info("Fetching ACLs for user ID: {$userId}");
            $backendToFrontendMap = array_flip($this->frontendToBackendModelMap);

            $acls = UserHasAccessToModel::withoutGlobalScopes()
                ->with('accessible')
                ->where('user_id', $userId)
                ->get()
                ->groupBy('accessible_type')
                ->map(function ($items, $modelType) use ($backendToFrontendMap) {
                    $baseClass = class_basename($modelType);
                    $lowerType = strtolower($baseClass);
                    $frontendType = $backendToFrontendMap[$modelType] ?? $lowerType;

                    $children = $items->map(function ($acl) use ($frontendType) {
                        $model = $acl->accessible()->withoutGlobalScopes()->first();

                        if ($model && (!method_exists($model, 'trashed') || !$model->trashed())) {
                            return [
                                'key' => "{$frontendType}-{$model->id}",
                                'title' => $model->designation,
                            ];
                        }

                        return null;
                    })->filter();
                    Log::info("Processed ACLs for model type: {$frontendType}, found " . $children->count() . " valid entries.");

                    return [
                        'key' => $frontendType,
                        'title' => $this->frontendDisplayNames[$frontendType] ?? ucfirst($frontendType) . 's',
                        'children' => $children->values(),
                    ];
                })
                ->filter(fn($group) => $group['children']->isNotEmpty())
                ->values();

            return response()->json($acls);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }

    public function assignAcls(Request $request)
    {
        return $this->syncAcls($request, false);
    }

    public function update(Request $request)
    {
        return $this->syncAcls($request, true);
    }

    private function syncAcls(Request $request, bool $removeUnselected)
    {
        try {
            $request->validate([
                'user_id' => 'required|numeric',
                'acls' => 'required|array',
            ]);

            $userId = $request->user_id;

            $mappedAcls = collect($request->acls)
                ->map(function ($item) {
                    [$type, $id] = explode('-', $item);

                    $normalizedType = strtolower($type);
                    if (!isset($this->frontendToBackendModelMap[$normalizedType])) {
                        throw new \InvalidArgumentException("Unknown model type: {$type}");
                    }

                    return [
                        'accessible_type' => $this->frontendToBackendModelMap[$normalizedType],
                        'accessible_id' => $id,
                    ];
                });

            $now = Carbon::now();
            foreach ($mappedAcls as $acl) {
                UserHasAccessToModel::withoutGlobalScopes()->updateOrCreate(
                    [
                        'user_id' => $userId,
                        'accessible_id' => $acl['accessible_id'],
                        'accessible_type' => $acl['accessible_type'],
                    ],
                    [
                        'from' => $request->from ?? $now,
                        'to' => $request->to,
                    ]
                );
            }

            if ($removeUnselected) {
                $existing = UserHasAccessToModel::withoutGlobalScopes()->where('user_id', $userId)->get();
                $incomingKeys = $mappedAcls->map(fn($acl) => $acl['accessible_type'] . '-' . $acl['accessible_id'])->toArray();

                foreach ($existing as $acl) {
                    $key = $acl->accessible_type . '-' . $acl->accessible_id;
                    if (!in_array($key, $incomingKeys)) {
                        $acl->delete();
                    }
                }
            }

            return response()->json(['message' => 'ACLs synced successfully.']);
        } catch (\Throwable $e) {
            return response()->json(['error' => $e->getMessage()], 422);
        }
    }

    public function getAclModelsWithData()
    {
        $fetchData = function ($model, $key) {
            $query = $model::withoutGlobalScopes();

            if (in_array(SoftDeletes::class, class_uses_recursive($model))) {
                $query = $query->whereNull('deleted_at');
            }

            return $query->get(['id', 'designation'])->map(
                fn($item) => ['key' => "{$key}-{$item->id}", 'title' => $item->designation]
            );
        };

        return response()->json([
            ['key' => 'site', 'title' => 'Sites', 'children' => $fetchData(\Modules\Site\Entities\Site::class, 'site')],
            ['key' => 'space', 'title' => 'Spaces', 'children' => $fetchData(\Modules\Espace\Entities\Espace::class, 'space')],
            ['key' => 'position', 'title' => 'Positions', 'children' => $fetchData(\Modules\Position\Entities\Position::class, 'position')],
            ['key' => 'device', 'title' => 'Devices', 'children' => $fetchData(\Modules\Device\Entities\Device::class, 'device')],
            ['key' => 'deviceserial', 'title' => 'Device Serials', 'children' => $fetchData(\Modules\DeviceSerial\Entities\DeviceSerial::class, 'deviceserial')],
            ['key' => 'indice', 'title' => 'Indices', 'children' => $fetchData(\Modules\Indice\Entities\Indice::class, 'indice')],
        ]);
    }

    public function getNotAssignedUsers()
    {
        try {
            $users = User::whereNotIn('id', UserHasAccessToModel::pluck('user_id'))->get();
            return response()->json($users);
        } catch (\Throwable $th) {
            throw $th;
        }
    }

    public function destroy($userId)
    {
        try {
            UserHasAccessToModel::withoutGlobalScopes()->where('user_id', $userId)->delete();
            return response()->json(['message' => 'User and associated ACLs deleted successfully.']);
        } catch (\Throwable $e) {
            Log::error('Error deleting user ACLs: ' . $e->getMessage());
            return response()->json(['error' => 'Failed to delete user and ACLs.'], 500);
        }
    }
}
