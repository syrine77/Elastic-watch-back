<?php

namespace Modules\Position\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Log;
use Modules\DataCollection\Entities\DataCollection;
use Modules\Device\Entities\Device;
use Modules\Indice\Entities\Indice;
use Modules\Position\API\PositionResource;
use Modules\Position\Entities\Position;
use Modules\Position\Entities\PositionDevice;
use Modules\Position\Http\Requests\PositionRequest;
use Modules\Position\Repositories\PositionRepository;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Illuminate\Support\Facades\DB;
use Modules\User\Entities\UserHasAccessToModel;

class PositionController extends Controller
{
    /**
     * @var PositionRepository
     */
    private $repo;

    public function __construct()
    {
        $this->repo = resolve(PositionRepository::class);
        $this->middleware(PermissionMiddleware::class . ':view-position', ['only' => ['index', 'all', 'show', 'items', 'getPositionData', 'positionDataGroupedByDevice']]);
        $this->middleware(PermissionMiddleware::class . ':create-position', ['only' => ['store']]);
        $this->middleware(PermissionMiddleware::class . ':update-position', ['only' => ['update']]);
        $this->middleware(PermissionMiddleware::class . ':delete-position', ['only' => ['destroy']]);
    }

    public function getPositionsData()
    {
        return Position::all(['id', 'designation']);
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
            $positions =  $this->repo->allQuery()
                ->with('espace')
                ->when(
                    $request->has('filter'),
                    function ($query) use ($request) {
                        return $query->where('pos_x', 'like', '%' . $request->filter . '%')->orWhere('pos_y', 'like', '%' . $request->filter . '%');
                    }
                )
                ->orderBy(
                    $sortBy,
                    $orderBy
                )->paginate(
                    $request->input('perPage') ?? config('constants.pagination'),
                );

            return $positions;
        } catch (\Exception $exception) {
            return $exception->getMessage();
        }
    }

    public function allPositions()
    {
        return Position::all();
    }

    public function all(Request $request)
    {
        $request->merge(["perPage" => 0]);
        $positions = $this->index($request);
        return $positions;
    }

    public function store(PositionRequest $request)
    {

        $input = $request->validated();

        try {
            $userId = auth()->id();

            $input['created_by'] = $userId;

            $position = $this->repo->create($input);
            if ($userId != null) {
                UserHasAccessToModel::create([
                    'user_id' => $userId,
                    'accessible_id' => $position->id,
                    'accessible_type' => 'Modules\Position\Entities\Position',
                ]);
            }
            return response()->json(
                [
                    'success' => true,
                    'position' => $position,
                    'message' => __("Position") . ' ' . __('messages.saved'),
                ],
                200
            );
        } catch (\Exception $exception) {
            return $exception->getMessage();
        }
    }

    public function show($id)
    {
        Log::debug("getting position " . $id);
        return new PositionResource(
            $this->repo->find(
                $id
            )
        );
    }

    public function update(PositionRequest $request)
    {
        try {
            $input = $request->validated();
            $input['updated_by'] = auth()->id();
            $position = $this->repo->update($input, $request['id']);

            return $this->repo->passViewAfterUpdated($position, 'position');
        } catch (\Exception $exception) {
            return $exception->getMessage();
        }
    }

    public function updatePosition(Request $request, $id)
    {
        // Find the position by ID
        $position = Position::find($id);
        // Check if the position exists
        if (!$position) {
            return response()->json(['error' => 'Position not found'], 404);
        }
        // Validate the request data
        $validatedData = $request->validate([
            'camera' => 'required|boolean',
            'rtsp' => 'required|string',
        ]);
        // Update the position with the validated data
        $position->update($validatedData);
        // Return the updated position
        return response()->json($position, 200);
    }

    // Position is not directly linked to data
    public function getPositionData(int $id)
    {
        try {
            $current_position_devices = PositionDevice::where('position_id', $id)->whereNull('date_fin')->get("device_id");
            $devices_ids = [];
            foreach ($current_position_devices as $value) {
                array_push($devices_ids, $value["device_id"]);
            }
            $data = DataCollection::whereIn('device_id', $devices_ids)->with("device")->get();
            return $data;
        } catch (\Exception $e) {
            return $e->getMessage();
        }
    }

    // get data colelction grouped by device in that position // duplicate in PositionDeviceController
    public function positionDataGroupedByDevice(int $id)
    {
        $position_has_devices_ids = PositionDevice::where('position_id', $id)->whereNull('date_fin')->get('device_id');
        $myArr = [];
        foreach ($position_has_devices_ids as $key => $value) {
            array_push($myArr, $value['device_id']);
        }
        $devicesWithTheirData = Device::whereIn('id', $myArr)->with('latest_data_collection')->get();

        // Process each record to map keys in the JSON field
        $devicesWithTheirData->pluck('latest_data_collection')->transform(function ($item) {
            if (isset($item->valeur)) {
                $valeur = json_decode($item->valeur, true);
                $components = [];
                if (is_array($valeur)) {
                    foreach ($valeur as $key => $value) {
                        // Find the Indice based on the key (code)
                        $indice = Indice::whereRaw('LOWER(code) = ?', [strtolower($key)])->first();

                        if ($indice) {
                            // Replace the key with the Indice's designation
                            $valeur[$indice->designation] = $value;
                            $components[$indice->designation] = $indice->component;
                            unset($valeur[$key]);
                        }
                    }
                }

                // Update the `valeur` field with the modified JSON
                $item->valeur = json_encode($valeur);
                $item->component = json_encode($components);
            }
            return $item;
        });

        return $devicesWithTheirData;
    }
    public function DevicesOfPositionWithLatestDataAndImages(int $id)
    {
        // Step 1: Get attached devices
        $deviceIds = PositionDevice::where('position_id', $id)
            ->whereNull('date_fin')
            ->pluck('device_id');

        if ($deviceIds->isEmpty()) {
            return response()->json([]);
        }

        // Step 2: Get latest data_collection IDs per (device_id + indice_id)
        $latestIds = DataCollection::selectRaw('MAX(id) as id')
            ->where('position_id', $id)
            ->whereIn('device_id', $deviceIds)
            ->whereNotNull('indice_id')
            ->groupBy('device_id', 'indice_id')
            ->pluck('id');

        // Step 3: Fetch the actual latest data rows
        $latestData = DataCollection::whereIn('id', $latestIds)->get();

        // Step 4: Extract all unique valeur keys
        $allKeys = $latestData->flatMap(function ($item) {
            $val = json_decode($item->valeur, true);
            return is_array($val) ? array_keys($val) : [];
        })->unique();

        // Step 5: Load indices metadata
        $indices = Indice::whereIn(DB::raw('LOWER(code)'), $allKeys->map(fn($key) => strtolower($key)))
            ->get()
            ->keyBy(fn($i) => strtolower($i->code));

        // Step 6: Build device output
        $devices = Device::whereIn('id', $deviceIds)->get()->map(function ($device) use ($latestData, $indices) {
            $deviceData = $latestData->where('device_id', $device->id);
            $valeurs = [];

            foreach ($deviceData as $data) {
                $val = json_decode($data->valeur, true);
                if (!is_array($val)) continue;
                foreach ($val as $key => $value) {
                    $indice = $indices->get(strtolower($key));
                    $valeurs[] = [
                        'designation' => $indice->designation ?? $key,
                        'code' => $indice->code ?? $key,
                        'component' => $indice->component ?? null,
                        'value' => is_numeric($value) ? round($value, 2) : $value,
                        'timestamp' => optional($data->created_at)->timezone('Africa/Tunis')->toDateTimeString(),
                        'image' => $data->image ?? null,
                    ];
                }
            }

            return [
                'id' => $device->id,
                'designation' => $device->designation,
                'type' => $device->type,
                'in_live' => $device->in_live,
                'valeurs' => $valeurs,
            ];
        });

        return response()->json($devices);
    }

    public function DevicesOfPositionWithLatestData(int $id)
    {
        $position_has_devices_ids = PositionDevice::where('position_id', $id)
            ->whereNull('date_fin')
            ->pluck('device_id');

        // If no devices exist, return an empty response
        if ($position_has_devices_ids->isEmpty()) {
            return response()->json([]);
        }

        // Fetch latest data for each indice_id per device_id from `data_collection`
        $latestData = DB::select("
        SELECT dc.*
        FROM data_collection dc
        JOIN (
            SELECT device_id, indice_id, MAX(created_at) AS latest_created_at
            FROM data_collection
            WHERE device_id IN (" . implode(',', $position_has_devices_ids->toArray()) . ")
            GROUP BY device_id, indice_id
        ) sub
        ON dc.device_id = sub.device_id
        AND dc.indice_id = sub.indice_id
        AND dc.created_at = sub.latest_created_at
        ORDER BY dc.created_at DESC
        ");

        // Convert results to a Laravel collection for easier processing
        $latestDataCollection = collect($latestData);
        // Fetch all devices and attach the transformed `valeur` field
        $devicesWithData = Device::whereIn('id', $position_has_devices_ids)
            ->get()
            ->map(function ($device) use ($latestDataCollection) {
                $deviceLatestData = $latestDataCollection->where('device_id', $device->id);

                // Initialize `valeur` array
                $flattenedValeur = [];

                if ($deviceLatestData->isNotEmpty()) {
                    foreach ($deviceLatestData as $data) {
                        $valeur = json_decode($data->valeur, true);

                        if (is_array($valeur)) {
                            foreach ($valeur as $key => $value) {
                                $indice = Indice::whereRaw('LOWER(code) = ?', [strtolower($key)])->first();

                                $flattenedValeur[] = [
                                    'designation' => $indice ? $indice->designation : $key,
                                    'code' => $indice ? $indice->code : $key,
                                    'component' => $indice ? $indice->component : $key,
                                    'value' => is_numeric($value) ? round($value, 2) : $value
                                ];
                            }
                        }
                    }
                }

                // Attach `valeur` array directly to the device
                $device->valeur = $flattenedValeur;
                return $device;
            });
        return response()->json($devicesWithData);
    }

    public function dataCollectedPaginated(int $id, Request $request)
    {
        try {
            $positions = PositionDevice::where('position_id', $id)
                ->whereNull('date_fin')
                ->get();
            if ($positions->isEmpty()) {
                return response()->json(['error' => 'No positions found for the device'], 404);
            }
            $positionIds = $positions->pluck('device_id')->toArray();
            foreach ($positionIds as $deviceId) {
                $device = Device::find($deviceId);
                if ($device && $device->type === "gateway") {
                    $childDevices = Device::where('parent_id', $deviceId)->pluck('id')->toArray();
                    $positionIds = array_merge($positionIds, $childDevices);
                }
            }
            $datas = DataCollection::with('device')
                ->whereIn('device_id', $positionIds)
                ->orderBy('created_at', 'desc')
                ->paginate(5);

            return response()->json($datas);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function destroy(int $id): JsonResponse
    {
        $position_has_devices_ids = PositionDevice::where('position_id', $id)->whereNull('date_fin')->get('device_id');
        $myArr = [];
        foreach ($position_has_devices_ids as $key => $value) {
            array_push($myArr, $value['device_id']);
        }
        $devices = Device::whereIn('id', $myArr)->update([
            'etat_id' => 4 // pending
        ]);
        PositionDevice::where('position_id', $id)->whereNull('date_fin')->update([
            'date_fin' => date('Y-m-d h:i:s')
        ]);
        return $this->repo->passViewAfterDeleted($this->repo->delete($id), 'position');
    }
}
