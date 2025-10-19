<?php

namespace Modules\Zones\Http\Controllers;

use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Zones\Entities\Zone;
use Modules\Zones\Http\Requests\ZoneRequest;
use Modules\Zones\Repositories\ZonesRepository;

class ZonesController extends Controller
{
    /**
     * @var ZonesRepository
     */
    private $repo;
    public function __construct()
    {
        $this->repo = resolve(ZonesRepository::class);
    }

    /**
     * Get all SubDevices by Device ID
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     * @OA\Get(
     *     path="/api/devices/{idDevice}/subdevices",
     *     summary="Get list of subdevices for a specific device",
     *     tags={"Subdevice"},
     *     description="Returns a list of subdevices for the specified device",
     *     @OA\Parameter(
     *         name="idDevice",
     *         in="path",
     *         description="ID of the device",
     *         required=true,
     *         @OA\Schema(
     *             type="integer",
     *             format="int64"
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Successful operation",
     *         @OA\JsonContent(
     *             type="array",
     *             @OA\Items(ref="#/components/schemas/SubDevice")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Device not found"
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="Internal Server Error"
     *     )
     * )
     */
    public function getZonesGateway(Request $request)
    {
        try {
            $zones = $this->repo->where('sub_device_id', $request->sub_device_id)->get();
            return response()->json($zones, 200);
        } catch (\Exception $exception) {
            return response()->json(['error' => $exception->getMessage()], 500);
        }
    }
    /**
     * Store SubDevice
     * @param ZoneRequest $request
     * @return \Illuminate\Http\JsonResponse
     * @OA\Post(
     *    path="/api/devices/add_sub_device",
     *    summary="Store new subdevice",
     *    tags={"Subdevice"},
     *    description="Create a new subdevice",
     *    @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *            required={"device_id","name","nature","source"},
     *            @OA\Property(property="device_id", type="integer", example=1),
     *            @OA\Property(property="name", type="string", example="SubDeviceName"),
     *            @OA\Property(property="nature", type="string", example="TypeNature"),
     *            @OA\Property(property="source", type="string", example="SourceName"),
     *         ),
     *    ),
     *    @OA\Response(
     *         response=200,
     *         description="Successful operation",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="id", type="integer", example=1),
     *             @OA\Property(property="device_id", type="integer", example=1),
     *             @OA\Property(property="name", type="string", example="SubDeviceName"),
     *             @OA\Property(property="nature", type="string", example="TypeNature"),
     *             @OA\Property(property="source", type="string", example="SourceName"),
     *             @OA\Property(property="created_at", type="string", format="date-time"),
     *             @OA\Property(property="updated_at", type="string", format="date-time"),
     *         )
     *    ),
     *    @OA\Response(
     *         response=400,
     *         description="Bad Request"
     *    ),
     *    @OA\Response(
     *         response=500,
     *         description="Internal Server Error"
     *    )
     * )
     */
    public function storeZoneGateway(ZoneRequest $request)
    {
        try {
            $input = $request->validated();
            $exist = $this->repo->where('id', $input['id'])->first();
            if ($exist) {
                \DB::table('data_collection')->where('zone_id', $input['id'])->delete();
                $this->repo->delete($input['id']);
            }

            $zone = $this->repo->create($input);

            return response()->json($zone, 201);
        } catch (\Exception $exception) {

            return response()->json(['error' => 'Server error', 'msg' => $exception->getMessage()], 500);
        }
    }
}
