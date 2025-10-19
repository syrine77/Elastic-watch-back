<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Modules\DataCollection\Entities\DataCollection;
use App\Services\TenantService;
use App\Models\Tenant;
use Illuminate\Support\Facades\Log;

class CheckMotionDetectionTimeout extends Command
{
    protected $signature = 'check:server-Motion-timeout';
    protected $description = 'Check AI motion timeout for each tenant';


    public function handle()
{
    Log::info("Running AI Motion timeout check for all tenants...");

    $tenants = Tenant::all();

    foreach ($tenants as $tenant) {
        TenantService::switchToTenant($tenant);
        Log::info("tenant : " . json_encode($tenant));

        try {
            $thresholdTime = now()->subMinutes(3);  // 3 minutes ago
            Log::info("thresholdTime : {$thresholdTime}");

            // Récupérer tous les devices uniques qui ont des enregistrements server_Motion (on ou off)
            $devicePositions = DataCollection::where(function($query) {
                    $query->whereRaw("JSON_CONTAINS(valeur, '{\"server_Motion\":\"on\"}')")
                          ->orWhereRaw("JSON_CONTAINS(valeur, '{\"server_Motion\":\"off\"}')");
                })
                ->select('device_id', 'position_id')
                ->distinct()
                ->get();

            Log::info("Found " . $devicePositions->count() . " unique device-position combinations");

            foreach ($devicePositions as $devicePosition) {
                // Pour chaque combinaison device_id/position_id, récupérer le dernier enregistrement
                $lastRecord = DataCollection::where('device_id', $devicePosition->device_id)
                    ->where(function ($query) use ($devicePosition) {
                        if ($devicePosition->position_id !== null) {
                            $query->where('position_id', $devicePosition->position_id);
                        } else {
                            $query->whereNull('position_id');
                        }
                    })
                    ->where(function($query) {
                        $query->whereRaw("JSON_CONTAINS(valeur, '{\"server_Motion\":\"on\"}')")
                              ->orWhereRaw("JSON_CONTAINS(valeur, '{\"server_Motion\":\"off\"}')");
                    })
                    ->latest('created_at')
                    ->first();

                if (!$lastRecord) {
                    continue;
                }

                // Décoder le JSON
                $lastRecordValeur = json_decode($lastRecord->valeur, true);

                Log::info("Processing device_id: {$devicePosition->device_id}, position_id: " . ($devicePosition->position_id ?? 'null'));
                Log::info("Last record valeur: {$lastRecord->valeur}, created_at: {$lastRecord->created_at}");

                // Vérifier si le dernier enregistrement est valide
                if (!$lastRecordValeur || !isset($lastRecordValeur['server_Motion'])) {
                    Log::info("Invalid JSON or missing server_Motion field");
                    continue;
                }

                // Conditions pour injecter un "off" :
                // 1. Le dernier enregistrement est "on"
                // 2. Il a été créé il y a plus de 3 minutes
                if (
                    $lastRecordValeur['server_Motion'] === 'on' &&
                    $lastRecord->created_at < $thresholdTime
                ) {
                    // Prévenir l'insertion de "off" pour position null si une position spécifique existe
                    if ($devicePosition->position_id === null) {
                        $hasSpecificPosition = DataCollection::where('device_id', $devicePosition->device_id)
                            ->whereNotNull('position_id')
                            ->where(function($query) {
                                $query->whereRaw("JSON_CONTAINS(valeur, '{\"server_Motion\":\"on\"}')")
                                      ->orWhereRaw("JSON_CONTAINS(valeur, '{\"server_Motion\":\"off\"}')");
                            })
                            ->exists();

                        if ($hasSpecificPosition) {
                            Log::info("Specific position exists, skipping null position");
                            continue;
                        }
                    }

                    // Injecter l'enregistrement "off"
                    DataCollection::create([
                        'device_id' => $devicePosition->device_id,
                        'position_id' => $devicePosition->position_id,
                        'indice_id' => 4,
                        'valeur' => json_encode(["server_Motion" => "off"], JSON_UNESCAPED_UNICODE),
                    ]);

                    Log::info("Inserted 'off' for Device: {$devicePosition->device_id}, Position: " . ($devicePosition->position_id ?? 'NULL'));
                } else {
                    Log::info("Conditions not met - server_Motion: {$lastRecordValeur['server_Motion']}, age: " .
                             ($lastRecord->created_at < $thresholdTime ? 'old enough' : 'too recent'));
                }
            }
        } catch (\Exception $e) {
            Log::error("Error processing Tenant {$tenant->name}: " . $e->getMessage());
        }
    }
}
}
