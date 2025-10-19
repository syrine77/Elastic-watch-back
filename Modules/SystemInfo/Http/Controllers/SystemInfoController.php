<?php

namespace Modules\SystemInfo\Http\Controllers;

use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Log;
use Modules\Device\Entities\Scopes\DeviceScope;
use Modules\Position\Entities\Position;
use Modules\Position\Entities\PositionDevice;
use Modules\SystemInfo\Entities\SystemInfo;

class SystemInfoController extends Controller
{
    /**
     * Display a listing of the resource.
     * @return Renderable
     */
    public function index(Request $request)
    {
        try {
            //code...
            $systeminfos = SystemInfo::orderBy('created_at', 'desc')->with('device')->with('position')->paginate(
                $request->input('perPage')
            );

            return $systeminfos;
        } catch (\Exception $e) {
            return $e->getMessage();
        }
    }

    /**
     * Show the form for creating a new resource.
     * @return Renderable
     */
    public function create(Request $request)
    {
        try {
            //code...
            $data = $request->all();
            Log::Info($data);
            $position = PositionDevice::where('device_id', '=', $request->device_id)->first();
            SystemInfo::create([
                'device_id' => $request->device_id,
                'position_id' => $position->position_id,
                'message' => $request->message,
                'type' => $request->type,
                'data_created_at' => $request->data_created_at,
                'level' => $request->level,
            ]);

            return response()->json(['message' => 'Données créées avec succès'], 201);
        } catch (\Exception $e) {
            return $e->getMessage();
        }
    }

    /**
     * Store a newly created resource in storage.
     * @param Request $request
     * @return Renderable
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Show the specified resource.
     * @param int $id
     * @return Renderable
     */
    public function show($id)
    {
        return view('systeminfo::show');
    }

    /**
     * Show the form for editing the specified resource.
     * @param int $id
     * @return Renderable
     */
    public function edit($id)
    {
        return view('systeminfo::edit');
    }

    /**
     * Update the specified resource in storage.
     * @param Request $request
     * @param int $id
     * @return Renderable
     */
    public function update(Request $request, $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     * @param int $id
     * @return Renderable
     */
    public function destroy($id)
    {
        //
    }
}
