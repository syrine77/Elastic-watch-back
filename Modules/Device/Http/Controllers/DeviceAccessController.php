<?php

namespace Modules\Device\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Device\Entities\DeviceAccess;

class DeviceAccessController extends Controller
{
    public function index()
    {
        return DeviceAccess::orderBy('created_at', 'desc')->get();
    }

    public function store(Request $request)
    {
        $request->validate([
            'subdevice_id' => 'required|integer',
            'action' => 'required',
        ]);
        //get device id from sub device model
        //user id from auth
        $deviceAccess = DeviceAccess::create($request->all());

        return response()->json($deviceAccess, 201);
    }

    public function showByDeviceId($deviceId)
    {
        $deviceAccesses = DeviceAccess::where('device_id', $deviceId)->get();
        return response()->json($deviceAccesses);
    }

    public function showByUserId($userId)
    {
        $deviceAccesses = DeviceAccess::where('user_id', $userId)->get();
        return response()->json($deviceAccesses);
    }

    public function showBySubDeviceId($subDeviceId)
    {
        $deviceAccesses = DeviceAccess::where('subdevice_id', $subDeviceId)->get();
        return response()->json($deviceAccesses);
    }

    public function getCurrentUserId()
    {
        $userId = auth()->id();

        return response()->json(['user_id' => $userId]);
    }
}
