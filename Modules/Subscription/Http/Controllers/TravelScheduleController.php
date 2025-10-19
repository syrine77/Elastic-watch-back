<?php

namespace Modules\Subscription\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Subscription\Entities\TravelSchedule;

class TravelScheduleController extends Controller
{
    public function index()
    {
        return TravelSchedule::orderBy('created_at', 'desc')->get();
    }
    public function store(Request $request)
    {
        try {
            $request->validate([
                'source' => 'required|string',
                'destination' => 'required|string',
                'departure_date' => 'required|date',
                'estimated_arrival_date' => 'required|date',
                'actual_arrival_date' => 'date',
                'driver_id' => 'required|int',
                'bus_id' => 'required|int',

            ]);
            TravelSchedule::create([
                "source" => $request->source,
                "destination" => $request->destination,
                "departure_date" => $request->departure_date,
                "estimated_arrival_date" => $request->estimated_arrival_date,
                "actual_arrival_date" => $request->actual_arrival_date,
                "driver_id" => $request->driver_id,
                "bus_id" => $request->bus_id,
            ]);
            return response()->json("success", 200);
        } catch (\Throwable $th) {
            return $th->getMessage();
        }
    }
    public function show($id)
    {
        try {
            $travel = TravelSchedule::findOrFail($id);
            return $travel;
        } catch (\Throwable $th) {
            return $th->getMessage();
        }
    }
    public function update(Request $request)
    {
        try {
            $request->validate([
                'source' => 'required|string',
                'destination' => 'required|string',
                'departure_date' => 'required|date',
                'estimated_arrival_date' => 'required|date',
                'actual_arrival_date' => 'date',
                'driver_id' => 'required|int',
                'bus_id' => 'required|int',
            ]);
            $travel = TravelSchedule::findOrFail($request->id)
                ->update([
                    "source" => $request->source,
                    "destination" => $request->destination,
                    "departure_date" => $request->departure_date,
                    "estimated_arrival_date" => $request->estimated_arrival_date,
                    "actual_arrival_date" => $request->actual_arrival_date,
                    "driver_id" => $request->driver_id,
                    "bus_id" => $request->bus_id,
                ]);
            return response()->json("success", 200);
        } catch (\Throwable $th) {
            return $th->getMessage();
        }
    }
    public function destroy($id)
    {
        try {
            TravelSchedule::findOrFail($id)->delete();
            return response()->json('sucsess', 200);
        } catch (\Throwable $th) {
            return $th->getMessage();
        }
    }
}
