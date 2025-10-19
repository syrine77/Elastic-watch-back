<?php

namespace Modules\Subscription\Http\Controllers;

use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Modules\Device\Entities\Device;
use Modules\Subscription\Entities\Access;
use Modules\Subscription\Entities\Badge;

class AccessController extends Controller
{
    /**
     * Display a listing of the resource.
     * @return Renderable
     */
    public function index()
    {
        return Access::orderBy('created_at', 'desc')->get();
    }

    public function all()
    {
        $data = DB::select('
        SELECT
            access.id as id, access.created_at as date,
            subscription.start_date as subscription_start_date, subscription.end_date as subscription_end_date, subscription.id as subscription_id,
            bus.label as bus_label, bus.plate_number as bus_plate_number,
            stations.label as station_label, stations.number as station_number,
            passenger.name as passenger_name, passenger.email as passenger_email,
            badge.rfid as badge_rfid

        FROM access

        join subscription on access.subscription_id = subscription.id
        join bus on access.bus_id = bus.id
        join stations on access.station_id = stations.id
        join passenger on access.passenger_id = passenger.id
        join badge on access.badge_id = badge.id
        order by access.created_at Desc;
        ');

        return $data;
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
                'device_id' => 'required|int',
                'bus_id' => 'int',
                'subscription_id' => 'int',
                'station_id' => 'int',
                'passenger_id' => 'int',
                'rfid' => 'required|string',

            ]);

            if (! isset($request['bus_id'])) {
                // find the bus id from the device
                $busId = Device::findOrFail($request->device_id)->attachedToBus->bus->id; //->with('attachedToBus');
            }
            if (! isset($request['subscription_id'])) {
                // find the subscription id from the badge

                // key-value
                $subscriptionId = Badge::where('rfid', $request->rfid)
                    ->join('subscription', 'badge.id', '=', 'subscription.badge_id')
                    ->where('end_date', '>=', now())
                    ->selectRaw('subscription.id as subscription_id')
                    ->first()->subscription_id;
            }

            if (! isset($request['station_id'])) {
                // find the station_id from the device/bus location

                // setting stationId To 1 for now // todo update// important

            }

            if (! isset($request['passenger_id'])) {
                // find the passenger_id from the badge

                // key-value
                $passengerId = Badge::where('rfid', $request->rfid)
                    ->join('subscription', 'badge.id', '=', 'subscription.badge_id')
                    ->where('end_date', '>=', now())
                    ->join('passenger', 'subscription.passenger_id', '=', 'passenger.id')
                    ->selectRaw('passenger.id as passenger_id')
                    ->first()->passenger_id;
            }

            $badge_id = Badge::where('rfid', $request->rfid)->firstOrFail()->id;


            Access::create([
                "subscription_id" => isset($request['subscription_id']) ? $request->subscription_id : $subscriptionId,
                "bus_id" => isset($request['bus_id']) ? $request->bus_id : $busId,
                "passenger_id" => isset($request['passenger_id']) ? $request->passenger_id : $passengerId,
                "station_id" =>  1, // isset($request['station_id'])? $request->station_id: $stationId,
                "badge_id" => $badge_id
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
            $access = Access::findOrFail($id);
            return $access;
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
                'source' => 'required|string',
                'destination' => 'required|string',
                'departure_date' => 'required|date',
                'estimated_arrival_date' => 'required|date',
                'actual_arrival_date' => 'required|date',
                'driver_id' => 'required|int',
                'bus_id' => 'required|int',

            ]);

            $access = Access::findOrFail($request->id)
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
            Access::findOrFail($id)->delete();
            return response()->json('sucsess', 200);
        } catch (\Throwable $th) {
            //throw $th;
            return $th->getMessage();
        }
    }
}
