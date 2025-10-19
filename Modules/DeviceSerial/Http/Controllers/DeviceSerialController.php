<?php

namespace Modules\DeviceSerial\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Illuminate\Contracts\Support\Renderable;
use Modules\DeviceSerial\Repositories\DeviceSerialRepository;
use Modules\DeviceSerial\API\DeviceSerialResource;
use Modules\DeviceSerial\Http\Requests\DeviceSerialRequest;
use Modules\User\Entities\UserHasAccessToModel;
use Spatie\Permission\Middleware\PermissionMiddleware;

class DeviceSerialController extends Controller
{
    /**
     * @var DeviceSerialRepository
     */
    private $repo;

    public function __construct()
    {
        $this->repo = resolve(DeviceSerialRepository::class);
        $this->middleware(PermissionMiddleware::class . ':view-devicemodel', ['only' => ['index', 'all', 'show']]);
        $this->middleware(PermissionMiddleware::class . ':create-devicemodel', ['only' => ['store']]);
        $this->middleware(PermissionMiddleware::class . ':update-devicemodel', ['only' => ['update']]);
        $this->middleware(PermissionMiddleware::class . ':delete-devicemodel', ['only' => ['destroy']]);
    }
    public function index(Request $request)
    {
        try {
            $sortBy = 'created_at';
            $orderBy = 'desc';
            if ($request->input('sortBy')) {
                $sortBy = explode('-', $request->input('sortBy'))[0];
                $orderBy = explode('-', $request->input('sortBy'))[1];
            }
            $index =  $this->repo->allQuery()
                ->when(
                    $request->has('filter'),
                    function ($query) use ($request) {
                        return $query->where('designation', 'like', '%' . $request->filter . '%');
                    }
                )
                ->orderBy(
                    $sortBy,
                    $orderBy
                )->paginate(
                    $request->input('perPage') ?? config('constants.pagination'),
                );

            return $index;
        } catch (\Exception $exception) {
            return $exception->getMessage();
        }
    }
    public function all(Request $request)
    {
        $request->merge(["perPage" => 0]);
        $index = $this->index($request);
        return $index;
    }
    public function store(DeviceSerialRequest $request)
    {
        $input = $request->validated();
        //  dd($request);
        try {

            $input['created_by'] = auth()->id();

            $DeviceSerial = $this->repo->create($input);
            $userId = auth()->id();
            if ($userId != null) {
                UserHasAccessToModel::create([
                    'user_id' => $userId,
                    'accessible_id' => $DeviceSerial->id,
                    'accessible_type' => 'Modules\DeviceSerial\Entities\DeviceSerial',
                ]);
            }
            return $this->repo->passViewAfterCreated($DeviceSerial, 'DeviceSerial');
        } catch (\Exception $exception) {
            return $exception->getMessage();
        }
    }
    public function show($id)
    {
        return new DeviceSerialResource(
            $this->repo->find(
                $id
            )
        );
    }
    public function update(DeviceSerialRequest $request, $id)
    {
        try {
            // Validate the incoming request
            $input = $request->validated();
            $input['updated_by'] = auth()->id();

            // Find the existing DeviceSerial by ID
            $deviceSerial = $this->repo->find($id);

            if (!$deviceSerial) {
                return response()->json(['message' => 'DeviceSerial not found'], 404);
            }

            // Update the existing record
            $deviceSerial = $this->repo->update($input, $id);

            return response()->json($deviceSerial, 200);
        } catch (\Exception $exception) {
            return response()->json(['error' => $exception->getMessage()], 500);
        }
    }

    public function destroy(int $id): JsonResponse
    {
        return $this->repo->passViewAfterDeleted($this->repo->delete($id), 'DeviceSerial');
    }
}
