<?php

namespace Modules\SubDevice\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Device\Entities\Device;
use Modules\Device\Entities\Scopes\DeviceScope;
use Modules\SubDevice\Entities\Scopes\SubDeviceScope;
use Modules\SubDevice\Entities\SubDevice;
use Modules\SubDevice\Http\Requests\SubDeviceRequest;
use Modules\SubDevice\Repositories\SubDeviceRepository;

class SubDeviceController extends Controller
{

    /**
     * @var SubDeviceRepository
     */

    private $repo;

    public function __construct()
    {
        $this->repo = resolve(SubDeviceRepository::class);
    }
    public function index()
    {
        return SubDevice::orderBy('created_at', 'desc')->get();
    }
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required',
            'type' => 'required',
            'device_id' => 'required|integer',
        ]);

        $subDevices = SubDevice::create($request->all());

        return response()->json($subDevices, 200);
    }
    public function showById($subdevice_id)
    {
        $subDevice = SubDevice::findOrFail($subdevice_id);
        return response()->json($subDevice);;
    }
    public function storeSubDeviceGateway(SubDeviceRequest $request)
    {
        try {
            $input = $request->validated();
            $subdevice = $this->repo->create($input);
            return response()->json($subdevice, 200);
        } catch (\Exception $exception) {
            return response()->json(['error' => $exception->getMessage()], 500);
        }
    }

    public function getSubDeviceGateway(Request $request)
    {
        try {
            $device = Device::withoutGlobalScope(DeviceScope::class)->findOrFail($request->subdevice_id);
            if ($device && $device->token != $request->token) {
                return response()->json('You are not authenticated', 400);
            }
            $subDevices = SubDevice::withoutGlobalScope(SubDeviceScope::class)
                ->where('device_id', $request->subdevice_id)
                ->get();

            return response()->json($subDevices, 200);
        } catch (\Exception $exception) {
            return response()->json(['error' => $exception->getMessage()], 500);
        }
    }
    public function attachSubdeviceToPosition(Request $request)
    {
        try {
            $subDevice = SubDevice::withoutGlobalScope(SubDeviceScope::class)->findOrFail($request->subdevice_id);
            $subDevice->update([
                'position_id' => $request->position_id
            ]);
            return response()->json(['message' => 'Subdevice position updated successfully.'], 200);
        } catch (\Throwable $th) {
            return response()->json(['error' => 'An error occurred while updating the subdevice position.', 'err' => $th->getMessage()], 500);
        }
    }
    public function detachSubdeviceFromPosition(Request $request)
    {
        try {
            $subDevice = SubDevice::withoutGlobalScope(SubDeviceScope::class)->findOrFail($request->subdevice_id);
            $subDevice->update([
                'position_id' => null
            ]);
            return response()->json(['message' => 'Subdevice position updated successfully.'], 200);
        } catch (\Throwable $th) {
            return response()->json(['error' => 'An error occurred while updating the subdevice position.', 'err' => $th->getMessage()], 500);
        }
    }
    public function getUnattachedSubDevices($device_id)
    {
        // Fetch all subdevices where position_id is null
        $unattachedSubDevices = SubDevice::withoutGlobalScope(SubDeviceScope::class)
            ->where('device_id', $device_id)
            ->whereNull('position_id')
            ->get();

        return response()->json($unattachedSubDevices, 200);
    }
}
