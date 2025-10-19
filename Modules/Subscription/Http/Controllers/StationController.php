<?php

namespace Modules\Subscription\Http\Controllers;

use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Subscription\Entities\Station;

class StationController extends Controller
{
    /**
     * Display a listing of the resource.
     * @return Renderable
     */
    public function index()
    {
        return Station::orderBy('created_at', 'desc')->get();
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
                'number' => 'required|integer',
                'type' => 'required|string',
                'longitude' => 'required',
                'latitude' => 'required',

            ]);

            Station::create([
                "label" => $request->label,
                "number" => $request->number,
                "type" => $request->type,
                "longitude" => $request->longitude,
                'latitude' => $request->latitude,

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
            $station = Station::findOrFail($id);
            return $station;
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
                'number' => 'required|numeric',
                'type' => 'required|string',
                'longitude' => 'required',
                'latitude' => 'required',

            ]);

            $station = Station::findOrFail($request->id)
                ->update([
                    "label" => $request->label,
                    "number" => $request->number,
                    "type" => $request->type,
                    "longitude" => $request->longitude,
                    'latitude' => $request->latitude,
                ]);

            return response()->json("success", 200);
        } catch (\Exception $exception) {
            //throw $th;
            return $exception->getMessage();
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
            Station::findOrFail($id)->delete();
            return response()->json('sucsess', 200);
        } catch (\Throwable $th) {
            //throw $th;
            return $th->getMessage();
        }
    }
}
