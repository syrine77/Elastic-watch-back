<?php

namespace Modules\DataCollection\Http\Controllers;

use Carbon\Carbon;
use Modules\DataCollection\Entities\SystemError;
use Illuminate\Routing\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Modules\Device\Entities\Device;
use Modules\Indice\Entities\Indice;
use Modules\Position\Entities\PositionDevice;

class SystemErrorController extends Controller
{
    public function index(Request $request)
    {
        try {
            $perPage = $request->filled('perPage') ? $request->perPage : 10;
            $query = SystemError::withoutGlobalScopes()->with('device', 'position')->where('type_error', $request->type_error)->orderBy('created_at', 'desc');

            // Apply filters
            if ($request->filled('device_id')) {
                $query = $query->where('device_id', (int) $request->device_id);
            }
            if ($request->filled('indice_id')) {
                $indice = Indice::withoutGlobalScopes()->findOrFail($request->indice_id);
                $query = $query->whereRaw("
                JSON_VALID(valeur)
                AND JSON_CONTAINS_PATH(valeur, 'one', '$.\"{$indice->code}\"')
            ");
            }
             if ($request->filled('start_date') && $request->filled('end_date')) {
                $startDate = Carbon::parse($request->start_date)->startOfDay();
                $endDate = Carbon::parse($request->end_date)->endOfDay();
                $query = $query->whereBetween('created_at', [$startDate, $endDate]);
            }

            // Fetch data with pagination
            $data = $query->paginate($perPage);

            // Process each record to map keys in the JSON field
            $data->getCollection()->transform(function ($item) {
                if (isset($item->valeur)) {
                    $valeur = json_decode($item->valeur, true);

                    if (is_array($valeur)) {
                        foreach ($valeur as $key => $value) {
                            // Find the Indice based on the key (code)
                            $indice = Indice::withoutGlobalScopes()->whereRaw('LOWER(code) = ?', [strtolower($key)])->first();

                            if ($indice) {
                                // Replace the key with the Indice's designation
                                $valeur[$indice->designation] = $value;
                                unset($valeur[$key]);
                            }
                        }
                    }

                    // Update the `valeur` field with the modified JSON
                    $item->valeur = json_encode($valeur);
                }

                return $item;
            });

            return $data;
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }
    public static function store($device_id, $message)
    {
        try {
            $device = Device::withoutGlobalScopes()->findOrFail($device_id);

            $current_position = PositionDevice::where('device_id', $device->id)
                ->whereNull('date_fin')
                ->first();

            $current_position_id = optional($current_position)->position_id;

            $error = SystemError::create([
                'device_id' => $device->id,
                'position_id' => $current_position_id,
                'valeur' => json_encode([]),
                'type' => $device->type,
                'message' => $message,
            ]);
            return $error; // ✅ Return the created model
        } catch (\Throwable $th) {
            Log::error("Failed to store system error: " . $th->getMessage());
            return null; // Or handle gracefully
        }
    }
    public function show($id)
    {
        $systemError = SystemError::withoutGlobalScopes()->find($id);
        if (!$systemError) {
            return response()->json(['message' => 'System error not found'], 404);
        }
        return response()->json($systemError);
    }
    public function destroy($id)
    {
        $systemError = SystemError::withoutGlobalScopes()->find($id);

        if (!$systemError) {
            return response()->json(['message' => 'System error not found'], 404);
        }

        $systemError->delete();

        return response()->json(['message' => 'System error deleted successfully'], 200);
    }
}
