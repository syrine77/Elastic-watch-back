<?php

namespace Modules\Subscription\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Subscription\Entities\Passenger;

class PassengerController extends Controller
{
    public function index()
    {
        return Passenger::orderBy('created_at', 'desc')->get();
    }
    public function store(Request $request)
    {
        try {
            // Valider la requête
            $validatedData = $request->validate([
                'name' => 'required|string',
                'email' => 'required|email|unique:passenger,email',
                'cin' => 'required|numeric',
                'phone' => 'nullable|numeric'
            ]);

            // Créer le passager après validation
            Passenger::create($validatedData);

            return response()->json("success", 200);
        } catch (\Illuminate\Validation\ValidationException $e) {
            // Renvoyer l'erreur de validation avec un statut 422
            return response()->json([
                'message' => 'Validation Error',
                'errors' => $e->errors()
            ], 422);
        } catch (\Throwable $th) {
            // Gestion des autres exceptions
            return response()->json([
                'message' => 'An error occurred',
                'error' => $th->getMessage()
            ], 500);
        }
    }
    public function show($id)
    {
        try {
            $passenger = Passenger::findOrFail($id);
            return $passenger;
        } catch (\Throwable $th) {
            return $th->getMessage();
        }
    }
    public function update(Request $request)
    {
        try {
            //code...
            $request->validate([
                'name' => 'required|string',
                'email' => 'required|string',
                'cin' => 'required|numeric',
                'phone' => 'numeric'

            ]);
            $exist = Passenger::where('email', $request->email)
                ->where('id', '!=', $request->id)
                ->get();

            if ($exist->isNotEmpty()) {
                return response()->json([
                    'message' => 'Passenger exist with this email.',
                ], 422);
            }
            $passenger = Passenger::findOrFail($request->id)
                ->update([
                    "name" => $request->name,
                    "email" => $request->email,
                    'cin' => $request->cin,
                    'phone' => isset($request->phone) ? $request->phone : null
                ]);

            return response()->json("success", 200);
        } catch (\Throwable $th) {
            //throw $th;
            return $th->getMessage();
        }
    }
    public function destroy($id)
    {
        try {
            Passenger::findOrFail($id)->delete();
            return response()->json('sucsess', 200);
        } catch (\Throwable $th) {
            return $th->getMessage();
        }
    }
}
