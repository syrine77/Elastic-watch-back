<?php

namespace Modules\Espace\Http\Controllers;

use Illuminate\Contracts\Support\Renderable;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Log;
use Modules\Device\Entities\Device;
use Modules\Espace\API\EspaceResource;
use Modules\Espace\Entities\Espace;
use Modules\Espace\Http\Requests\EspaceRequest;
use Modules\Espace\Repositories\EspaceRepository;
use Modules\Position\Entities\Position;
use Modules\Position\Entities\PositionDevice;
use Modules\User\Entities\UserHasAccessToModel;
use Spatie\Permission\Middleware\PermissionMiddleware;

class EspaceController extends Controller
{
    use AuthorizesRequests;
    /**
     * @var EspaceRepository
     */
    private $repo;

    public function __construct()
    {
        $this->repo = resolve(EspaceRepository::class);
        $this->middleware(PermissionMiddleware::class . ':view-espace', ['only' => ['index', 'all', 'show']]);
        $this->middleware(PermissionMiddleware::class . ':create-espace', ['only' => ['store']]);
        $this->middleware(PermissionMiddleware::class . ':update-espace', ['only' => ['update']]);
        $this->middleware(PermissionMiddleware::class . ':delete-espace', ['only' => ['destroy']]);
    }

    public function index(Request $request)
    {
        try {
            $validated = $request->validate([
                'id' => 'nullable',
                'filter' => 'nullable|string',
                'sortBy' => 'nullable|string|regex:/^[a-zA-Z_]+-(asc|desc)$/',
                'perPage' => 'nullable|integer|min:1',
            ]);
            $idSite = $validated['id'] ?? null;
            $filter = $validated['filter'] ?? null;
            $perPage = $validated['perPage'] ?? config('constants.pagination');
            $sortBy = 'created_at';
            $orderBy = 'desc';
            if (isset($validated['sortBy'])) {
                [$sortBy, $orderBy] = explode('-', $validated['sortBy']);
            }
            $queryespaces = $this->repo->allQuery()
                ->with(['site', 'nature', 'positions'])
                ->when($filter, function ($query, $filter) {
                    $query->where('designation', 'like', '%' . $filter . '%');
                });
            if ($idSite !== null) {
                $queryespaces->where('site_id', $idSite);
            }
            $queryespaces->orderBy($sortBy, $orderBy);
            $espaces = $queryespaces->paginate($perPage);
            return response()->json($espaces);
        } catch (\Exception $exception) {
            return response()->json([
                'error' => 'Une erreur s\'est produite.',
                'message' => $exception->getMessage(),
            ], 500);
        }
    }


    public function all(Request $request)
    {
        $request->merge(["perPage" => 0]);
        $espaces = $this->index($request);

        return $espaces;
    }

    public function store(EspaceRequest $request)
    {
        $input = $request->validated();
        try {
            $inputs_espace = [
                'designation' => $input['designation'],
                'site_id' => $input['site_id'],
                'nature_id' => $input['nature_id'],
                'created_by' => auth()->id(),
                'maps' => null,
                'plan' => null,
            ];
            if ($inputs_espace['nature_id'] == 1) { // Outdoor space
                $inputs_espace['maps'] = rtrim($input['maps'], ',') . ',' ?? null;
            } elseif ($inputs_espace['nature_id'] == 2 && isset($input['plan'])) {
                $path = 'uploads/plan/';
                $ext = $input['plan']->getClientOriginalExtension();
                $fileName = date('YmdHis') . '.' . $ext;
                if (is_writable(public_path($path))) {
                    $input['plan']->move(public_path($path), $fileName);
                    $inputs_espace['plan'] = $path . $fileName;
                } else {
                    return response()->json(['message' => 'The folder is not writable. Please check the permissions.'], 500);
                }
            }
            $espace = $this->repo->create($inputs_espace);
            $userId = auth()->id();
            if ($userId != null) {
                UserHasAccessToModel::create([
                    'user_id' => $userId,
                    'accessible_id' => $espace->id,
                    'accessible_type' => 'Modules\Espace\Entities\Espace',
                ]);
            }
            return $this->repo->passViewAfterCreated($espace, 'espace');
        } catch (\Exception $exception) {
            Log::error($exception->getMessage());
            return "EXCEPTION -- " . $exception->getMessage();
        }
    }

    public function show($id)
    {
        try {
            return new EspaceResource(
                $this->repo->find(
                    $id
                )
            );
        } catch (\Throwable $th) {
            return 'error : ' . $th->getMessage();
        }
    }

    public function update(EspaceRequest $request, int $id)
    {
        try {
            $inputs_espace = Espace::findOrFail($id);
            $input = $request->validated();
            $inputs_espace->update([
                'designation' => $request->input('designation'),
                'site_id' => $request->input('site_id'),
                'nature_id' => $request->input('nature_id'),
                'updated_by' => auth()->id(),
            ]);
            if ($inputs_espace->nature_id == 1) {
                $inputs_espace->maps = rtrim($input['maps'], ',') . ',' ?? $inputs_espace->maps;
                $inputs_espace->plan = null;
            }
            if ($inputs_espace->nature_id == 2 && $request->hasFile('plan')) {
                $path = 'uploads/plan/';
                $ext = $request->file('plan')->getClientOriginalExtension();
                $fileName = 'plan_' . date('YmdHis') . '.' . $ext;
                if (!is_writable(public_path($path))) {
                    return response()->json(['message' => 'The folder is not writable. Please check the permissions.'], 500);
                }
                if (!empty($inputs_espace->plan) && file_exists(public_path($inputs_espace->plan))) {
                    unlink(public_path($inputs_espace->plan));
                }
                $request->file('plan')->move(public_path($path), $fileName);
                $inputs_espace->plan = $path . $fileName;
                $inputs_espace->maps = null;
            }
            $inputs_espace->save();
            return $this->repo->passViewAfterUpdated($inputs_espace, 'espace');
        } catch (\Exception $exception) {
            return response()->json(['error' => $exception->getMessage(), 'trace' => $exception->getTrace()], 500);
        }
    }


    public function removeDrawing($id)
    {
        try {
            // Find the Espace by its ID
            $espace = Espace::findOrFail($id);

            // Update only the 'maps' field to null
            $espace->update([
                'maps' => null,
            ]);

            // Return a success response
            return response()->json([
                'message' => 'Drawing removed successfully.',
                'data' => $espace,
            ], 200);
        } catch (\Exception $e) {
            // Handle any errors and return a failure response
            return response()->json([
                'message' => 'Failed to remove the drawing.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
    public function destroy(int $id): JsonResponse
    {
        try {
            $space_has_position_ids = Position::where('espace_id', $id)->get('id');
            $positionsIds = [];
            foreach ($space_has_position_ids as $key => $value) {
                array_push($positionsIds, $value['id']);
            }
            Log::debug($positionsIds);

            foreach ($positionsIds as $id) {
                $position_has_devices_ids = PositionDevice::where('position_id', $id)
                    ->whereNull('date_fin')
                    ->get('device_id');
                $myArr = [];
                foreach ($position_has_devices_ids as $key => $value) {
                    array_push($myArr, $value['device_id']);
                }
                Device::whereIn('id', $myArr)->update([
                    'etat_id' => 4
                ]);
                PositionDevice::where('position_id', $id)
                    ->whereNull('date_fin')
                    ->update(['date_fin' => date('Y-m-d h:i:s')]);
                Position::find($id)->delete();
                Log::debug("Deleted position" . $id);
            }

            return $this->repo->passViewAfterDeleted($this->repo->delete($id), 'espace');
        } catch (\Throwable $th) {
            Log::error("Error occurred during deletion: " . $th->getMessage());
            return response()->json([
                'error' => 'An error occurred while deleting the space.',
                'message' => $th->getMessage(),
            ], 500);
        }
    }
}
