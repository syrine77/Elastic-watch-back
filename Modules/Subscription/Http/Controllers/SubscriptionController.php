<?php

namespace Modules\Subscription\Http\Controllers;

use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Subscription\Entities\Badge;
use Modules\Subscription\Entities\Subscription;

class SubscriptionController extends Controller
{
    /**
     * Display a listing of the resource.
     * @return Renderable
     */
    public function index()
    {
        return Subscription::with('passenger')->with('badge')->orderBy('created_at', 'desc')->get();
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
                'start_date' => 'required|date',
                'end_date' => 'required|date',
                'passenger_id' => 'required|integer',
                'badge_id' => 'required|integer',
                'price' => 'integer'
            ]);

            $subscription = Subscription::where('badge_id', '=', $request->badge_id)->where('passenger_id', '=', $request->passenger_id)->first();

            if ($subscription) {
                # code...
                if ($subscription->isActive) {
                    return response()->json(['error' => 'Subscription is active'], 404);
                } else {
                    # code...
                    return response()->json(['error' => 'Subscription exists'], 404);
                }
            } else {
                # code...
                $created = Subscription::create([
                    'start_date' => $request->start_date,
                    'end_date' => $request->end_date,
                    'badge_id' => $request->badge_id,
                    'passenger_id' => $request->passenger_id,
                    'price' => isset($request['price']) ? $request->price : 5
                ]);
                return response($created, 200);
            }
        } catch (\Throwable $th) {
            //throw $th;
            return $th->getMessage();
        }
    }

    public function getActiveSubscriptionsBadges()
    {
        try {
            //code...
            $badgeNames = Subscription::where('end_date', '>', now())->with('badge')->get()
                ->pluck('badge.rfid')
                ->flatten()
                ->unique()
                ->values();

            return $badgeNames; // return array 

            //$badgeNames = $badgeNames->implode(', ');
            //return response()->json(['badgeNames' => $badgeNames]); // return json with key= badgeNames and value = array of rfids

            //$badgeNames = $badgeNames->values()->mapWithKeys(function ($rfid, $key) {
            //    return [$key + 1 => $rfid];
            //});
            //return response()->json($badgeNames); // return json with keys numbers and values as rfids
        } catch (\Throwable $th) {
            //throw $th;
            return $th->getMessage();
        }
    }

    public function getUnusedBadges()
    {
        try {
            //code...
            $badgeNames = Subscription::where('end_date', '>', now())->with('badge')->get()
                ->pluck('badge.rfid')
                ->flatten()
                ->unique()
                ->values();

            $unusedBadges = Badge::whereNotIn('rfid', $badgeNames)->get();
            return $unusedBadges; // return array 

            //$badgeNames = $badgeNames->implode(', ');
            //return response()->json(['badgeNames' => $badgeNames]); // return json with key= badgeNames and value = array of rfids

            //$badgeNames = $badgeNames->values()->mapWithKeys(function ($rfid, $key) {
            //    return [$key + 1 => $rfid];
            //});
            //return response()->json($badgeNames); // return json with keys numbers and values as rfids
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
            $subscription = Subscription::findOrFail($id);
            return $subscription;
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
                'start_date' => 'required|date',
                'end_date' => 'required|date',
                'badge_id' => 'required|integer',
                'passenger_id' => 'required|integer',
                'price' => 'integer'
            ]);

            $subscription = Subscription::findOrFail($request->id)
                ->update([
                    'start_date' => $request->start_date,
                    'end_date' => $request->end_date,
                    'badge_id' => $request->badge_id,
                    'passenger_id' => $request->passenger_id,

                    'price' => isset($request['price']) ? $request->price : null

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
            Subscription::findOrFail($id)->delete();
            return response()->json('sucsess', 200);
        } catch (\Throwable $th) {
            //throw $th;
            return $th->getMessage();
        }
    }
}
