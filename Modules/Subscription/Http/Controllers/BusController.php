<?php

namespace Modules\Subscription\Http\Controllers;

use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Subscription\Entities\Bus;

class BusController extends Controller
{
    /**
     * Display a listing of the resource.
     * @return Renderable
     */
    public function index()
    {
        return Bus::orderBy('created_at', 'desc')->get();
    }


    /**
     * Store a newly created resource in storage.
     * @param Request $request
     * @return Renderable
     */
    public function store(Request $request)
    {
        try {
            //code...

            $request->validate([
                'label' => 'required|string',
                'plate_number' => 'required|string',
                'type' => 'required|string',
                'capacity' => 'required|integer',
            ]);

            Bus::create([
                "label" => $request->label,
                "plate_number" => $request->plate_number,
                "type" => $request->type,
                "capacity" => $request->capacity,
                "longitude" => isset($request['longitude']) ? $request->longitude : null,
                "latitude" => isset($request['latitude']) ? $request->latitude : null,

            ]);

            return response()->json("success", 200);
        } catch (\Throwable $th) {
            //throw $th;
            return $th->getMessage();
        }
    }

    /**
     * Show the specified resource.
     * @param int $id
     * @return Renderable
     */
    public function show($id)
    {
        try {
            //code...
            $bus = Bus::findOrFail($id);
            return $bus;
        } catch (\Throwable $th) {
            //throw $th;
            return $th->getMessage();
        }
    }



    /**
     * Update the specified resource in storage.
     * @param Request $request
     * @param int $id
     * @return Renderable
     */
    public function update(Request $request)
    {
        try {
            //code...
            $request->validate([
                'label' => 'required|string',
                'plate_number' => 'required|string',
                'type' => 'required|string',
                'capacity' => 'required|integer',

            ]);

            $bus = Bus::findOrFail($request->id)
                ->update([
                    "label" => $request->label,
                    "plate_number" => $request->plate_number,
                    "type" => $request->type,
                    "capacity" => $request->capacity,
                    "longitude" => isset($request['longitude']) ? $request->longitude : null,
                    "latitude" => isset($request['latitude']) ? $request->latitude : null,

                ]);

            return response()->json("success", 200);
        } catch (\Throwable $th) {
            //throw $th;
            return $th->getMessage();
        }
    }

    /**
     * Remove the specified resource from storage.
     * @param int $id
     * @return Renderable
     */
    public function destroy($id)
    {
        try {
            //code...
            Bus::findOrFail($id)->delete();
            return response()->json('sucsess', 200);
        } catch (\Throwable $th) {
            //throw $th;
            return $th->getMessage();
        }
    }
}
