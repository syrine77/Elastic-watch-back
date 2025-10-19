<?php

namespace Modules\Position\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Position\API\PositionDeviceResource;
use Modules\Position\Http\Requests\PositionDeviceRequest;
use Illuminate\Http\JsonResponse;
use Modules\Device\Entities\Device;
use Modules\DeviceSerialHasIndex\Entities\DeviceSerialHasIndex;
use Modules\Position\Entities\Position;
use Modules\Position\Entities\PositionDevice;
use Modules\Position\Repositories\PositionDeviceRepository;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Symfony\Component\Console\Input\Input;

class PositionDeviceController extends Controller
{
    /**
     * @var PositionDeviceRepository
     */
    private $repo;

    public function __construct()
    {
        $this->repo = resolve(PositionDeviceRepository::class);

        $this->middleware(PermissionMiddleware::class . ':view-device', ['only' => ['index', 'all', 'show', 'devicesInPosition', 'positionDataGroupedByDevice']]);
        $this->middleware(PermissionMiddleware::class . ':create-device', ['only' => ['store']]);
        $this->middleware(PermissionMiddleware::class . ':update-device', ['only' => ['update', 'detachPositionDevice']]);
        $this->middleware(PermissionMiddleware::class . ':delete-device', ['only' => ['destroy']]);
    }


    /**
     * get all position devices
     * @param Request
     * @return JsonResponse
     *    @OA\Get(
     *     path="/api/position_device",
     *     summary="Get list of position devices with pagination",
     *     tags={"position has device"},
     *     description="Returns list of position devices with pagination",
     *     @OA\Response(response=200, description="Successful operation"),
     *     @OA\Parameter(
     *      description="number of result per page",
     *      in="query",
     *      name="perPage",
     *      required=false,
     *      example="",
     *      @OA\Schema(
     *          type="integer",
     *          format="int64"
     *      )
     *     ),
     *      @OA\Parameter(
     *          description="sort of result, variable - ordre, exemple = created_at-desc",
     *          in="query",
     *          name="sortBy",
     *          required=false,
     *          example="",
     *          @OA\Schema(
     *              type="string"
     *          )
     *      ),
     *      @OA\Parameter(
     *          description="param to search %Like%",
     *          in="query",
     *          name="filter",
     *          required=false,
     *          example="",
     *          @OA\Schema(
     *              type="string"
     *          )
     *      )
     *  )
     */
    public function index(Request $request)
    {
        try {
            $sortBy = 'created_at';
            $orderBy = 'desc';
            if ($request->input('sortBy')) {
                $sortBy = explode('-', $request->input('sortBy'))[0];
                $orderBy = explode('-', $request->input('sortBy'))[1];
            }
            $position_devices =  $this->repo->allQuery()
                ->with('position')->with('devices')

                ->orderBy(
                    $sortBy,
                    $orderBy
                )->paginate(
                    $request->input('perPage') ?? config('constants.pagination'),
                );

            return $position_devices;
        } catch (\Exception $exception) {
            return $exception->getMessage();
        }
    }


    /**
     * @param Request
     * @return PositionResource
     * @OA\Get(
     *     path="/api/position_device/all",
     *     summary="Get list of all positions",
     *     tags={"position has device"},
     *     description="Returns list of all positions with pagination",
     *     @OA\Response(response=200, description="Successful operation"),
     *      @OA\Parameter(
     *          description="sort of result, variable - ordre, exemple = created_at-desc",
     *          in="query",
     *          name="sortBy",
     *          required=false,
     *          example="",
     *          @OA\Schema(
     *           type="string"
     *          )
     *      ),
     *      @OA\Parameter(
     *          description="param to search %Like%",
     *          in="query",
     *          name="filter",
     *          required=false,
     *          example="",
     *          @OA\Schema(
     *            type="string"
     *          )
     *      )
     * )
     */
    public function all(Request $request)
    {
        $request->merge(["perPage" => 0]);
        $position_device = $this->index($request);

        return $position_device;
    }

    // updated devices in position are devices present in PositionDevice and haven't got date_fin
    public function devicesInPosition($id)
    {
        try {
            $position_devices = PositionDevice::where('position_id', $id)->whereNull('date_fin')->with('devices')->get();
            return $position_devices;
        } catch (\Exception $exception) {
            return $exception->getMessage();
        }
    }

    public function devicesWithSubDevicesInPosition($id)
    {
        try {
            // Fetch position devices without duplicates
            $positionDevices = PositionDevice::where('position_id', $id)
                ->whereNull('date_fin')
                ->with(['devices.sub_devices' => function ($query) use ($id) {
                    // Filter sub_devices by position_id
                    $query->where('position_id', $id);
                }])
                ->get();

            // Initialize an array to hold the final response
            $finalResponse = [];

            foreach ($positionDevices as $positionDevice) {
                foreach ($positionDevice->devices as $device) {
                    // Check if the device is already in the final response
                    if (!isset($finalResponse[$device->id])) {
                        // If not, add it to the final response
                        $finalResponse[$device->id] = [
                            'device' => $device,
                        ];
                    }
                }
            }

            // Reset array keys and return the final response
            return array_values($finalResponse);
        } catch (\Exception $exception) {
            return $exception->getMessage();
        }
    }
    public function positionDataGroupedByDevice($id)
    {
        $position_has_devices_ids = PositionDevice::where('position_id', $id)->whereNull('date_fin')->get('device_id');
        $myArr = [];
        foreach ($position_has_devices_ids as $key => $value) {
            array_push($myArr, $value['device_id']);
        }
        $devicesWithTheirData = Device::whereIn('id', $myArr)->with('data_collection')->get();
        return $devicesWithTheirData;
    }

    // attach device to position

    /**
     * store position device
     * @param PositionDeviceRequest
     * @return object
     *  @OA\Post(
     *    path="/api/position_device",
     *    summary="Store new position",
     *    tags={"position has device"},
     *    description="create position device",
     *    @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *            required={"position_id","device_id"},
     *              @OA\Property(property="position_id", type="integer" ),
     *              @OA\Property(property="device_id", type="integer" ),
     *              @OA\Property(property="date_affectation", type="date" )
     *         )
     *    ),
     *    @OA\Response(response=200, description="Successful operation",@OA\JsonContent())
     * )
     */
    public function store(PositionDeviceRequest $request)
    {
        try {
            $input = $request->validated();
            $input['created_by'] = auth()->id();
            $device = Device::findOrFail($input['device_id']);
            $exists = PositionDevice::where('device_id', $input['device_id'])
                ->where('position_id', $input['position_id'])
                ->whereNull('date_fin')
                ->exists();
            if ($exists) {
                return response("Device is still attached to that position, cannot attach it again", 400);
            }
            $device->update([
                'etat_id' => 1,
            ]);
            $positiondevice = $this->repo->create($input);
            return $this->repo->passViewAfterCreated($positiondevice, 'position_has_device');
        } catch (\Exception $exception) {
            return response()->json(['error' => $exception->getMessage()], 500);
        }
    }

    /**
     * Show the specified resource.
     * @param int $id
     * @return Renderable
     * @OA\Get(
     *     path="/api/position_device/{id}",
     *     summary="Show position device",
     *     tags={"position has device"},
     *     description="show position device",
     *     @OA\Response(response=200, description="show espace details"),
     *     @OA\Parameter(
     *          description="id of position device to show",
     *          in="path",
     *          name="id",
     *          required=true,
     *          example="",
     *          @OA\Schema(
     *              type="integer",
     *              format="int64"
     *          )
     *      ),
     *  )
     */
    public function show($id)
    {
        return new PositionDeviceResource(
            $this->repo->find(
                $id
            )
        );
    }


    /**
     * @param PositionDeviceRequest
     *  * @OA\Put(
     *    path="/api/position_device/{id}",
     *    summary="Update espace",
     *    tags={"position has device"},
     *    description="update position device",
     *
     *    @OA\Parameter(
     *          description="id of position devicr to update",
     *          in="path",
     *          name="id",
     *          required=true,
     *          example="",
     *          @OA\Schema(
     *              type="integer",
     *              format="int64"
     *          )
     *          ),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *            required={"position_id","device_id"},
     *              @OA\Property(property="position_id", type="integer" ),
     *              @OA\Property(property="device_id", type="integer" ),
     *              @OA\Property(property="date_affectation", type="date" )
     *         )
     *    ),
     * @OA\Response(response=201, description="created with sucess",@OA\JsonContent())
     * )
     */
    public function update(PositionDeviceRequest $request)
    {
        try {
            $input = $request->validated();
            //  $input['updated_by'] = auth()->id();
            $position_device = $this->repo->update($input, $request['id']);
            return $this->repo->passViewAfterUpdated($position_device, 'position_has_device');
        } catch (\Exception $exception) {
            return $exception->getMessage();
        }
    }


    /**
     * @param  int  $id
     * @return JsonResponse
     * @throws Exception
     *
     *   * @OA\Delete(
     *     path="/api/position_device/{id}",
     *     summary="Delete position device",
     *     tags={"position has device"},
     *     description="delete position device",
     *     @OA\Response(response=202, description="Successful operation"),
     *     @OA\Parameter(
     *          description="id of position device to delete",
     *          in="path",
     *          name="id",
     *          required=true,
     *          example="",
     *          @OA\Schema(
     *              type="integer",
     *              format="int64"
     *          )
     *      ),
     *  )
     */
    public function destroy(int $id): JsonResponse
    {
        return $this->repo->passViewAfterDeleted($this->repo->delete($id), 'position_has_device');
    }

    // DONE // TODO change this to update date_fin and update device status to pending
    // this is similar to destroy but accepts a position_id and a device_id
    public function detachPositionDevice(int $position_id, int $device_id)
    {

        try {

            //code... this can return multiple rows
            $position_device = PositionDevice::where('position_id', $position_id)->where('device_id', $device_id)->whereNull('date_fin');
            if ($position_device->exists()) {
                $device = Device::findOrFail($device_id);
                $device->update([
                    'etat_id' => 4 // pending
                ]);
                // when date_fin is not null, device is considered detached from that position
                $position_device->update([
                    'date_fin' => date('Y-m-d h:i:s')
                ]);
            } else {
                return response("Cannot detach device from position.. the combination doesn't exist", 400);
            }

            return $this->repo->passViewAfterUpdated($position_device, 'position_has_device');
        } catch (\Exception $e) {
            //throw $th;
            return $e->getMessage();
        }
    }

    public function getPositions()
    {
        try {
            $position_devices =  Position::with('attachedDevices')->get();
            return $position_devices;
        } catch (\Exception $exception) {
            return $exception->getMessage();
        }
    }
    public function getPositionsIndices(int $position_id)
    {
        try {
            $position_devices = PositionDevice::where('position_id', $position_id)->get('device_id');
            $array = [];
            foreach ($position_devices as $position_device) {
                $device = Device::find($position_device->device_id);
                if ($device) {
                    array_push($array, $device->device_serial_id);
                }
            }
            $distinct_serial_ids = DeviceSerialHasIndex::whereIn('device_serial_id', $array)
                ->select('indice_id', 'device_serial_id')
                ->groupBy('indice_id')
                ->with('indice')
                ->get();
            return $distinct_serial_ids;
        } catch (\Exception $exception) {
            return $exception->getMessage();
        }
    }
}
