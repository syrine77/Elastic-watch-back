<?php

namespace Modules\Subscription\Http\Controllers;

use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Subscription\Entities\Driver;

class DriverController extends Controller
{
    /**
     * Display a listing of the resource.
     * @return Renderable
     */
    public function index()
    {
        return Driver::orderBy('created_at', 'desc')->get();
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
            $validatedData = $request->validate([
                'name' => 'required|string',
                'email' => 'required|email|unique:drivers,email',
                'type' => 'required|string',
                'phone' => 'required|integer',

            ]);

            Driver::create($validatedData);

            return response()->json("success", 200);
        } catch (\Illuminate\Validation\ValidationException $e) {
            // Renvoyer l'erreur de validation avec un statut 422
            return response()->json([
                'message' => 'The email must be unique',
            ], 422);
        } catch (\Throwable $th) {
            // Gestion des autres exceptions
            return response()->json([
                'message' => 'An error occurred',
                'error' => $th->getMessage()
            ], 500);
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
            $driver = Driver::findOrFail($id);
            return $driver;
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
                'name' => 'required|string',
                'email' => 'required|email',
                'type' => 'required|string',
                'phone' => 'required|integer',
                'id' => 'required|integer'
            ]);
            $exist = Driver::where('email', $request->email)
                ->where('id', '!=', $request->id)
                ->get();
            if ($exist->isNotEmpty()) {
                return response()->json([
                    'message' => 'Driver exist with this email.',
                    'driver' => $exist
                ], 422);
            }
            $driver = Driver::findOrFail($request->id)
                ->update([
                    "name" => $request->name,
                    "email" => $request->email,
                    "type" => $request->type,
                    "phone" => $request->phone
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
            Driver::findOrFail($id)->delete();
            return response()->json('sucsess', 200);
        } catch (\Throwable $th) {
            //throw $th;
            return $th->getMessage();
        }
    }
}
