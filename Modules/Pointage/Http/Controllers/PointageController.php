<?php

namespace Modules\Pointage\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Modules\Pointage\Entities\Badge;
use Modules\Pointage\Entities\AffectationBadge;
use Modules\Pointage\Entities\PointageBadge;
use Modules\Pointage\Entities\PointageBadgeAnomaly;
use Modules\Pointage\API\PointageBadgeResource;
use Modules\Pointage\Entities\PointageBadgeText;
use Modules\Pointage\Entities\AccessAttempt;

class PointageController extends Controller
{   

     /**
     * Vérifier si un badge est autorisé à utiliser un port spécifique
     */
    private function isBadgeAuthorizedForPort($badgeId, $portId)
    {
        // Vérifier dans la table de liaison badge_badge_port
        $authorization = DB::table('badge_badge_port')
            ->where('badge_id', $badgeId)
            ->where('badge_port_id', $portId)
            ->exists();

        Log::info('Port authorization check', [
            'badge_id' => $badgeId,
            'port_id' => $portId,
            'authorized' => $authorization
        ]);

        return $authorization;
    }

    /**
     * Obtenir la liste des ports autorisés pour un badge
     */
    private function getAuthorizedPortsForBadge($badgeId)
    {
        return DB::table('badge_badge_port')
            ->join('badge_ports', 'badge_badge_port.badge_port_id', '=', 'badge_ports.id')
            ->where('badge_badge_port.badge_id', $badgeId)
            ->select('badge_ports.id', 'badge_ports.label', 'badge_ports.code')
            ->get();
    }

    /**
     * ✅ NOUVELLE MÉTHODE: Obtenir les informations du port
     */
    private function getPortInfo($portId)
    {
        return DB::table('badge_ports')
            ->where('id', $portId)
            ->select('id', 'label', 'code')
            ->first();
    }

    /**
     * ✅ NOUVELLE MÉTHODE: Obtenir l'utilisateur associé à un badge
     */
    private function getUserFromBadgeAffectation($badgeId, $pointageDate)
    {
        $affectation = AffectationBadge::where('badge_id', $badgeId)
            ->where(function ($query) use ($pointageDate) {
                $query->whereNull('date_fin_affectation')
                    ->orWhere(function ($query) use ($pointageDate) {
                        $query->whereDate('date_affectation', '<=', $pointageDate)
                            ->whereDate('date_fin_affectation', '>=', $pointageDate);
                    });
            })
            ->with('user')
            ->first();

        return $affectation ? $affectation->user : null;
    }

    public function store(Request $request)
    {
        try {
            $validatedData = $request->validate([
                'rfid' => 'required_without:badge_id|string',
                'badge_id' => 'required_without:rfid|integer|exists:badges,id',
                'user_id' => 'nullable|integer|exists:users,id',
                'date' => 'required|date',
                'sens' => 'required|string|in:ENTREE,SORTIE,IN,OUT,in,out',
                'port' => 'required|integer|exists:badge_ports,id',
                'description' => 'nullable|string|max:500'
            ]);

            Log::info('Pointage creation attempt', $validatedData);

            DB::beginTransaction();

            // 1. Récupérer le badge
            if (isset($validatedData['rfid'])) {
                $badge = Badge::where('rfid', $validatedData['rfid'])->first();
                if (!$badge) {
                    DB::rollBack();
                    return response()->json([
                        'success' => false,
                        'message' => 'Badge avec RFID ' . $validatedData['rfid'] . ' non trouvé'
                    ], 404);
                }
                $validatedData['badge_id'] = $badge->id;
            } else {
                $badge = Badge::find($validatedData['badge_id']);
            }

            // 2. ✅ DÉTECTION D'ANOMALIES
            $anomalies = $this->detectAnomalies(
                $badge->id,
                $validatedData['date'],
                $validatedData['sens'],
                $validatedData['port']
            );

            // 3. Normaliser le sens
            $sens = strtolower($validatedData['sens']);
            if (in_array($sens, ['entree', 'in'])) {
                $sens = 'in';
            } elseif (in_array($sens, ['sortie', 'out'])) {
                $sens = 'out';
            }
            $validatedData['sens'] = $sens;

            // 4. Auto-détection utilisateur
            if (!isset($validatedData['user_id']) || $validatedData['user_id'] === null) {
                $affectation = AffectationBadge::where('badge_id', $badge->id)
                    ->whereNull('date_fin_affectation')
                    ->first();
                
                if ($affectation && $affectation->user_id) {
                    $validatedData['user_id'] = $affectation->user_id;
                }
            }

            // 5. ✅ DÉCISION: POINTAGE NORMAL OU ANOMALIE
            if (!empty($anomalies)) {
                // Sauvegarder en tant qu'anomalie
                $anomaly = $this->saveAsAnomaly($validatedData, $anomalies, $badge->id);
                
                DB::commit();

                Log::warning('Pointage saved as anomaly', [
                    'anomaly_id' => $anomaly->id,
                    'badge_id' => $badge->id,
                    'anomalies' => $anomalies
                ]);

                return response()->json([
                    'success' => true,
                    'is_anomaly' => true,
                    'message' => 'Pointage détecté comme anomalie et sauvegardé pour correction',
                    'anomalies' => $anomalies,
                    'data' => $anomaly
                ], 201);

            } else {
                // Créer le pointage normal
                $pointage = PointageBadge::create([
                    'badge_id' => $badge->id,
                    'user_id' => $validatedData['user_id'] ?? null,
                    'date' => $validatedData['date'],
                    'sens' => $sens,
                    'port' => $validatedData['port'],
                    'description' => $validatedData['description'] ?? '',
                    'nbr_update' => 0,
                    'edited' => false
                ]);

                DB::commit();

                Log::info('Normal pointage created', [
                    'pointage_id' => $pointage->id,
                    'badge_id' => $pointage->badge_id
                ]);

                $pointage->load(['badge.type', 'badge.etat', 'user', 'door']);

                return response()->json([
                    'success' => true,
                    'is_anomaly' => false,
                    'message' => 'Pointage créé avec succès',
                    'data' => new PointageBadgeResource($pointage)
                ], 201);
            }

        } catch (ValidationException $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Erreur de validation',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $exception) {
            DB::rollBack();
            Log::error('Pointage creation failed', [
                'error' => $exception->getMessage(),
                'trace' => $exception->getTraceAsString()
            ]);
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la création du pointage',
                'error' => $exception->getMessage()
            ], 500);
        }
    }

    /**
     * Display a listing of the resource with advanced filtering
     */
    public function index(Request $request)
    {
        try {
            $sortBy = 'created_at';
            $orderBy = 'desc';
            if ($request->input('sortBy')) {
                $sortBy = explode('-', $request->input('sortBy'))[0];
                $orderBy = explode('-', $request->input('sortBy'))[1];
            }

            $pointages = PointageBadge::with(['badge.type', 'badge.etat', 'user', 'door'])
                ->when($request->has('filter'), function ($query) use ($request) {
                    $filter = $request->filter;
                    $query->where(function($q) use ($filter) {
                        $q->where('description', 'like', '%' . $filter . '%')
                          ->orWhere('sens', 'like', '%' . $filter . '%')
                          ->orWhereHas('badge', function($badgeQuery) use ($filter) {
                              $badgeQuery->where('rfid', 'like', '%' . $filter . '%');
                          })
                          ->orWhereHas('user', function($userQuery) use ($filter) {
                              $userQuery->where('name', 'like', '%' . $filter . '%')
                                       ->orWhere('email', 'like', '%' . $filter . '%');
                          });
                    });
                })
                ->when($request->has('date_from') && $request->has('date_to'), function ($query) use ($request) {
                    $dateFrom = $request->date_from;
                    $dateTo = $request->date_to;

                    Log::info('Date rang filter', ['date_from' => $dateFrom, 'date_to' => $dateTo]);

                    if ($dateFrom === $dateTo) {
                        $query->whereDate('date', $dateFrom);
                    } else {
                        // Sinon, on utilise la plage avec les heures complètes
                        $dateFromFormatted = Carbon::parse($dateFrom)->startOfDay();
                        $dateToFormatted = Carbon::parse($dateTo)->endOfDay();
                        
                        $query->whereBetween('date', [$dateFromFormatted, $dateToFormatted]);
                    }
                })
                ->when($request->has('date'), function ($query) use ($request) {
                    $query->whereDate('date', $request->date);
                })
                ->when($request->has('user_id'), function ($query) use ($request) {
                    $query->where('user_id', $request->user_id);
                })
                ->when($request->has('badge_id'), function ($query) use ($request) {
                    $query->where('badge_id', $request->badge_id);
                })
                ->when($request->has('port_id'), function ($query) use ($request) {
                    $query->where('port', $request->port_id);
                })
                ->when($request->has('sens'), function ($query) use ($request) {
                    $query->where('sens', $request->sens);
                })
                ->when($request->has('edited'), function ($query) use ($request) {
                    $query->where('edited', $request->boolean('edited'));
                })
                ->orderBy($sortBy, $orderBy)
                ->paginate($request->input('perPage') ?? config('constants.pagination', 15));

            return response()->json($pointages);
        } catch (\Exception $exception) {
            Log::error('Error in pointages index', ['error' => $exception->getMessage()]);
            return response()->json(['error' => $exception->getMessage()], 500);
        }
    }

    /**
     * Show specific pointage
     */
    public function show($id)
    {
        try {
            $pointage = PointageBadge::with(['badge.type', 'badge.etat', 'user', 'door'])->find($id);
            
            if (!$pointage) {
                return response()->json([
                    'success' => false,
                    'message' => 'Pointage non trouvé'
                ], 404);
            }

            return response()->json([
                'success' => true,
                'data' => new PointageBadgeResource($pointage)
            ]);
        } catch (\Exception $exception) {
            Log::error('Error showing pointage', ['id' => $id, 'error' => $exception->getMessage()]);
            return response()->json(['error' => 'Pointage non trouvé'], 404);
        }
    }

    /**
     * Update pointage in storage
     */
    public function update(Request $request, $id)
    {
        try {
            $pointage = PointageBadge::find($id);
            
            if (!$pointage) {
                return response()->json([
                    'success' => false,
                    'message' => 'Pointage non trouvé'
                ], 404);
            }
            
            $validatedData = $request->validate([
                'date' => 'sometimes|date',
                'sens' => 'sometimes|string|in:ENTREE,SORTIE,IN,OUT',
                'description' => 'sometimes|string|max:500',
                'port' => 'sometimes|integer|exists:badge_ports,id',
                'user_id' => 'sometimes|nullable|integer|exists:users,id'
            ]);

            DB::beginTransaction();

            // Sauvegarder les anciennes valeurs pour l'audit
            $oldValues = $pointage->only(['date', 'sens', 'description', 'port', 'user_id']);

            $pointage->update($validatedData);
            $pointage->increment('nbr_update');
            $pointage->update(['edited' => true]);

            DB::commit();

            // Log des modifications pour audit
            Log::info('Pointage updated', [
                'pointage_id' => $id,
                'old_values' => $oldValues,
                'new_values' => $validatedData,
                'updated_by' => auth()->id()
            ]);

            $pointage->load(['badge', 'user', 'door']);

            return response()->json([
                'success' => true,
                'message' => 'Pointage modifié avec succès',
                'data' => new PointageBadgeResource($pointage)
            ]);

        } catch (ValidationException $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Erreur de validation',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $exception) {
            DB::rollBack();
            Log::error('Error updating pointage', ['id' => $id, 'error' => $exception->getMessage()]);
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la modification',
                'error' => $exception->getMessage()
            ], 500);
        }
    }

    /**
     * Remove pointage from storage
     */
    public function destroy($id)
    {
        try {
            $pointage = PointageBadge::find($id);
            
            if (!$pointage) {
                return response()->json([
                    'success' => false,
                    'message' => 'Pointage non trouvé'
                ], 404);
            }

            // Log avant suppression
            Log::info('Pointage deleted', [
                'pointage_id' => $id,
                'pointage_data' => $pointage->toArray(),
                'deleted_by' => auth()->id()
            ]);

            $pointage->delete();

            return response()->json([
                'success' => true,
                'message' => 'Pointage supprimé avec succès'
            ]);
        } catch (\Exception $exception) {
            Log::error('Error deleting pointage', ['id' => $id, 'error' => $exception->getMessage()]);
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la suppression',
                'error' => $exception->getMessage()
            ], 500);
        }
    }

    /**
     * Store offline pointages (bulk insert)
     */
    public function storeOffline(Request $request)
    {
        try {
            $pointages = $request->validate([
                '*.code' => 'required|string',
                '*.date' => 'required|date',
                '*.sens' => 'required|string|in:ENTREE,SORTIE,IN,OUT',
                '*.port' => 'required|integer|exists:badge_ports,id',
                '*.description' => 'nullable|string'
            ]);

            DB::beginTransaction();

            $created = 0;
            $errors = [];

            foreach ($pointages as $index => $data) {
                try {
                    $badge = Badge::where('rfid', $data['code'])->first();
                    
                    if (!$badge) {
                        $errors[] = "Ligne " . ($index + 1) . ": Badge RFID '{$data['code']}' non trouvé";
                        continue;
                    }

                    // Auto-détection utilisateur
                    $affectation = AffectationBadge::where('badge_id', $badge->id)
                        ->whereNull('date_fin_affectation')
                        ->first();
                    
                    PointageBadge::create([
                        'badge_id' => $badge->id,
                        'user_id' => $affectation ? $affectation->user_id : null,
                        'date' => $data['date'],
                        'sens' => $data['sens'],
                        'port' => $data['port'],
                        'description' => $data['description'] ?? '',
                        'nbr_update' => 0,
                        'edited' => false
                    ]);

                    $created++;
                } catch (\Exception $e) {
                    $errors[] = "Ligne " . ($index + 1) . ": " . $e->getMessage();
                }
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => "Pointages offline enregistrés avec succès",
                'data' => [
                    'created' => $created,
                    'total' => count($pointages),
                    'errors' => $errors
                ]
            ]);

        } catch (ValidationException $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Erreur de validation',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $exception) {
            DB::rollBack();
            Log::error('Error storing offline pointages', ['error' => $exception->getMessage()]);
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de l\'enregistrement des pointages offline',
                'error' => $exception->getMessage()
            ], 500);
        }
    }

    /**
     * Debug method to check badge affectation
     */
    public function debugBadgeAffectation($badgeId)
    {
        try {
            $badge = Badge::with(['affectedTo.user'])->find($badgeId);
            
            if (!$badge) {
                return response()->json([
                    'error' => 'Badge non trouvé'
                ], 404);
            }

            $affectations = AffectationBadge::where('badge_id', $badgeId)
                ->with('user')
                ->orderBy('date_affectation', 'desc')
                ->get();

            $activeAffectation = AffectationBadge::where('badge_id', $badgeId)
                ->whereNull('date_fin_affectation')
                ->with('user')
                ->first();

            return response()->json([
                'badge' => [
                    'id' => $badge->id,
                    'rfid' => $badge->rfid,
                    'actif' => $badge->actif
                ],
                'active_affectation' => $activeAffectation,
                'all_affectations' => $affectations,
                'affected_to_relation' => $badge->affectedTo
            ]);

        } catch (\Exception $exception) {
            return response()->json(['error' => $exception->getMessage()], 500);
        }
    }

    /**
     * ✅ NOUVELLE MÉTHODE: Détecter les anomalies incluant multi-badge pour même utilisateur
     */
    private function detectAnomalies($badgeId, $date, $sens, $portId)
    {
        $anomalies = [];
        $dateCarbon = Carbon::parse($date);
        
        // Normaliser le sens
        $sensNormalized = strtolower($sens);
        if (in_array($sensNormalized, ['entree', 'in'])) {
            $sensNormalized = 'in';
        } elseif (in_array($sensNormalized, ['sortie', 'out'])) {
            $sensNormalized = 'out';
        }
        
        Log::info('=== DÉBUT DÉTECTION ANOMALIES CORRIGÉE ===', [
            'badge_id' => $badgeId,
            'date' => $date,
            'sens_normalized' => $sensNormalized,
            'port_id' => $portId
        ]);

        // ✅ NOUVEAU: Récupérer l'utilisateur pour ce badge
        $currentUser = $this->getUserFromBadge($badgeId, $dateCarbon);
        
        Log::info('Current user detection', [
            'badge_id' => $badgeId,
            'user_id' => $currentUser ? $currentUser->id : null,
            'user_name' => $currentUser ? $currentUser->name : 'No user'
        ]);

        // ✅ ANOMALY 1: Duplicate exact time (inchangé)
        $exactSameTimeNormal = PointageBadge::where('badge_id', $badgeId)
            ->where('date', $date)
            ->exists();
            
        $exactSameTimeAnomalie = PointageBadgeAnomaly::where('badge_id', $badgeId)
            ->where('date', $date)
            ->exists();
            
        if ($exactSameTimeNormal || $exactSameTimeAnomalie) {
            $anomalies[] = [
                'type' => 'DUPLICATE_TIME',
                'message' => 'Access log at the same exact time already exists',
                'severity' => 'HIGH',
                'context' => ['exact_date' => $date]
            ];
            Log::info('ANOMALY DETECTED: DUPLICATE_TIME');
        }

        // ✅ ANOMALY 2 NOUVELLE LOGIQUE: Actions consécutives - SEULES LES SUIVANTES SONT ANOMALIES
        if ($currentUser) {
            // Chercher les derniers pointages de cet utilisateur (tous badges confondus)
            $lastUserPointage = $this->getLastUserPointage($currentUser->id, $date, $portId);
            
            if ($lastUserPointage) {
                $lastUserSensNormalized = $this->normalizeSens($lastUserPointage->sens);
                
                Log::info('Last user pointage found', [
                    'user_id' => $currentUser->id,
                    'last_pointage_id' => $lastUserPointage->id,
                    'last_badge_id' => $lastUserPointage->badge_id,
                    'last_sens_original' => $lastUserPointage->sens,
                    'last_sens_normalized' => $lastUserSensNormalized,
                    'current_sens' => $sensNormalized,
                    'same_sens' => $lastUserSensNormalized === $sensNormalized,
                    'same_badge' => $lastUserPointage->badge_id == $badgeId
                ]);

                // ✅ NOUVELLE LOGIQUE: Vérifier si c'est une action consécutive (MAIS PAS LA PREMIÈRE)
                if ($lastUserSensNormalized === $sensNormalized) {
                    // Calculer combien d'actions consécutives il y a déjà eu
                    $consecutiveInfo = $this->checkConsecutiveUserActions($currentUser->id, $date, $sensNormalized, $portId);
                    
                    // ✅ LOGIQUE CORRIGÉE: SI c'est déjà la 2ème action consécutive ou plus = ANOMALIE
                    if ($consecutiveInfo['count'] >= 2) { // count = 1 (précédent) + 1 (actuel) = 2
                        $actionType = $sensNormalized === 'in' ? 'entry' : 'exit';
                        $severity = $consecutiveInfo['count'] >= 3 ? 'HIGH' : 'MEDIUM';
                        
                        // Déterminer si c'est multi-badge ou même badge
                        $isSameBadge = $lastUserPointage->badge_id == $badgeId;
                        $anomalyType = $isSameBadge ? 'CONSECUTIVE_SAME_ACTION' : 'USER_MULTI_BADGE_CONSECUTIVE';
                        
                        $message = $isSameBadge 
                            ? "Consecutive {$actionType} with same badge (action #{$consecutiveInfo['count']})"
                            : "User consecutive {$actionType} with different badges (action #{$consecutiveInfo['count']})";

                        $anomalies[] = [
                            'type' => $anomalyType,
                            'message' => $message,
                            'severity' => $severity,
                            'context' => [
                                'user_id' => $currentUser->id,
                                'user_name' => $currentUser->name,
                                'consecutive_count' => $consecutiveInfo['count'],
                                'action_type' => $actionType,
                                'sequence_details' => $consecutiveInfo['sequence_details'],
                                'is_multi_badge' => !$isSameBadge,
                                'last_badge_id' => $lastUserPointage->badge_id,
                                'current_badge_id' => $badgeId,
                                'port_id' => $portId
                            ]
                        ];
                        
                        Log::info('ANOMALY DETECTED: ' . $anomalyType, [
                            'count' => $consecutiveInfo['count'],
                            'action_type' => $actionType,
                            'is_multi_badge' => !$isSameBadge,
                            'severity' => $severity,
                            'is_consecutive_anomaly' => true
                        ]);
                    } else {
                        Log::info('First consecutive action - NORMAL', [
                            'consecutive_count' => $consecutiveInfo['count'],
                            'action_type' => $sensNormalized === 'in' ? 'entry' : 'exit'
                        ]);
                    }
                }
            }
        } else {
            // Si pas d'utilisateur, utiliser l'ancienne méthode badge seulement
            $lastPointage = $this->getLastBadgePointage($badgeId, $date);
            
            if ($lastPointage) {
                $lastSensNormalized = $this->normalizeSens($lastPointage->sens);
                
                if ($lastSensNormalized === $sensNormalized) {
                    $consecutiveInfo = $this->checkConsecutiveActions($badgeId, $date, $sensNormalized);
                    
                    // ✅ MÊME LOGIQUE: Seulement à partir de la 2ème action consécutive
                    if ($consecutiveInfo['count'] >= 2) {
                        $actionType = $sensNormalized === 'in' ? 'entry' : 'exit';
                        $severity = $consecutiveInfo['count'] >= 3 ? 'HIGH' : 'MEDIUM';
                        
                        $anomalies[] = [
                            'type' => 'CONSECUTIVE_SAME_ACTION',
                            'message' => "Consecutive {$actionType} detected (action #{$consecutiveInfo['count']} in sequence)",
                            'severity' => $severity,
                            'context' => [
                                'consecutive_count' => $consecutiveInfo['count'],
                                'action_type' => $actionType,
                                'sequence_details' => $consecutiveInfo['sequence_details']
                            ]
                        ];
                        
                        Log::info('ANOMALY DETECTED: CONSECUTIVE_SAME_ACTION (badge only)', [
                            'count' => $consecutiveInfo['count'],
                            'action_type' => $actionType
                        ]);
                    }
                }
            }
        }

        // ✅ ANOMALY 3: First exit of the day (INCHANGÉ - toujours anomalie)
        if ($currentUser) {
            $todayUserPointages = $this->getTodayUserPointages($currentUser->id, $dateCarbon, $date, $portId);
            if ($todayUserPointages->isEmpty() && $sensNormalized === 'out') {
                $anomalies[] = [
                    'type' => 'USER_FIRST_EXIT',
                    'message' => 'User first access log of the day is an exit',
                    'severity' => 'HIGH',
                    'context' => [
                        'user_id' => $currentUser->id,
                        'user_name' => $currentUser->name,
                        'date' => $dateCarbon->toDateString(),
                        'sens' => $sensNormalized,
                        'port_id' => $portId
                    ]
                ];
                Log::info('ANOMALY DETECTED: USER_FIRST_EXIT');
            }
        } else {
            // Fallback: vérification par badge seulement
            $todayBadgePointages = $this->getTodayBadgePointages($badgeId, $dateCarbon, $date);
            if ($todayBadgePointages->isEmpty() && $sensNormalized === 'out') {
                $anomalies[] = [
                    'type' => 'FIRST_EXIT',
                    'message' => 'First access log of the day is an exit',
                    'severity' => 'HIGH',
                    'context' => [
                        'date' => $dateCarbon->toDateString(),
                        'sens' => $sensNormalized
                    ]
                ];
                Log::info('ANOMALY DETECTED: FIRST_EXIT');
            }
        }

        // ✅ ANOMALY 4: Time difference check (inchangé)
        $lastPointage = $this->getLastBadgePointage($badgeId, $date);
        if ($lastPointage) {
            $lastDate = Carbon::parse($lastPointage->date);
            $diffInSeconds = abs($dateCarbon->diffInSeconds($lastDate));
            
            if ($diffInSeconds < 10) {
                $anomalies[] = [
                    'type' => 'TOO_CLOSE_TIME',
                    'message' => "Access log too close to the previous one ({$diffInSeconds}s)",
                    'severity' => 'MEDIUM',
                    'context' => [
                        'previous_pointage_id' => $lastPointage->id,
                        'time_difference' => $diffInSeconds,
                        'previous_date' => $lastPointage->date,
                        'previous_sens' => $lastPointage->sens
                    ]
                ];
                Log::info('ANOMALY DETECTED: TOO_CLOSE_TIME', ['diff' => $diffInSeconds]);
            }
        }

        Log::info('=== FIN DÉTECTION ANOMALIES CORRIGÉE ===', [
            'total_anomalies' => count($anomalies),
            'anomaly_types' => collect($anomalies)->pluck('type')->toArray()
        ]);

        return $anomalies;
    }

    /**
     * ✅ NOUVELLE MÉTHODE: Récupérer les anomalies de sortie par bouton
     */
    public function getButtonExitAnomalies(Request $request)
    {
        try {
            $query = PointageBadgeAnomaly::with(['door'])
                ->where('exit_type', 'BUTTON')
                ->orderBy('date', 'desc');

            // Filtres
            if ($request->has('date_from') && $request->has('date_to')) {
                $dateFrom = $request->date_from;
                $dateTo = $request->date_to;
                
                if ($dateFrom === $dateTo) {
                    $query->whereDate('date', $dateFrom);
                } else {
                    $dateFromFormatted = Carbon::parse($dateFrom)->startOfDay();
                    $dateToFormatted = Carbon::parse($dateTo)->endOfDay();
                    $query->whereBetween('date', [$dateFromFormatted, $dateToFormatted]);
                }
            }

            if ($request->has('port_id') && $request->port_id) {
                $query->where('port', $request->port_id);
            }

            if ($request->has('severity') && $request->severity) {
                $query->where('severity', $request->severity);
            }

            if ($request->has('status') && $request->status) {
                $query->where('status', $request->status);
            }

            $perPage = $request->input('per_page', 50);
            $anomalies = $query->paginate($perPage);

            return response()->json([
                'success' => true,
                'data' => $anomalies->items(),
                'pagination' => [
                    'current_page' => $anomalies->currentPage(),
                    'last_page' => $anomalies->lastPage(),
                    'per_page' => $anomalies->perPage(),
                    'total' => $anomalies->total(),
                    'from' => $anomalies->firstItem(),
                    'to' => $anomalies->lastItem()
                ]
            ]);

        } catch (\Exception $exception) {
            Log::error('Error getting button exit anomalies', ['error' => $exception->getMessage()]);
            return response()->json([
                'success' => false,
                'error' => $exception->getMessage()
            ], 500);
        }
    }

    /**
     * ✅ NOUVELLE MÉTHODE: Récupérer les anomalies par type de sortie
     */
    public function getAnomaliesByExitType(Request $request)
    {
        try {
            $exitType = $request->input('exit_type'); // 'RFID_CARD', 'BUTTON', ou 'ALL'
            $dateFrom = $request->input('date_from', now()->startOfMonth());
            $dateTo = $request->input('date_to', now()->endOfMonth());

            $query = PointageBadgeAnomaly::with(['badge', 'user', 'door'])
                ->whereBetween('created_at', [$dateFrom, $dateTo])
                ->where('sens', 'out');

            switch ($exitType) {
                case 'RFID_CARD':
                    $query->where('exit_type', 'RFID_CARD');
                    break;
                
                case 'BUTTON':
                    $query->where('exit_type', 'BUTTON');
                    break;
                
                case 'ALL':
                default:
                    // Pas de filtre supplémentaire
                    break;
            }

            // Statistiques par type d'anomalie
            $anomaliesByType = $query->clone()
                ->select('anomaly_type', 'severity', DB::raw('count(*) as count'))
                ->groupBy('anomaly_type', 'severity')
                ->orderBy('count', 'desc')
                ->get()
                ->groupBy('anomaly_type')
                ->map(function($group) {
                    return [
                        'total' => $group->sum('count'),
                        'by_severity' => $group->pluck('count', 'severity')
                    ];
                });

            // Liste paginée
            $anomalies = $query->orderBy('created_at', 'desc')
                ->paginate($request->input('per_page', 50));

            return response()->json([
                'success' => true,
                'data' => $anomalies->items(),
                'statistics' => $anomaliesByType,
                'pagination' => [
                    'current_page' => $anomalies->currentPage(),
                    'last_page' => $anomalies->lastPage(),
                    'per_page' => $anomalies->perPage(),
                    'total' => $anomalies->total(),
                    'from' => $anomalies->firstItem(),
                    'to' => $anomalies->lastItem()
                ],
                'filter' => [
                    'exit_type' => $exitType,
                    'date_from' => $dateFrom,
                    'date_to' => $dateTo
                ]
            ]);

        } catch (\Exception $exception) {
            Log::error('Error getting anomalies by exit type', ['error' => $exception->getMessage()]);
            return response()->json([
                'success' => false,
                'error' => $exception->getMessage()
            ], 500);
        }
    }

    /**
     * ✅ NOUVELLE MÉTHODE: Récupérer l'utilisateur d'un badge à une date donnée
     */
    private function getUserFromBadge($badgeId, $pointageDate)
    {
        $affectation = AffectationBadge::where('badge_id', $badgeId)
            ->where(function ($query) use ($pointageDate) {
                $query->whereNull('date_fin_affectation')
                    ->orWhere(function ($query) use ($pointageDate) {
                        $query->whereDate('date_affectation', '<=', $pointageDate)
                            ->whereDate('date_fin_affectation', '>=', $pointageDate);
                    });
            })
            ->with('user')
            ->first();

        return $affectation ? $affectation->user : null;
    }

    /**
     * ✅ NOUVELLE MÉTHODE: Récupérer le dernier pointage d'un utilisateur (tous badges)
     */
    private function getLastUserPointage($userId, $currentDate, $portId)
    {
        // Récupérer tous les badges de l'utilisateur
        $userBadgeIds = AffectationBadge::where('user_id', $userId)
            ->whereNull('date_fin_affectation')
            ->pluck('badge_id')
            ->toArray();

        if (empty($userBadgeIds)) {
            return null;
        }

        // Chercher dans les pointages normaux
        $lastNormal = PointageBadge::whereIn('badge_id', $userBadgeIds)
            ->where('port', $portId)
            ->where('date', '<', $currentDate)
            ->orderBy('date', 'desc')
            ->first();

        // Chercher dans les anomalies
        $lastAnomaly = PointageBadgeAnomaly::whereIn('badge_id', $userBadgeIds)
            ->where('port', $portId)
            ->where('date', '<', $currentDate)
            ->orderBy('date', 'desc')
            ->first();

        // Retourner le plus récent
        if ($lastNormal && $lastAnomaly) {
            return $lastNormal->date > $lastAnomaly->date ? $lastNormal : $lastAnomaly;
        }
        
        return $lastNormal ?: $lastAnomaly;
    }

    /**
     * ✅ NOUVELLE MÉTHODE: Vérifier les actions consécutives pour un utilisateur
     */
    private function checkConsecutiveUserActions($userId, $currentDate, $currentSens, $portId)
    {
        // Récupérer tous les badges de l'utilisateur
        $userBadgeIds = AffectationBadge::where('user_id', $userId)
            ->whereNull('date_fin_affectation')
            ->pluck('badge_id')
            ->toArray();

        if (empty($userBadgeIds)) {
            return ['count' => 1, 'sequence_details' => []]; // Aucun badge = premier
        }

        // Récupérer les pointages normaux
        $previousNormal = PointageBadge::whereIn('badge_id', $userBadgeIds)
            ->where('port', $portId)
            ->where('date', '<', $currentDate)
            ->orderBy('date', 'desc')
            ->limit(10)
            ->get();

        // Récupérer les anomalies
        $previousAnomalies = PointageBadgeAnomaly::whereIn('badge_id', $userBadgeIds)
            ->where('port', $portId)
            ->where('date', '<', $currentDate)
            ->orderBy('date', 'desc')
            ->limit(10)
            ->get();

        // Fusionner et trier
        $previousPointages = $previousNormal->concat($previousAnomalies)
            ->sortByDesc('date')
            ->take(10);

        $consecutiveCount = 1; // ✅ IMPORTANT: Commencer à 1 (action actuelle)
        $sequenceDetails = [];

        foreach ($previousPointages as $pointage) {
            $pointageSensNormalized = $this->normalizeSens($pointage->sens);
            
            if ($pointageSensNormalized === $currentSens) {
                $consecutiveCount++; // ✅ Incrémenter pour chaque action consécutive précédente
                $sequenceDetails[] = [
                    'id' => $pointage->id,
                    'badge_id' => $pointage->badge_id,
                    'date' => Carbon::parse($pointage->date)->format('Y-m-d H:i:s'),
                    'sens_original' => $pointage->sens,
                    'sens_normalized' => $pointageSensNormalized,
                    'type' => isset($pointage->anomaly_type) ? 'anomaly' : 'normal'
                ];
            } else {
                break; // Arrêter dès qu'on trouve une action différente
            }
        }

        Log::info('Consecutive user actions calculated', [
            'user_id' => $userId,
            'current_sens' => $currentSens,
            'consecutive_count' => $consecutiveCount,
            'previous_pointages_checked' => $previousPointages->count(),
            'sequence_length' => count($sequenceDetails)
        ]);

        return [
            'count' => $consecutiveCount, // Total incluant l'action actuelle
            'sequence_start' => !empty($sequenceDetails) ? end($sequenceDetails)['date'] : null,
            'sequence_details' => array_reverse($sequenceDetails)
        ];
    }

    /**
     * ✅ NOUVELLE MÉTHODE: Récupérer les pointages du jour pour un utilisateur
     */
    private function getTodayUserPointages($userId, $dateCarbon, $currentDate, $portId)
    {
        $userBadgeIds = AffectationBadge::where('user_id', $userId)
            ->whereNull('date_fin_affectation')
            ->pluck('badge_id')
            ->toArray();

        if (empty($userBadgeIds)) {
            return collect();
        }

        $normalPointages = PointageBadge::whereIn('badge_id', $userBadgeIds)
            ->where('port', $portId)
            ->whereDate('date', $dateCarbon->toDateString())
            ->where('date', '<', $currentDate)
            ->get();

        $anomaliesPointages = PointageBadgeAnomaly::whereIn('badge_id', $userBadgeIds)
            ->where('port', $portId)
            ->whereDate('date', $dateCarbon->toDateString())
            ->where('date', '<', $currentDate)
            ->get();

        return $normalPointages->concat($anomaliesPointages)->sortBy('date');
    }

    /**
     * ✅ MÉTHODE CORRIGÉE - PROBLÈME DE CASSE RÉSOLU: Analyser les séquences consécutives d'actions
     */
    private function checkConsecutiveActions($badgeId, $currentDate, $currentSens)
    {
        Log::info('=== DÉBUT CHECK CONSECUTIVE (BADGE) ===', [
            'badge_id' => $badgeId,
            'current_date' => $currentDate,
            'current_sens' => $currentSens
        ]);
        
        // Récupérer les pointages normaux ET les anomalies
        $previousPointagesNormal = PointageBadge::where('badge_id', $badgeId)
            ->where('date', '<', $currentDate)
            ->orderBy('date', 'desc')
            ->limit(20)
            ->get();
            
        $previousPointagesAnomalie = PointageBadgeAnomaly::where('badge_id', $badgeId)
            ->where('date', '<', $currentDate)
            ->orderBy('date', 'desc')
            ->limit(20)
            ->get();

        // Fusionner et trier par date décroissante
        $previousPointages = $previousPointagesNormal->concat($previousPointagesAnomalie)
            ->sortByDesc('date')
            ->take(20);

        $consecutiveCount = 1; // ✅ IMPORTANT: Commencer à 1 (action actuelle)
        $sequenceDetails = [];
        $sequenceStart = null;

        // Compter les actions consécutives du même type
        foreach ($previousPointages as $index => $pointage) {
            // Normaliser le sens du pointage avant la comparaison
            $pointageSensNormalized = $this->normalizeSens($pointage->sens);
            
            Log::info("Checking pointage {$index}", [
                'pointage_sens_original' => $pointage->sens,
                'pointage_sens_normalized' => $pointageSensNormalized,
                'current_sens' => $currentSens,
                'match' => $pointageSensNormalized === $currentSens
            ]);
            
            if ($pointageSensNormalized === $currentSens) {
                $consecutiveCount++; // ✅ Incrémenter pour chaque action consécutive
                $sequenceDetails[] = [
                    'id' => $pointage->id,
                    'date' => Carbon::parse($pointage->date)->format('Y-m-d H:i:s'),
                    'sens_original' => $pointage->sens,
                    'sens_normalized' => $pointageSensNormalized,
                    'type' => isset($pointage->anomaly_type) ? 'anomaly' : 'normal'
                ];
                $sequenceStart = Carbon::parse($pointage->date)->format('Y-m-d H:i:s');
                
                Log::info("Added to sequence", [
                    'consecutive_count' => $consecutiveCount,
                    'pointage_id' => $pointage->id,
                    'sens_match' => true
                ]);
            } else {
                Log::info("Different sens found, stopping sequence", [
                    'pointage_sens_original' => $pointage->sens,
                    'pointage_sens_normalized' => $pointageSensNormalized,
                    'expected_sens' => $currentSens
                ]);
                break; // Arrêter dès qu'on trouve une action différente
            }
        }

        // Inverser pour montrer l'ordre chronologique
        $sequenceDetails = array_reverse($sequenceDetails);

        $result = [
            'count' => $consecutiveCount, // Total incluant l'action actuelle
            'sequence_start' => $sequenceStart,
            'sequence_details' => $sequenceDetails
        ];

        Log::info('=== FIN CHECK CONSECUTIVE (BADGE) ===', $result);

        return $result;
    }


    /**
     * ✅ MÉTHODES UTILITAIRES
     */
    private function normalizeSens($sens)
    {
        $sensNormalized = strtolower($sens);
        if (in_array($sensNormalized, ['entree', 'in'])) {
            return 'in';
        } elseif (in_array($sensNormalized, ['sortie', 'out'])) {
            return 'out';
        }
        return $sensNormalized;
    }

    private function getLastBadgePointage($badgeId, $date)
    {
        $lastNormal = PointageBadge::where('badge_id', $badgeId)
            ->where('date', '<', $date)
            ->orderBy('date', 'desc')
            ->first();

        $lastAnomaly = PointageBadgeAnomaly::where('badge_id', $badgeId)
            ->where('date', '<', $date)
            ->orderBy('date', 'desc')
            ->first();

        if ($lastNormal && $lastAnomaly) {
            return $lastNormal->date > $lastAnomaly->date ? $lastNormal : $lastAnomaly;
        }
        
        return $lastNormal ?: $lastAnomaly;
    }

    private function getTodayBadgePointages($badgeId, $dateCarbon, $currentDate)
    {
        $normalPointages = PointageBadge::where('badge_id', $badgeId)
            ->whereDate('date', $dateCarbon->toDateString())
            ->where('date', '<', $currentDate)
            ->get();

        $anomaliesPointages = PointageBadgeAnomaly::where('badge_id', $badgeId)
            ->whereDate('date', $dateCarbon->toDateString())
            ->where('date', '<', $currentDate)
            ->get();

        return $normalPointages->concat($anomaliesPointages)->sortBy('date');
    }


     /**
     * ✅ NOUVELLE MÉTHODE: Sauvegarder un pointage en anomalie
     */
    private function saveAsAnomaly($data, $anomalies, $badgeId)
    {
        return PointageBadgeAnomaly::create([
            'badge_id' => $badgeId,
            'user_id' => $data['user_id'] ?? null,
            'date' => $data['date'],
            'sens' => $data['sens'],
            'port' => $data['port'],
            'description' => $data['description'] ?? '',
            'anomaly_type' => $anomalies[0]['type'],
            'anomaly_details' => json_encode($anomalies),
            'severity' => $anomalies[0]['severity'],
            'status' => 'PENDING',
            'exit_type' => $data['exit_type'] ?? ($data['sens'] === 'out' ? 'RFID_CARD' : null), // ✅ NOUVEAU
            'created_at' => now()
        ]);
    }

    public function getAnomalies(Request $request)
    {
        try {
            $query = PointageBadgeAnomaly::with(['badge', 'user', 'door'])
                ->orderBy('date', 'desc');

            // Filtres
            if ($request->has('date_from') && $request->has('date_to')) {
                $dateFrom = $request->date_from;
                $dateTo = $request->date_to;
                
                if ($dateFrom === $dateTo) {
                    $query->whereDate('date', $dateFrom);
                } else {
                    $dateFromFormatted = Carbon::parse($dateFrom)->startOfDay();
                    $dateToFormatted = Carbon::parse($dateTo)->endOfDay();
                    $query->whereBetween('date', [$dateFromFormatted, $dateToFormatted]);
                }
            }

            if ($request->has('user_id') && $request->user_id) {
                $query->where('user_id', $request->user_id);
            }

            if ($request->has('badge_id') && $request->badge_id) {
                $query->where('badge_id', $request->badge_id);
            }

            if ($request->has('severity') && $request->severity) {
                $query->where('severity', $request->severity);
            }

            if ($request->has('status') && $request->status) {
                $query->where('status', $request->status);
            }

            $perPage = $request->input('per_page', 50);
            $anomalies = $query->paginate($perPage);

            return response()->json([
                'success' => true,
                'data' => $anomalies->items(),
                'pagination' => [
                    'current_page' => $anomalies->currentPage(),
                    'last_page' => $anomalies->lastPage(),
                    'per_page' => $anomalies->perPage(),
                    'total' => $anomalies->total(),
                    'from' => $anomalies->firstItem(),
                    'to' => $anomalies->lastItem()
                ]
            ]);

        } catch (\Exception $exception) {
            Log::error('Error getting anomalies', ['error' => $exception->getMessage()]);
            return response()->json([
                'success' => false,
                'error' => $exception->getMessage()
            ], 500);
        }
    }

    /**
     * ✅ MÉTHODE: Obtenir les statistiques des anomalies
    */
    public function getAnomalyStatistics(Request $request)
    {
        try {
            $dateFrom = $request->input('date_from', now()->startOfMonth());
            $dateTo = $request->input('date_to', now()->endOfMonth());

            // Statistiques générales
            $totalAnomalies = PointageBadgeAnomaly::whereBetween('created_at', [$dateFrom, $dateTo])->count();
            
            // Par type d'anomalie
            $byType = PointageBadgeAnomaly::whereBetween('created_at', [$dateFrom, $dateTo])
                ->select('anomaly_type', DB::raw('count(*) as count'))
                ->groupBy('anomaly_type')
                ->get()
                ->pluck('count', 'anomaly_type');

            // Par sévérité
            $bySeverity = PointageBadgeAnomaly::whereBetween('created_at', [$dateFrom, $dateTo])
                ->select('severity', DB::raw('count(*) as count'))
                ->groupBy('severity')
                ->get()
                ->pluck('count', 'severity');

            // Par statut
            $byStatus = PointageBadgeAnomaly::whereBetween('created_at', [$dateFrom, $dateTo])
                ->select('status', DB::raw('count(*) as count'))
                ->groupBy('status')
                ->get()
                ->pluck('count', 'status');

            // Top 5 des badges avec le plus d'anomalies
            $topBadges = PointageBadgeAnomaly::with('badge')
                ->whereBetween('created_at', [$dateFrom, $dateTo])
                ->select('badge_id', DB::raw('count(*) as anomaly_count'))
                ->groupBy('badge_id')
                ->orderBy('anomaly_count', 'desc')
                ->limit(5)
                ->get()
                ->map(function($item) {
                    return [
                        'badge_rfid' => $item->badge->rfid,
                        'anomaly_count' => $item->anomaly_count
                    ];
                });

            // Évolution par jour
            $dailyEvolution = PointageBadgeAnomaly::whereBetween('created_at', [$dateFrom, $dateTo])
                ->select(DB::raw('DATE(created_at) as date'), DB::raw('count(*) as count'))
                ->groupBy(DB::raw('DATE(created_at)'))
                ->orderBy('date')
                ->get();

            return response()->json([
                'success' => true,
                'data' => [
                    'total_anomalies' => $totalAnomalies,
                    'by_type' => $byType,
                    'by_severity' => $bySeverity,
                    'by_status' => $byStatus,
                    'top_badges' => $topBadges,
                    'daily_evolution' => $dailyEvolution,
                    'period' => [
                        'from' => $dateFrom,
                        'to' => $dateTo
                    ]
                ]
            ]);

        } catch (\Exception $exception) {
            Log::error('Error getting anomaly statistics', ['error' => $exception->getMessage()]);
            return response()->json([
                'success' => false,
                'error' => $exception->getMessage()
            ], 500);
        }
    }

    /**
     * ✅ MÉTHODE: Obtenir les anomalies par type
     */
    public function getAnomaliesByType(Request $request)
    {
        try {
            $dateFrom = $request->input('date_from', now()->startOfMonth());
            $dateTo = $request->input('date_to', now()->endOfMonth());

            $anomaliesByType = PointageBadgeAnomaly::whereBetween('created_at', [$dateFrom, $dateTo])
                ->select('anomaly_type', 'severity', DB::raw('count(*) as count'))
                ->groupBy('anomaly_type', 'severity')
                ->orderBy('count', 'desc')
                ->get()
                ->groupBy('anomaly_type')
                ->map(function($group) {
                    return [
                        'total' => $group->sum('count'),
                        'by_severity' => $group->pluck('count', 'severity')
                    ];
                });

            return response()->json([
                'success' => true,
                'data' => $anomaliesByType
            ]);

        } catch (\Exception $exception) {
            Log::error('Error getting anomalies by type', ['error' => $exception->getMessage()]);
            return response()->json([
                'success' => false,
                'error' => $exception->getMessage()
            ], 500);
        }
    }

    /**
     * ✅ MÉTHODE: Dashboard des anomalies
     */
    public function getAnomalyDashboard(Request $request)
    {
        try {
            $today = now()->toDateString();
            $thisWeek = now()->startOfWeek();
            $thisMonth = now()->startOfMonth();

            $dashboard = [
                'today' => [
                    'total' => PointageBadgeAnomaly::whereDate('created_at', $today)->count(),
                    'pending' => PointageBadgeAnomaly::whereDate('created_at', $today)->where('status', 'PENDING')->count(),
                    'high_severity' => PointageBadgeAnomaly::whereDate('created_at', $today)->where('severity', 'HIGH')->count(),
                ],
                'this_week' => [
                    'total' => PointageBadgeAnomaly::where('created_at', '>=', $thisWeek)->count(),
                    'by_day' => PointageBadgeAnomaly::where('created_at', '>=', $thisWeek)
                        ->select(DB::raw('DATE(created_at) as date'), DB::raw('count(*) as count'))
                        ->groupBy(DB::raw('DATE(created_at)'))
                        ->orderBy('date')
                        ->get(),
                ],
                'this_month' => [
                    'total' => PointageBadgeAnomaly::where('created_at', '>=', $thisMonth)->count(),
                    'resolution_rate' => $this->calculateResolutionRate($thisMonth),
                ],
                'urgent_anomalies' => PointageBadgeAnomaly::with(['badge', 'user'])
                    ->where('status', 'PENDING')
                    ->where('severity', 'HIGH')
                    ->orderBy('created_at', 'desc')
                    ->limit(5)
                    ->get(),
            ];

            return response()->json([
                'success' => true,
                'data' => $dashboard
            ]);

        } catch (\Exception $exception) {
            Log::error('Error getting anomaly dashboard', ['error' => $exception->getMessage()]);
            return response()->json([
                'success' => false,
                'error' => $exception->getMessage()
            ], 500);
        }
    }

    /**
     * ✅ MÉTHODE PRIVÉE: Calculer le taux de résolution
     */
    private function calculateResolutionRate($fromDate)
    {
        $totalAnomalies = PointageBadgeAnomaly::where('created_at', '>=', $fromDate)->count();
        $resolvedAnomalies = PointageBadgeAnomaly::where('created_at', '>=', $fromDate)
            ->whereIn('status', ['APPROVED', 'REJECTED', 'MODIFIED'])
            ->count();

        if ($totalAnomalies === 0) {
            return 0;
        }

        return round(($resolvedAnomalies / $totalAnomalies) * 100, 2);
    }

    /**
     * ✅ MÉTHODES UTILITAIRES pour l'export
     */
    private function exportToCsv($data, $filename)
    {
        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}_" . date('Y-m-d') . ".csv\"",
        ];

        $callback = function() use ($data) {
            $file = fopen('php://output', 'w');
            
            // BOM pour UTF-8
            fprintf($file, chr(0xEF).chr(0xBB).chr(0xBF));
            
            // En-têtes
            if (!empty($data)) {
                fputcsv($file, array_keys($data[0]), ';');
                
                // Données
                foreach ($data as $row) {
                    fputcsv($file, $row, ';');
                }
            }
            
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    private function exportToExcel($data, $filename)
    {
        // Implémentation avec PhpSpreadsheet si disponible
        // Sinon, retourner CSV avec extension .xlsx
        return $this->exportToCsv($data, $filename . '_excel');
    }

    private function exportToPdf($data, $filename)
    {
        // Implémentation avec DomPDF ou TCPDF si disponible
        // Sinon, retourner une erreur
        return response()->json([
            'success' => false,
            'message' => 'Export PDF non implémenté'
        ], 501);
    }

    /**
     * ✅ MÉTHODE: Exporter les anomalies
     */
    public function exportAnomalies(Request $request)
    {
        try {
            $format = $request->input('format', 'csv'); // csv, excel, pdf
            $dateFrom = $request->input('date_from', now()->startOfMonth());
            $dateTo = $request->input('date_to', now()->endOfMonth());

            $anomalies = PointageBadgeAnomaly::with(['badge', 'user', 'door'])
                ->whereBetween('created_at', [$dateFrom, $dateTo])
                ->orderBy('created_at', 'desc')
                ->get();

            $data = $anomalies->map(function($anomaly) {
                return [
                    'ID' => $anomaly->id,
                    'Badge RFID' => $anomaly->badge->rfid ?? 'N/A',
                    'Utilisateur' => $anomaly->user->name ?? 'Non assigné',
                    'Date/Heure' => $anomaly->date->format('d/m/Y H:i:s'),
                    'Action' => $anomaly->sens === 'in' ? 'Entrée' : 'Sortie',
                    'Port' => $anomaly->door->label ?? "Port {$anomaly->port}",
                    'Type Anomalie' => $anomaly->anomaly_type,
                    'Sévérité' => $anomaly->severity,
                    'Statut' => $anomaly->status,
                    'Date Création' => $anomaly->created_at->format('d/m/Y H:i:s'),
                    'Corrigé Le' => $anomaly->corrected_at ? $anomaly->corrected_at->format('d/m/Y H:i:s') : '',
                    'Raison Correction' => $anomaly->correction_reason ?? '',
                ];
            });

            if ($format === 'csv') {
                return $this->exportToCsv($data, 'anomalies_pointage');
            } elseif ($format === 'excel') {
                return $this->exportToExcel($data, 'anomalies_pointage');
            } elseif ($format === 'pdf') {
                return $this->exportToPdf($data, 'anomalies_pointage');
            }

            return response()->json([
                'success' => false,
                'message' => 'Format d\'export non supporté'
            ], 400);

        } catch (\Exception $exception) {
            Log::error('Error exporting anomalies', ['error' => $exception->getMessage()]);
            return response()->json([
                'success' => false,
                'error' => $exception->getMessage()
            ], 500);
        }
    }

    /**
     * ✅ MÉTHODE AMÉLIORÉE: Corriger une anomalie avec option ADD_AS_ANOMALY
     */
    public function correctAnomaly(Request $request)
    {
        try {
            // ✅ NETTOYAGE DES DONNÉES avant validation
            $inputData = $request->all();
            
            // Nettoyer description - convertir chaîne vide en null
            if (isset($inputData['description']) && $inputData['description'] === '') {
                $inputData['description'] = null;
            }
            
            // Remplacer les données de la requête
            $request->replace($inputData);
            
            $validatedData = $request->validate([
                'anomaly_id' => 'required|integer|exists:pointage_badge_anomalies,id',
                'action' => 'required|string|in:APPROVE,REJECT,MODIFY,ADD_AS_ANOMALY', // ✅ AJOUT
                'date' => 'sometimes|date',
                'sens' => 'sometimes|string|in:ENTREE,SORTIE,IN,OUT,in,out,entree,sortie',
                'description' => 'sometimes|nullable|string|max:500',
                'correction_reason' => 'nullable|string|max:500'
            ]);

            $anomaly = PointageBadgeAnomaly::findOrFail($validatedData['anomaly_id']);
            
            DB::beginTransaction();

            // ✅ NORMALISATION DU SENS avant utilisation
            if (isset($validatedData['sens'])) {
                $sens = strtolower($validatedData['sens']);
                if (in_array($sens, ['entree', 'in'])) {
                    $validatedData['sens'] = 'in';
                } elseif (in_array($sens, ['sortie', 'out'])) {
                    $validatedData['sens'] = 'out';
                }
            }

            $pointage = null;

            switch ($validatedData['action']) {
                case 'APPROVE':
                    // Approuver l'anomalie et créer un pointage normal
                    $pointage = PointageBadge::create([
                        'badge_id' => $anomaly->badge_id,
                        'user_id' => $anomaly->user_id,
                        'date' => $anomaly->date,
                        'sens' => $anomaly->sens,
                        'port' => $anomaly->port,
                        'description' => $anomaly->description,
                        'nbr_update' => 1,
                        'edited' => true
                    ]);
                    
                    $anomaly->update([
                        'status' => 'APPROVED',
                        'corrected_at' => now(),
                        'correction_reason' => $validatedData['correction_reason']
                    ]);
                    
                    $message = 'Anomalie approuvée et pointage créé';
                    break;

                case 'REJECT':
                // ✅ CORRECTION: Rejeter l'anomalie sans créer de pointage
                $anomaly->update([
                    'status' => 'REJECTED',
                    'corrected_at' => now(),
                    'correction_reason' => $validatedData['correction_reason']
                ]);
                
                // ✅ $pointage reste null car on ne crée pas de pointage pour REJECT
                $message = 'Anomalie rejetée';
                break;

                case 'MODIFY':
                    // Modifier et créer un pointage normal
                    $pointage = PointageBadge::create([
                        'badge_id' => $anomaly->badge_id,
                        'user_id' => $anomaly->user_id,
                        'date' => $validatedData['date'] ?? $anomaly->date,
                        'sens' => $validatedData['sens'] ?? $anomaly->sens,
                        'port' => $anomaly->port,
                        'description' => !empty($validatedData['description']) ? $validatedData['description'] : ($anomaly->description ?? ''),
                        'nbr_update' => 1,
                        'edited' => true
                    ]);
                    
                    $anomaly->update([
                        'status' => 'MODIFIED',
                        'corrected_at' => now(),
                        'correction_reason' => $validatedData['correction_reason']
                    ]);
                    
                    $message = 'Anomalie modifiée et pointage créé';
                    break;

                case 'ADD_AS_ANOMALY':
                    // ✅ NOUVEAU CAS: Ajouter comme anomalie avec les nouvelles données
                    
                    // Créer une nouvelle anomalie avec les données modifiées
                    $newAnomalyData = [
                        'badge_id' => $anomaly->badge_id,
                        'user_id' => $anomaly->user_id,
                        'date' => $validatedData['date'] ?? $anomaly->date,
                        'sens' => $validatedData['sens'] ?? $anomaly->sens,
                        'port' => $anomaly->port,
                        'description' => !empty($validatedData['description']) ? $validatedData['description'] : ($anomaly->description ?? ''),
                        'anomaly_type' => 'MANUAL_CORRECTION', // Nouveau type pour les corrections manuelles
                        'anomaly_details' => json_encode([
                            [
                                'type' => 'MANUAL_CORRECTION',
                                'message' => 'Pointage ajouté comme anomalie suite à correction manuelle',
                                'severity' => 'MEDIUM',
                                'context' => [
                                    'original_anomaly_id' => $anomaly->id,
                                    'correction_reason' => $validatedData['correction_reason'],
                                    'corrected_by' => auth()->id(),
                                    'corrected_at' => now()->format('Y-m-d H:i:s'),
                                    'modifications' => [
                                        'date_changed' => isset($validatedData['date']) && $validatedData['date'] !== $anomaly->date,
                                        'sens_changed' => isset($validatedData['sens']) && $validatedData['sens'] !== $anomaly->sens,
                                        'description_changed' => isset($validatedData['description']) && $validatedData['description'] !== $anomaly->description,
                                    ]
                                ]
                            ]
                        ]),
                        'severity' => 'MEDIUM',
                        'status' => 'PENDING', // En attente de traitement
                        'created_at' => now()
                    ];

                    // Sauvegarder la nouvelle anomalie
                    $newAnomaly = PointageBadgeAnomaly::create($newAnomalyData);
                    
                    // Marquer l'anomalie originale comme traitée
                    $anomaly->update([
                        'status' => 'CORRECTED_AS_ANOMALY',
                        'corrected_at' => now(),
                        'correction_reason' => $validatedData['correction_reason']
                    ]);
                    
                    Log::info('Anomaly added as new anomaly', [
                        'original_anomaly_id' => $anomaly->id,
                        'new_anomaly_id' => $newAnomaly->id,
                        'corrected_by' => auth()->id(),
                        'modifications' => $newAnomalyData
                    ]);
                    
                    $message = 'Nouvelle anomalie créée avec les données corrigées';
                    $pointage = $newAnomaly; // Retourner la nouvelle anomalie dans la réponse
                    break;

                default:
                    throw new \Exception('Action non supportée');
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => $message,
                'anomaly' => $anomaly,
                'pointage' => $pointage ?? null,
                'data' => [
                    'action_performed' => $validatedData['action'],
                    'original_anomaly_id' => $anomaly->id,
                    'new_item_id' => $pointage ? $pointage->id : null,
                    'correction_reason' => $validatedData['correction_reason']
                ]
            ]);

        } catch (\Exception $exception) {
            DB::rollBack();
            Log::error('Error correcting anomaly', [
                'error' => $exception->getMessage(),
                'trace' => $exception->getTraceAsString(),
                'request_data' => $request->all()
            ]);
            return response()->json([
                'success' => false,
                'error' => $exception->getMessage()
            ], 500);
        }
    }

    /**
     * Get pointages for a specific date
     */
    public function getPointing($date)
    {
        try {
            $pointages = PointageBadge::with(['badge.type', 'user', 'door'])
                ->whereDate('date', $date)
                ->orderBy('date', 'desc')
                ->get();

            return response()->json([
                'success' => true,
                'data' => PointageBadgeResource::collection($pointages),
                'total' => $pointages->count()
            ]);
        } catch (\Exception $exception) {
            Log::error('Error getting pointings for date', ['date' => $date, 'error' => $exception->getMessage()]);
            return response()->json(['error' => $exception->getMessage()], 500);
        }
    }

    /**
     * Get anomaly pointages for a specific date
     */
    public function getAnomalyPointing($date)
    {
        try {
            $pointages = PointageBadge::with(['badge.type', 'user', 'door'])
                ->whereDate('date', $date)
                ->where(function($query) {
                    $query->where('edited', true)
                          ->orWhere('nbr_update', '>', 0)
                          ->orWhereNull('user_id');
                })
                ->orderBy('date', 'desc')
                ->get();

            return response()->json([
                'success' => true,
                'data' => PointageBadgeResource::collection($pointages),
                'total' => $pointages->count()
            ]);
        } catch (\Exception $exception) {
            Log::error('Error getting anomaly pointings', ['date' => $date, 'error' => $exception->getMessage()]);
            return response()->json(['error' => $exception->getMessage()], 500);
        }
    }

    /**
     * ✅ NOUVELLE MÉTHODE: Détection d'anomalies spécifiques aux sorties par bouton
     */
    private function detectButtonExitAnomalies($date, $portId)
    {
        $anomalies = [];
        $dateCarbon = Carbon::parse($date);
        
        Log::info('=== DÉBUT DÉTECTION ANOMALIES BOUTON EXIT ===', [
            'date' => $date,
            'port_id' => $portId
        ]);

        // ✅ ANOMALY 1: Trop de sorties par bouton dans un court laps de temps
        $recentButtonExits = PointageBadge::where('rfid', 'BUTTON_EXIT')
            ->where('port', $portId)
            ->where('date', '>', $dateCarbon->copy()->subMinutes(5)) // 5 minutes
            ->where('date', '<', $date)
            ->count();

        if ($recentButtonExits >= 3) {
            $anomalies[] = [
                'type' => 'BUTTON_OVERUSE',
                'message' => 'Trop de sorties par bouton dans les 5 dernières minutes (' . $recentButtonExits . ' sorties)',
                'severity' => 'MEDIUM',
                'context' => [
                    'recent_exits' => $recentButtonExits,
                    'time_window' => '5 minutes',
                    'port_id' => $portId
                ]
            ];
            Log::info('BUTTON ANOMALY DETECTED: BUTTON_OVERUSE', ['count' => $recentButtonExits]);
        }

        // ✅ ANOMALY 2: Sortie par bouton pendant les heures de pointe
        $hour = $dateCarbon->hour;
        $isRushHour = ($hour >= 7 && $hour <= 9) || ($hour >= 17 && $hour <= 19);
        
        if ($isRushHour) {
            $anomalies[] = [
                'type' => 'BUTTON_RUSH_HOUR',
                'message' => 'Exit button during peak hours',
                'severity' => 'LOW',
                'context' => [
                    'hour' => $hour,
                    'is_morning_rush' => $hour >= 7 && $hour <= 9,
                    'is_evening_rush' => $hour >= 17 && $hour <= 19,
                    'date' => $dateCarbon->toDateString()
                ]
            ];
            Log::info('BUTTON ANOMALY DETECTED: BUTTON_RUSH_HOUR', ['hour' => $hour]);
        }

        // ✅ ANOMALY 3: Sortie par bouton très tard ou très tôt
        $isVeryLate = $hour >= 22 || $hour <= 4;
        
        if ($isVeryLate) {
            $anomalies[] = [
                'type' => 'BUTTON_UNUSUAL_HOUR',
                'message' => 'Exit by button at an unusual time',
                'severity' => 'MEDIUM',
                'context' => [
                    'hour' => $hour,
                    'time' => $dateCarbon->format('H:i:s'),
                    'date' => $dateCarbon->toDateString()
                ]
            ];
            Log::info('BUTTON ANOMALY DETECTED: BUTTON_UNUSUAL_HOUR', ['hour' => $hour]);
        }

        Log::info('=== FIN DÉTECTION ANOMALIES BOUTON EXIT ===', [
            'total_anomalies' => count($anomalies),
            'anomaly_types' => collect($anomalies)->pluck('type')->toArray()
        ]);

        return $anomalies;
    }

    /**
     * ✅ NOUVELLE MÉTHODE: Sauvegarder une anomalie de bouton
     */
    private function saveAsButtonAnomaly($data, $anomalies)
    {
        return PointageBadgeAnomaly::create([
            'badge_id' => null, // Pas de badge pour un bouton
            'user_id' => null,  // Pas d'utilisateur spécifique
            'date' => $data['date'],
            'sens' => $data['sens'],
            'port' => $data['port'],
            'description' => $data['description'] ?? 'Exit by button',
            'anomaly_type' => $anomalies[0]['type'],
            'anomaly_details' => json_encode($anomalies),
            'severity' => $anomalies[0]['severity'],
            'status' => 'PENDING',
            'exit_type' => 'BUTTON', // ✅ NOUVEAU: Identifier comme sortie bouton
            'created_at' => now()
        ]);
    }



    /**
     * ✅ NOUVELLE MÉTHODE: Obtenir les statistiques par type de sortie
     */
    public function getExitTypeStatistics(Request $request)
    {
        try {
            $dateFrom = $request->input('date_from', now()->startOfMonth());
            $dateTo = $request->input('date_to', now()->endOfMonth());

            // Statistiques des sorties normales
            $rfidExits = PointageBadge::whereBetween('date', [$dateFrom, $dateTo])
                ->where('sens', 'out')
                ->where('rfid', '!=', 'BUTTON_EXIT')
                ->whereNotNull('badge_id')
                ->count();

            $buttonExits = PointageBadge::whereBetween('date', [$dateFrom, $dateTo])
                ->where('sens', 'out')
                ->where('rfid', 'BUTTON_EXIT')
                ->count();

            // Statistiques des anomalies par type
            $rfidAnomalies = PointageBadgeAnomaly::whereBetween('date', [$dateFrom, $dateTo])
                ->where('sens', 'out')
                ->where('exit_type', 'RFID_CARD')
                ->count();

            $buttonAnomalies = PointageBadgeAnomaly::whereBetween('date', [$dateFrom, $dateTo])
                ->where('sens', 'out')
                ->where('exit_type', 'BUTTON')
                ->count();

            // Évolution quotidienne par type
            $dailyEvolution = collect();
            $period = Carbon::parse($dateFrom);
            $endPeriod = Carbon::parse($dateTo);

            while ($period <= $endPeriod) {
                $dateStr = $period->toDateString();
                
                $dayRfidExits = PointageBadge::whereDate('date', $dateStr)
                    ->where('sens', 'out')
                    ->where('rfid', '!=', 'BUTTON_EXIT')
                    ->whereNotNull('badge_id')
                    ->count();

                $dayButtonExits = PointageBadge::whereDate('date', $dateStr)
                    ->where('sens', 'out')
                    ->where('rfid', 'BUTTON_EXIT')
                    ->count();

                $dailyEvolution->push([
                    'date' => $dateStr,
                    'rfid_exits' => $dayRfidExits,
                    'button_exits' => $dayButtonExits,
                    'total_exits' => $dayRfidExits + $dayButtonExits
                ]);

                $period->addDay();
            }

            return response()->json([
                'success' => true,
                'data' => [
                    'summary' => [
                        'total_exits' => $rfidExits + $buttonExits,
                        'rfid_exits' => $rfidExits,
                        'button_exits' => $buttonExits,
                        'rfid_percentage' => $rfidExits + $buttonExits > 0 ? round(($rfidExits / ($rfidExits + $buttonExits)) * 100, 2) : 0,
                        'button_percentage' => $rfidExits + $buttonExits > 0 ? round(($buttonExits / ($rfidExits + $buttonExits)) * 100, 2) : 0
                    ],
                    'anomalies' => [
                        'total_anomalies' => $rfidAnomalies + $buttonAnomalies,
                        'rfid_anomalies' => $rfidAnomalies,
                        'button_anomalies' => $buttonAnomalies
                    ],
                    'daily_evolution' => $dailyEvolution,
                    'period' => [
                        'from' => $dateFrom,
                        'to' => $dateTo
                    ]
                ]
            ]);

        } catch (\Exception $exception) {
            Log::error('Error getting exit type statistics', ['error' => $exception->getMessage()]);
            return response()->json([
                'success' => false,
                'error' => $exception->getMessage()
            ], 500);
        }
    }

    /**
     * ✅ NOUVELLE MÉTHODE: Filtrer les pointages par type de sortie
     */
    public function getPointagesByExitType(Request $request)
    {
        try {
            $exitType = $request->input('exit_type'); // 'RFID_CARD', 'BUTTON', ou 'ALL'
            $dateFrom = $request->input('date_from', now()->startOfDay());
            $dateTo = $request->input('date_to', now()->endOfDay());

            $query = PointageBadge::with(['badge', 'user', 'door'])
                ->whereBetween('date', [$dateFrom, $dateTo])
                ->where('sens', 'out');

            switch ($exitType) {
                case 'RFID_CARD':
                    $query->where('rfid', '!=', 'BUTTON_EXIT')
                        ->whereNotNull('badge_id');
                    break;
                
                case 'BUTTON':
                    $query->where('rfid', 'BUTTON_EXIT');
                    break;
                
                case 'ALL':
                default:
                    // Pas de filtre supplémentaire
                    break;
            }

            $pointages = $query->orderBy('date', 'desc')
                ->paginate($request->input('per_page', 50));

            return response()->json([
                'success' => true,
                'data' => $pointages->items(),
                'pagination' => [
                    'current_page' => $pointages->currentPage(),
                    'last_page' => $pointages->lastPage(),
                    'per_page' => $pointages->perPage(),
                    'total' => $pointages->total(),
                    'from' => $pointages->firstItem(),
                    'to' => $pointages->lastItem()
                ],
                'filter' => [
                    'exit_type' => $exitType,
                    'date_from' => $dateFrom,
                    'date_to' => $dateTo
                ]
            ]);

        } catch (\Exception $exception) {
            Log::error('Error getting pointages by exit type', ['error' => $exception->getMessage()]);
            return response()->json([
                'success' => false,
                'error' => $exception->getMessage()
            ], 500);
        }
    }

    /**
     * Show pointages with advanced filters (search functionality)
     */
    public function showPointing(Request $request)
    {
        try {
            $query = PointageBadge::with(['badge.type', 'badge.etat', 'user', 'door']);

            // Filtres de date
            if ($request->has('date_from') && $request->has('date_to')) {
                $dateFrom = $request->date_from;
                $dateTo = $request->date_to;
                
                // Log pour debug
                Log::info('Date range filter in showPointing', [
                    'date_from' => $dateFrom,
                    'date_to' => $dateTo,
                    'same_date' => $dateFrom === $dateTo
                ]);
                
                // Si c'est la même date, on veut toute la journée
                if ($dateFrom === $dateTo) {
                    $query->whereDate('date', $dateFrom);
                } else {
                    // Sinon, on utilise la plage avec les heures complètes
                    $dateFromFormatted = Carbon::parse($dateFrom)->startOfDay();
                    $dateToFormatted = Carbon::parse($dateTo)->endOfDay();
                    
                    $query->whereBetween('date', [$dateFromFormatted, $dateToFormatted]);
                }
            }

            if ($request->has('date')) {
                $query->whereDate('date', $request->date);
            }

            // Filtres par entités
            if ($request->has('user_id')) {
                $query->where('user_id', $request->user_id);
            }

            if ($request->has('badge_id')) {
                $query->where('badge_id', $request->badge_id);
            }

            if ($request->has('port_id')) {
                $query->where('port', $request->port_id);
            }

            if ($request->has('sens')) {
                $query->where('sens', $request->sens);
            }

            // Filtres par statut
            if ($request->has('edited')) {
                $query->where('edited', $request->boolean('edited'));
            }

            if ($request->has('has_anomaly')) {
                if ($request->boolean('has_anomaly')) {
                    $query->where(function($q) {
                        $q->where('edited', true)
                          ->orWhere('nbr_update', '>', 0)
                          ->orWhereNull('user_id');
                    });
                }
            }

            // Filtres textuels
            if ($request->has('search')) {
                $search = $request->search;
                $query->where(function($q) use ($search) {
                    $q->where('description', 'like', '%' . $search . '%')
                      ->orWhereHas('badge', function($badgeQuery) use ($search) {
                          $badgeQuery->where('rfid', 'like', '%' . $search . '%');
                      })
                      ->orWhereHas('user', function($userQuery) use ($search) {
                          $userQuery->where('name', 'like', '%' . $search . '%')
                                   ->orWhere('email', 'like', '%' . $search . '%');
                      });
                });
            }

            // Tri
            $sortBy = $request->input('sort_by', 'date');
            $sortOrder = $request->input('sort_order', 'desc');
            $query->orderBy($sortBy, $sortOrder);

            // Pagination
            $perPage = $request->input('per_page', 50);
            $pointages = $query->paginate($perPage);

            return response()->json([
                'success' => true,
                'data' => $pointages->items(),
                'pagination' => [
                    'current_page' => $pointages->currentPage(),
                    'last_page' => $pointages->lastPage(),
                    'per_page' => $pointages->perPage(),
                    'total' => $pointages->total(),
                    'from' => $pointages->firstItem(),
                    'to' => $pointages->lastItem()
                ]
            ]);

        } catch (\Exception $exception) {
            Log::error('Error in showPointing', ['error' => $exception->getMessage()]);
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la recherche',
                'error' => $exception->getMessage()
            ], 500);
        }
    }

    /**
     * NOUVELLE MÉTHODE: Pour tester spécifiquement les filtres de date
     */
    public function testDateFilter(Request $request)
    {
        try {
            $date = $request->input('date');
            $dateFrom = $request->input('date_from');
            $dateTo = $request->input('date_to');

            Log::info('Test date filter', [
                'date' => $date,
                'date_from' => $dateFrom,
                'date_to' => $dateTo
            ]);

            $query = PointageBadge::with(['badge', 'user', 'door']);

            if ($date) {
                // Test avec whereDate
                $results1 = $query->whereDate('date', $date)->get();
                
                // Test avec whereBetween pour toute la journée
                $startOfDay = Carbon::parse($date)->startOfDay();
                $endOfDay = Carbon::parse($date)->endOfDay();
                $results2 = PointageBadge::with(['badge', 'user', 'door'])
                    ->whereBetween('date', [$startOfDay, $endOfDay])
                    ->get();

                // Test avec LIKE pour voir le format des dates en BDD
                $results3 = PointageBadge::with(['badge', 'user', 'door'])
                    ->where('date', 'like', Carbon::parse($date)->format('Y-m-d') . '%')
                    ->get();

                return response()->json([
                    'success' => true,
                    'input_date' => $date,
                    'parsed_date' => Carbon::parse($date)->format('Y-m-d H:i:s'),
                    'start_of_day' => $startOfDay->format('Y-m-d H:i:s'),
                    'end_of_day' => $endOfDay->format('Y-m-d H:i:s'),
                    'results' => [
                        'whereDate' => [
                            'count' => $results1->count(),
                            'data' => $results1->take(3)->map(function($p) {
                                return [
                                    'id' => $p->id,
                                    'date' => $p->date,
                                    'badge_rfid' => $p->badge->rfid ?? null,
                                    'user_name' => $p->user->name ?? null
                                ];
                            })
                        ],
                        'whereBetween' => [
                            'count' => $results2->count(),
                            'data' => $results2->take(3)->map(function($p) {
                                return [
                                    'id' => $p->id,
                                    'date' => $p->date,
                                    'badge_rfid' => $p->badge->rfid ?? null,
                                    'user_name' => $p->user->name ?? null
                                ];
                            })
                        ],
                        'whereLike' => [
                            'count' => $results3->count(),
                            'data' => $results3->take(3)->map(function($p) {
                                return [
                                    'id' => $p->id,
                                    'date' => $p->date,
                                    'badge_rfid' => $p->badge->rfid ?? null,
                                    'user_name' => $p->user->name ?? null
                                ];
                            })
                        ]
                    ]
                ]);
            }

            return response()->json([
                'success' => false,
                'message' => 'Paramètre date requis'
            ], 400);

        } catch (\Exception $exception) {
            Log::error('Error in testDateFilter', [
                'error' => $exception->getMessage(),
                'trace' => $exception->getTraceAsString()
            ]);
            
            return response()->json([
                'success' => false,
                'error' => $exception->getMessage()
            ], 500);
        }
    }

    /**
     * Correction of anomaly pointage
     */
    public function correction_pointage_pnomalie(Request $request)
    {
        try {
            $validatedData = $request->validate([
                'id' => 'required|integer|exists:pointage_badges,id',
                'date' => 'required|date',
                'sens' => 'required|string|in:ENTREE,SORTIE,IN,OUT',
                'description' => 'nullable|string|max:500',
                'port' => 'sometimes|integer|exists:badge_ports,id',
                'correction_reason' => 'nullable|string|max:500'
            ]);

            $pointage = PointageBadge::findOrFail($validatedData['id']);
            
            DB::beginTransaction();

            // Log de la correction
            Log::info('Pointage anomaly correction', [
                'pointage_id' => $pointage->id,
                'old_values' => $pointage->only(['date', 'sens', 'description']),
                'new_values' => $validatedData,
                'corrected_by' => auth()->id(),
                'reason' => $validatedData['correction_reason'] ?? 'Non spécifié'
            ]);

            $pointage->update([
                'date' => $validatedData['date'],
                'sens' => $validatedData['sens'],
                'description' => $validatedData['description'] ?? $pointage->description,
                'port' => $validatedData['port'] ?? $pointage->port,
                'edited' => true
            ]);
            
            $pointage->increment('nbr_update');

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Anomalie corrigée avec succès',
                'data' => new PointageBadgeResource($pointage->load(['badge', 'user', 'door']))
            ]);

        } catch (ValidationException $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Erreur de validation',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $exception) {
            DB::rollBack();
            Log::error('Error correcting pointage anomaly', ['error' => $exception->getMessage()]);
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la correction',
                'error' => $exception->getMessage()
            ], 500);
        }
    }

    /**
     * NOUVELLE MÉTHODE: Save ID pour IoT (avec validation des ports)
    */

    // public function saveID(Request $request)
    // {
    //     try {
    //         $content = $request->getContent();
            
    //         if (!$content) {
    //             return response()->json([
    //                 'status' => 'error',
    //                 'message' => 'Aucune donnée reçue de l\'ESP32',
    //                 'line' => __LINE__,
    //                 'file' => __FILE__
    //             ], 400);
    //         }

    //         // Sauvegarder le contenu brut pour debug
    //         $text = PointageBadgeText::create(['text' => $content]);
            
    //         Log::info('ESP32 data received', ['content' => $content, 'text_id' => $text->id]);

    //         // Parser le JSON
    //         $lines = json_decode($content, true);
            
    //         if (!$lines || !is_array($lines)) {
    //             return response()->json([
    //                 'status' => 'error',
    //                 'message' => 'Format JSON invalide',
    //                 'line' => __LINE__,
    //                 'file' => __FILE__
    //             ], 400);
    //         }

    //         // Trier les pointages par date pour traitement séquentiel
    //         usort($lines, function($a, $b) {
    //             return strtotime($a['date']) - strtotime($b['date']);
    //         });

    //         DB::beginTransaction();

    //         $successCount = 0;
    //         $errorCount = 0;
    //         $unauthorizedCount = 0;
    //         $anomalyCount = 0;
    //         $buttonExitCount = 0; // ✅ NOUVEAU: Compteur pour les sorties par bouton
    //         $errors = [];
    //         $anomalies = [];

    //         foreach ($lines as $index => $line) {
    //             try {
    //                 // Validation des données requises
    //                 if (!isset($line['rfid']) || !isset($line['date']) || !isset($line['sens'])) {
    //                     $errors[] = "Ligne " . ($index + 1) . ": Données manquantes (rfid, date, sens requis)";
    //                     $errorCount++;
    //                     continue;
    //                 }

    //                 // ✅ NOUVEAU: Détection du type de sortie (RFID ou BOUTON)
    //                 $isButtonExit = isset($line['button_exit']) && $line['button_exit'] === true;
    //                 $isButtonExitRfid = $line['rfid'] === 'BUTTON_EXIT';
                    
    //                 if ($isButtonExit || $isButtonExitRfid) {
    //                     // ✅ TRAITEMENT SPÉCIAL POUR SORTIE PAR BOUTON
    //                     Log::info('Button exit detected', [
    //                         'ligne' => $index + 1,
    //                         'rfid' => $line['rfid'],
    //                         'button_exit_flag' => $isButtonExit,
    //                         'is_button_rfid' => $isButtonExitRfid,
    //                         'date' => $line['date']
    //                     ]);

    //                     // Normaliser le sens pour bouton (toujours 'out')
    //                     $sens = 'out';
    //                     $portId = $line['porte_id'];

    //                     // Préparer les données du pointage pour bouton
    //                     $pointageData = [
    //                         'rfid' => 'BUTTON_EXIT',
    //                         'date' => $line['date'],
    //                         'sens' => $sens,
    //                         'port' => $portId,
    //                         'badge_id' => null, // ✅ Pas de badge pour un bouton
    //                         'user_id' => null,  // ✅ Pas d'utilisateur spécifique pour un bouton
    //                         'description' => 'Exit by button - ' . date('Y-m-d H:i:s', strtotime($line['date'])),
    //                         'edited' => false,
    //                         'nbr_update' => 0
    //                         // ✅ REMARQUE: exit_type sera ajouté après la migration de la base de données
    //                     ];

    //                     // ✅ Pour les sorties par bouton, détection d'anomalies simplifiée
    //                     $detectedAnomalies = $this->detectButtonExitAnomalies($line['date'], $portId);

    //                     if (!empty($detectedAnomalies)) {
    //                         // Sauvegarder comme anomalie de bouton
    //                         $anomaly = $this->saveAsButtonAnomaly($pointageData, $detectedAnomalies);
    //                         $anomalyCount++;
                            
    //                         $anomalies[] = [
    //                             'ligne' => $index + 1,
    //                             'rfid' => 'BUTTON_EXIT',
    //                             'date' => $line['date'],
    //                             'sens' => $sens,
    //                             'type' => $detectedAnomalies[0]['type'],
    //                             'message' => $detectedAnomalies[0]['message'],
    //                             'severity' => $detectedAnomalies[0]['severity'],
    //                             'anomaly_id' => $anomaly->id,
    //                             'exit_type' => 'BUTTON'
    //                         ];

    //                         Log::warning('Button exit saved as anomaly', [
    //                             'ligne' => $index + 1,
    //                             'anomaly_id' => $anomaly->id,
    //                             'anomaly_type' => $detectedAnomalies[0]['type']
    //                         ]);

    //                     } else {
    //                         // ✅ CORRECTION: Créer le pointage normal pour bouton dans la table existante
    //                         $pointage = PointageBadge::create($pointageData);
                            
    //                         $buttonExitCount++;
    //                         $successCount++;

    //                         Log::info('Button exit normal créé', [
    //                             'ligne' => $index + 1,
    //                             'pointage_id' => $pointage->id,
    //                             'sens' => $sens,
    //                             'date' => $line['date'],
    //                             'exit_type' => 'BUTTON'
    //                         ]);
    //                     }

    //                     // Commit partiel
    //                     DB::commit();
    //                     DB::beginTransaction();
    //                     continue; // Passer au pointage suivant
    //                 }

    //                 // ✅ TRAITEMENT NORMAL POUR LES CARTES RFID (code existant)
                    
    //                 // Chercher le badge
    //                 $badge = Badge::where('rfid', $line['rfid'])->first();
    //                 if (!$badge) {
    //                     $errors[] = "Ligne " . ($index + 1) . ": Badge RFID '{$line['rfid']}' non trouvé";
    //                     $errorCount++;
    //                     continue;
    //                 }

    //                 // Vérification du port pour IoT
    //                 $portId = $line['porte_id'];
                    
    //                 if (!$this->isBadgeAuthorizedForPort($badge->id, $portId)) {
    //                     $authorizedPorts = $this->getAuthorizedPortsForBadge($badge->id);
    //                     $errors[] = "Ligne " . ($index + 1) . ": Badge '{$line['rfid']}' non autorisé pour le port {$portId}. Ports autorisés: " . $authorizedPorts->pluck('id')->join(', ');
    //                     $unauthorizedCount++;
    //                     $errorCount++;
    //                     continue;
    //                 }

    //                 // Normaliser le sens
    //                 $sens = strtolower($line['sens']);
    //                 if (in_array($sens, ['entree', 'in'])) {
    //                     $sens = 'in';
    //                 } elseif (in_array($sens, ['sortie', 'out'])) {
    //                     $sens = 'out';
    //                 }

    //                 Log::info('Before anomaly detection (RFID card)', [
    //                     'ligne' => $index + 1,
    //                     'badge_id' => $badge->id,
    //                     'rfid' => $line['rfid'],
    //                     'date' => $line['date'],
    //                     'sens' => $sens,
    //                     'port' => $portId,
    //                     'exit_type' => 'RFID_CARD'
    //                 ]);

    //                 // Détection d'anomalies pour cartes RFID
    //                 $detectedAnomalies = $this->detectAnomalies(
    //                     $badge->id,
    //                     $line['date'],
    //                     $sens,
    //                     $portId
    //                 );

    //                 Log::info('After anomaly detection (RFID card)', [
    //                     'ligne' => $index + 1,
    //                     'anomalies_found' => count($detectedAnomalies),
    //                     'anomaly_types' => collect($detectedAnomalies)->pluck('type')->toArray()
    //                 ]);

    //                 // Chercher l'affectation active
    //                 $pointageDate = Carbon::parse($line['date']);
    //                 $affectedBadge = AffectationBadge::where('badge_id', $badge->id)
    //                     ->where(function ($query) use ($pointageDate) {
    //                         $query->whereNull('date_fin_affectation')
    //                             ->orWhere(function ($query) use ($pointageDate) {
    //                                 $query->whereDate('date_affectation', '<=', $pointageDate)
    //                                     ->whereDate('date_fin_affectation', '>=', $pointageDate);
    //                             });
    //                     })->first();

    //                 // Préparer les données du pointage pour carte RFID
    //                 $pointageData = [
    //                     'rfid' => $line['rfid'],
    //                     'date' => $line['date'],
    //                     'sens' => $sens,
    //                     'port' => $portId,
    //                     'badge_id' => $badge->id,
    //                     'user_id' => $affectedBadge ? $affectedBadge->user_id : null,
    //                     'description' => $affectedBadge ? $affectedBadge->description : null,
    //                     'edited' => false,
    //                     'nbr_update' => 0
    //                     // ✅ REMARQUE: exit_type sera ajouté après la migration
    //                 ];

    //                 // Décision: Pointage normal ou anomalie
    //                 if (!empty($detectedAnomalies)) {
    //                     // Sauvegarder comme anomalie
    //                     $anomaly = $this->saveAsAnomaly($pointageData, $detectedAnomalies, $badge->id);
    //                     $anomalyCount++;
                        
    //                     $anomalies[] = [
    //                         'ligne' => $index + 1,
    //                         'rfid' => $line['rfid'],
    //                         'date' => $line['date'],
    //                         'sens' => $sens,
    //                         'type' => $detectedAnomalies[0]['type'],
    //                         'message' => $detectedAnomalies[0]['message'],
    //                         'severity' => $detectedAnomalies[0]['severity'],
    //                         'anomaly_id' => $anomaly->id,
    //                         'exit_type' => $sens === 'out' ? 'RFID_CARD' : null
    //                     ];

    //                     Log::warning('RFID card pointage saved as anomaly', [
    //                         'ligne' => $index + 1,
    //                         'rfid' => $line['rfid'],
    //                         'anomaly_id' => $anomaly->id,
    //                         'anomaly_type' => $detectedAnomalies[0]['type'],
    //                         'exit_type' => $sens === 'out' ? 'RFID_CARD' : null
    //                     ]);

    //                 } else {
    //                     // Créer le pointage normal pour carte RFID
    //                     $pointage = PointageBadge::create($pointageData);
    //                     $successCount++;

    //                     Log::info('RFID card pointage normal créé', [
    //                         'ligne' => $index + 1,
    //                         'rfid' => $line['rfid'],
    //                         'pointage_id' => $pointage->id,
    //                         'sens' => $sens,
    //                         'date' => $line['date'],
    //                         'exit_type' => $sens === 'out' ? 'RFID_CARD' : null
    //                     ]);
    //                 }

    //                 // Commit partiel
    //                 DB::commit();
    //                 DB::beginTransaction();

    //             } catch (\Exception $e) {
    //                 $errorCount++;
    //                 $errors[] = "Ligne " . ($index + 1) . ": " . $e->getMessage();
                    
    //                 Log::error('Erreur traitement ligne IoT', [
    //                     'line_index' => $index,
    //                     'line_data' => $line,
    //                     'error' => $e->getMessage()
    //                 ]);
    //             }
    //         }

    //         DB::commit();

    //         // ✅ Réponse avec comptage amélioré
    //         $response = [
    //             'status' => 'success',
    //             'message' => "Traitement terminé - {$successCount} pointages normaux ({$buttonExitCount} sorties bouton), {$anomalyCount} anomalies détectées",
    //             'line' => __LINE__,
    //             'file' => __FILE__,
    //             'data' => [
    //                 'total_received' => count($lines),
    //                 'success_count' => $successCount,
    //                 'button_exit_count' => $buttonExitCount, // ✅ NOUVEAU
    //                 'rfid_card_count' => $successCount - $buttonExitCount, // ✅ NOUVEAU
    //                 'anomaly_count' => $anomalyCount,
    //                 'error_count' => $errorCount,
    //                 'unauthorized_count' => $unauthorizedCount,
    //                 'errors' => $errors,
    //                 'anomalies_detected' => $anomalies
    //             ]
    //         ];

    //         // Ajustement du statut selon les résultats
    //         if ($errorCount > 0 || $anomalyCount > 0) {
    //             $response['status'] = 'partial_success';
    //             $response['message'] = "Traitement partiel - {$successCount} pointages normaux";
                
    //             if ($buttonExitCount > 0) {
    //                 $response['message'] .= " (dont {$buttonExitCount} sorties bouton)";
    //             }
                
    //             if ($anomalyCount > 0) {
    //                 $response['message'] .= ", {$anomalyCount} anomalies détectées";
    //             }
                
    //             if ($unauthorizedCount > 0) {
    //                 $response['message'] .= ", {$unauthorizedCount} refusés pour port non autorisé";
    //             }
                
    //             if ($errorCount > 0) {
    //                 $response['message'] .= ", {$errorCount} erreurs";
    //             }
    //         }

    //         Log::info('Traitement IoT terminé avec différenciation RFID/Bouton', $response['data']);

    //         return response()->json($response, 200);

    //     } catch (\Exception $e) {
    //         DB::rollBack();
            
    //         Log::error('Erreur saveID IoT avec gestion bouton', [
    //             'error' => $e->getMessage(),
    //             'trace' => $e->getTraceAsString(),
    //             'content' => $request->getContent()
    //         ]);

    //         return response()->json([
    //             'status' => 'error',
    //             'message' => $e->getMessage(),
    //             'line' => $e->getLine(),
    //             'file' => $e->getFile()
    //         ], 400);
    //     }
    // }
    public function saveID(Request $request)
    {
        try {
            $content = $request->getContent();
            
            if (!$content) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'No data received from ESP32',
                    'line' => __LINE__,
                    'file' => __FILE__
                ], 400);
            }

            // Sauvegarder le contenu brut pour debug
            $text = PointageBadgeText::create(['text' => $content]);
            
            Log::info('ESP32 data received', ['content' => $content, 'text_id' => $text->id]);

            // Parser le JSON
            $lines = json_decode($content, true);
            
            if (!$lines || !is_array($lines)) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Invalid JSON format',
                    'line' => __LINE__,
                    'file' => __FILE__
                ], 400);
            }

            // Trier les pointages par date pour traitement séquentiel
            usort($lines, function($a, $b) {
                return strtotime($a['date']) - strtotime($b['date']);
            });

            DB::beginTransaction();

            $successCount = 0;
            $errorCount = 0;
            $unauthorizedCount = 0; // ✅ NOUVEAU: Compteur pour les accès non autorisés
            $anomalyCount = 0;
            $buttonExitCount = 0;
            $errors = [];
            $anomalies = [];
            $accessAttempts = []; // ✅ NOUVEAU: Liste des tentatives d'accès

            foreach ($lines as $index => $line) {
                try {
                    // Validation des données requises
                    if (!isset($line['rfid']) || !isset($line['date']) || !isset($line['sens'])) {
                        $errors[] = "Ligne " . ($index + 1) . ": Missing data (rfid, date, sens required)";
                        $errorCount++;
                        continue;
                    }

                    // ✅ TRAITEMENT SPÉCIAL POUR SORTIE PAR BOUTON (inchangé)
                    $isButtonExit = isset($line['button_exit']) && $line['button_exit'] === true;
                    $isButtonExitRfid = $line['rfid'] === 'BUTTON_EXIT';
                    
                    if ($isButtonExit || $isButtonExitRfid) {
                        // Code existant pour bouton exit...
                        Log::info('Button exit detected', [
                            'ligne' => $index + 1,
                            'rfid' => $line['rfid'],
                            'date' => $line['date']
                        ]);

                        $sens = 'out';
                        $portId = $line['porte_id'];

                        $pointageData = [
                            'rfid' => 'BUTTON_EXIT',
                            'date' => $line['date'],
                            'sens' => $sens,
                            'port' => $portId,
                            'badge_id' => null,
                            'user_id' => null,
                            'description' => 'Exit by button - ' . date('Y-m-d H:i:s', strtotime($line['date'])),
                            'edited' => false,
                            'nbr_update' => 0
                        ];

                        $detectedAnomalies = $this->detectButtonExitAnomalies($line['date'], $portId);

                        if (!empty($detectedAnomalies)) {
                            $anomaly = $this->saveAsButtonAnomaly($pointageData, $detectedAnomalies);
                            $anomalyCount++;
                        } else {
                            $pointage = PointageBadge::create($pointageData);
                            $buttonExitCount++;
                            $successCount++;
                        }

                        DB::commit();
                        DB::beginTransaction();
                        continue;
                    }

                    // ✅ TRAITEMENT POUR LES CARTES RFID AVEC VÉRIFICATIONS D'AUTORISATION
                    
                    $portId = $line['porte_id'];
                    $portInfo = $this->getPortInfo($portId);
                    $portLabel = $portInfo ? $portInfo->label : "Port {$portId}";

                    // 1. Chercher le badge
                    $badge = Badge::where('rfid', $line['rfid'])->first();
                    
                    if (!$badge) {
                        // ✅ TENTATIVE D'ACCÈS: Badge non trouvé
                        $attempt = AccessAttempt::createBadgeNotFoundAttempt(
                            $line['rfid'],
                            $portId,
                            $portLabel,
                            strtolower($line['sens']),
                            $line['date']
                        );
                        
                        $accessAttempts[] = [
                            'ligne' => $index + 1,
                            'rfid' => $line['rfid'],
                            'date' => $line['date'],
                            'type' => 'BADGE_NOT_FOUND',
                            'message' => "Badge '{$line['rfid']}' not found",
                            'user_name' => 'Unknown',
                            'port_label' => $portLabel,
                            'attempt_id' => $attempt->id
                        ];
                        
                        $unauthorizedCount++;
                        $errorCount++;
                        
                        Log::warning('Access attempt - Badge not found', [
                            'ligne' => $index + 1,
                            'rfid' => $line['rfid'],
                            'port_id' => $portId,
                            'attempt_id' => $attempt->id
                        ]);
                        
                        DB::commit();
                        DB::beginTransaction();
                        continue;
                    }

                    // 2. Vérifier si le badge est actif
                    if (!$badge->actif) {
                        $user = $this->getUserFromBadgeAffectation($badge->id, Carbon::parse($line['date']));
                        
                        // ✅ TENTATIVE D'ACCÈS: Badge inactif
                        $attempt = AccessAttempt::createBadgeInactiveAttempt(
                            $line['rfid'],
                            $badge,
                            $user,
                            $portId,
                            $portLabel,
                            strtolower($line['sens']),
                            $line['date']
                        );
                        
                        $accessAttempts[] = [
                            'ligne' => $index + 1,
                            'rfid' => $line['rfid'],
                            'date' => $line['date'],
                            'type' => 'BADGE_INACTIVE',
                            'message' => "Badge '{$line['rfid']}' inactive",
                            'user_name' => $user ? $user->name : 'Unknown',
                            'port_label' => $portLabel,
                            'attempt_id' => $attempt->id
                        ];
                        
                        $unauthorizedCount++;
                        $errorCount++;
                        
                        Log::warning('Access attempt - Badge inactive', [
                            'ligne' => $index + 1,
                            'rfid' => $line['rfid'],
                            'badge_id' => $badge->id,
                            'attempt_id' => $attempt->id
                        ]);
                        
                        DB::commit();
                        DB::beginTransaction();
                        continue;
                    }

                    // 3. ✅ VÉRIFICATION PRINCIPALE: Port autorisé
                    if (!$this->isBadgeAuthorizedForPort($badge->id, $portId)) {
                        $user = $this->getUserFromBadgeAffectation($badge->id, Carbon::parse($line['date']));
                        $authorizedPorts = $this->getAuthorizedPortsForBadge($badge->id)->toArray();
                        
                        // ✅ TENTATIVE D'ACCÈS: Port non autorisé
                        $attempt = AccessAttempt::createUnauthorizedPortAttempt(
                            $line['rfid'],
                            $badge,
                            $user,
                            $portId,
                            $portLabel,
                            strtolower($line['sens']),
                            $line['date'],
                            $authorizedPorts
                        );
                        
                        $accessAttempts[] = [
                            'ligne' => $index + 1,
                            'rfid' => $line['rfid'],
                            'date' => $line['date'],
                            'type' => 'UNAUTHORIZED_PORT',
                            'message' => "Badge '{$line['rfid']}' not authorized for port {$portLabel}",
                            'user_name' => $user ? $user->name : 'Unknown',
                            'port_label' => $portLabel,
                            'authorized_ports' => collect($authorizedPorts)->pluck('label')->join(', '),
                            'attempt_id' => $attempt->id
                        ];
                        
                        $unauthorizedCount++;
                        $errorCount++;
                        
                        Log::warning('Access attempt - Unauthorized port', [
                            'ligne' => $index + 1,
                            'rfid' => $line['rfid'],
                            'badge_id' => $badge->id,
                            'port_id' => $portId,
                            'user_name' => $user ? $user->name : 'Unknown',
                            'authorized_ports' => collect($authorizedPorts)->pluck('id')->toArray(),
                            'attempt_id' => $attempt->id
                        ]);
                        
                        DB::commit();
                        DB::beginTransaction();
                        continue;
                    }

                    // 4. ✅ POINTAGE AUTORISÉ - Traitement normal
                    
                    // Normaliser le sens
                    $sens = strtolower($line['sens']);
                    if (in_array($sens, ['entree', 'in'])) {
                        $sens = 'in';
                    } elseif (in_array($sens, ['sortie', 'out'])) {
                        $sens = 'out';
                    }

                    Log::info('Processing authorized access', [
                        'ligne' => $index + 1,
                        'badge_id' => $badge->id,
                        'rfid' => $line['rfid'],
                        'date' => $line['date'],
                        'sens' => $sens,
                        'port' => $portId
                    ]);

                    // Détection d'anomalies pour cartes RFID autorisées
                    $detectedAnomalies = $this->detectAnomalies(
                        $badge->id,
                        $line['date'],
                        $sens,
                        $portId
                    );

                    // Chercher l'affectation active
                    $pointageDate = Carbon::parse($line['date']);
                    $affectedBadge = AffectationBadge::where('badge_id', $badge->id)
                        ->where(function ($query) use ($pointageDate) {
                            $query->whereNull('date_fin_affectation')
                                ->orWhere(function ($query) use ($pointageDate) {
                                    $query->whereDate('date_affectation', '<=', $pointageDate)
                                        ->whereDate('date_fin_affectation', '>=', $pointageDate);
                                });
                        })->first();

                    // Préparer les données du pointage pour carte RFID autorisée
                    $pointageData = [
                        'rfid' => $line['rfid'],
                        'date' => $line['date'],
                        'sens' => $sens,
                        'port' => $portId,
                        'badge_id' => $badge->id,
                        'user_id' => $affectedBadge ? $affectedBadge->user_id : null,
                        'description' => $affectedBadge ? $affectedBadge->description : null,
                        'edited' => false,
                        'nbr_update' => 0
                    ];

                    // Décision: Pointage normal ou anomalie
                    if (!empty($detectedAnomalies)) {
                        // Sauvegarder comme anomalie
                        $anomaly = $this->saveAsAnomaly($pointageData, $detectedAnomalies, $badge->id);
                        $anomalyCount++;
                        
                        $anomalies[] = [
                            'ligne' => $index + 1,
                            'rfid' => $line['rfid'],
                            'date' => $line['date'],
                            'sens' => $sens,
                            'type' => $detectedAnomalies[0]['type'],
                            'message' => $detectedAnomalies[0]['message'],
                            'severity' => $detectedAnomalies[0]['severity'],
                            'anomaly_id' => $anomaly->id,
                            'exit_type' => $sens === 'out' ? 'RFID_CARD' : null
                        ];

                        Log::warning('RFID card pointage saved as anomaly', [
                            'ligne' => $index + 1,
                            'rfid' => $line['rfid'],
                            'anomaly_id' => $anomaly->id,
                            'anomaly_type' => $detectedAnomalies[0]['type']
                        ]);

                    } else {
                        // Créer le pointage normal pour carte RFID autorisée
                        $pointage = PointageBadge::create($pointageData);
                        $successCount++;

                        Log::info('Authorized RFID card pointage created', [
                            'ligne' => $index + 1,
                            'rfid' => $line['rfid'],
                            'pointage_id' => $pointage->id,
                            'sens' => $sens,
                            'date' => $line['date'],
                            'user_name' => $affectedBadge && $affectedBadge->user ? $affectedBadge->user->name : 'No user'
                        ]);
                    }

                    // Commit partiel
                    DB::commit();
                    DB::beginTransaction();

                } catch (\Exception $e) {
                    $errorCount++;
                    $errors[] = "Ligne " . ($index + 1) . ": " . $e->getMessage();
                    
                    Log::error('Erreur traitement ligne IoT', [
                        'line_index' => $index,
                        'line_data' => $line,
                        'error' => $e->getMessage()
                    ]);
                }
            }

            DB::commit();

            // ✅ Réponse avec comptage des tentatives d'accès
            $response = [
                'status' => 'success',
                'message' => "Processing completed - {$successCount} authorized entries, {$unauthorizedCount} blocked access attempts, {$anomalyCount} anomalies detected",
                'line' => __LINE__,
                'file' => __FILE__,
                'data' => [
                    'total_received' => count($lines),
                    'success_count' => $successCount,
                    'button_exit_count' => $buttonExitCount,
                    'rfid_card_count' => $successCount - $buttonExitCount,
                    'anomaly_count' => $anomalyCount,
                    'unauthorized_count' => $unauthorizedCount, // ✅ NOUVEAU
                    'error_count' => $errorCount,
                    'errors' => $errors,
                    'anomalies_detected' => $anomalies,
                    'access_attempts' => $accessAttempts // ✅ NOUVEAU
                ]
            ];

            // Ajustement du statut selon les résultats
            if ($errorCount > 0 || $anomalyCount > 0 || $unauthorizedCount > 0) {
                $response['status'] = 'partial_success';
                $response['message'] = "Partial processing - {$successCount} authorized entries";
                
                if ($buttonExitCount > 0) {
                    $response['message'] .= " (dont {$buttonExitCount} sorties bouton)";
                }
                
                if ($unauthorizedCount > 0) {
                    $response['message'] .= ", {$unauthorizedCount} unauthorized access attempts";
                }
                
                if ($anomalyCount > 0) {
                    $response['message'] .= ", {$anomalyCount} anomalies detected";
                }
                
                if ($errorCount > 0) {
                    $response['message'] .= ", {$errorCount} erreurs";
                }
            }

            Log::info('Traitement IoT terminé avec gestion des tentatives d\'accès', $response['data']);

            return response()->json($response, 200);

        } catch (\Exception $e) {
            DB::rollBack();
            
            Log::error('Erreur saveID IoT avec gestion tentatives d\'accès', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'content' => $request->getContent()
            ]);

            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
                'line' => $e->getLine(),
                'file' => $e->getFile()
            ], 400);
        }
    }

    /**
     * ✅ NOUVELLES MÉTHODES POUR GÉRER LES TENTATIVES D'ACCÈS
     */

    /**
     * Récupérer toutes les tentatives d'accès avec filtres
     */
    public function getAccessAttempts(Request $request)
    {
        try {
            $query = AccessAttempt::with(['badge', 'user', 'port'])
                ->orderBy('attempted_at', 'desc');

            // Filtres par date
            if ($request->has('date_from') && $request->has('date_to')) {
                $dateFrom = $request->date_from;
                $dateTo = $request->date_to;
                
                if ($dateFrom === $dateTo) {
                    $query->whereDate('attempted_at', $dateFrom);
                } else {
                    $dateFromFormatted = Carbon::parse($dateFrom)->startOfDay();
                    $dateToFormatted = Carbon::parse($dateTo)->endOfDay();
                    $query->whereBetween('attempted_at', [$dateFromFormatted, $dateToFormatted]);
                }
            }

            // Autres filtres
            if ($request->has('attempt_type') && $request->attempt_type) {
                $query->where('attempt_type', $request->attempt_type);
            }

            if ($request->has('severity') && $request->severity) {
                $query->where('severity', $request->severity);
            }

            if ($request->has('port_id') && $request->port_id) {
                $query->where('port_id', $request->port_id);
            }

            if ($request->has('rfid') && $request->rfid) {
                $query->where('rfid', 'like', '%' . $request->rfid . '%');
            }

            if ($request->has('user_name') && $request->user_name) {
                $query->where('user_name', 'like', '%' . $request->user_name . '%');
            }

            $perPage = $request->input('per_page', 50);
            $attempts = $query->paginate($perPage);

            return response()->json([
                'success' => true,
                'data' => $attempts->items(),
                'pagination' => [
                    'current_page' => $attempts->currentPage(),
                    'last_page' => $attempts->lastPage(),
                    'per_page' => $attempts->perPage(),
                    'total' => $attempts->total(),
                    'from' => $attempts->firstItem(),
                    'to' => $attempts->lastItem()
                ]
            ]);

        } catch (\Exception $exception) {
            Log::error('Error getting access attempts', ['error' => $exception->getMessage()]);
            return response()->json([
                'success' => false,
                'error' => $exception->getMessage()
            ], 500);
        }
    }

     /**
     * Statistiques des tentatives d'accès
     */
    public function getAccessAttemptsStatistics(Request $request)
    {
        try {
            $dateFrom = $request->input('date_from', now()->startOfMonth());
            $dateTo = $request->input('date_to', now()->endOfMonth());

            // Statistiques générales
            $totalAttempts = AccessAttempt::whereBetween('attempted_at', [$dateFrom, $dateTo])->count();
            
            // Par type de tentative
            $byType = AccessAttempt::whereBetween('attempted_at', [$dateFrom, $dateTo])
                ->select('attempt_type', DB::raw('count(*) as count'))
                ->groupBy('attempt_type')
                ->get()
                ->pluck('count', 'attempt_type');

            // Par sévérité
            $bySeverity = AccessAttempt::whereBetween('attempted_at', [$dateFrom, $dateTo])
                ->select('severity', DB::raw('count(*) as count'))
                ->groupBy('severity')
                ->get()
                ->pluck('count', 'severity');

            // Par port
            $byPort = AccessAttempt::with('port')
                ->whereBetween('attempted_at', [$dateFrom, $dateTo])
                ->select('port_id', 'port_label', DB::raw('count(*) as count'))
                ->groupBy('port_id', 'port_label')
                ->orderBy('count', 'desc')
                ->limit(10)
                ->get();

            // Top badges avec tentatives
            $topBadges = AccessAttempt::with('badge')
                ->whereBetween('attempted_at', [$dateFrom, $dateTo])
                ->whereNotNull('badge_id')
                ->select('badge_id', 'rfid', DB::raw('count(*) as attempt_count'))
                ->groupBy('badge_id', 'rfid')
                ->orderBy('attempt_count', 'desc')
                ->limit(10)
                ->get();

            // Évolution par jour
            $dailyEvolution = AccessAttempt::whereBetween('attempted_at', [$dateFrom, $dateTo])
                ->select(DB::raw('DATE(attempted_at) as date'), DB::raw('count(*) as count'))
                ->groupBy(DB::raw('DATE(attempted_at)'))
                ->orderBy('date')
                ->get();

            return response()->json([
                'success' => true,
                'data' => [
                    'total_attempts' => $totalAttempts,
                    'by_type' => $byType,
                    'by_severity' => $bySeverity,
                    'by_port' => $byPort,
                    'top_badges' => $topBadges,
                    'daily_evolution' => $dailyEvolution,
                    'period' => [
                        'from' => $dateFrom,
                        'to' => $dateTo
                    ]
                ]
            ]);

        } catch (\Exception $exception) {
            Log::error('Error getting access attempts statistics', ['error' => $exception->getMessage()]);
            return response()->json([
                'success' => false,
                'error' => $exception->getMessage()
            ], 500);
        }
    }

    /**
     * Dashboard des tentatives d'accès
     */
    public function getAccessAttemptsDashboard(Request $request)
    {
        try {
            $today = now()->toDateString();
            $thisWeek = now()->startOfWeek();
            $thisMonth = now()->startOfMonth();

            $dashboard = [
                'today' => [
                    'total' => AccessAttempt::whereDate('attempted_at', $today)->count(),
                    'unauthorized_port' => AccessAttempt::whereDate('attempted_at', $today)
                        ->where('attempt_type', 'UNAUTHORIZED_PORT')->count(),
                    'badge_not_found' => AccessAttempt::whereDate('attempted_at', $today)
                        ->where('attempt_type', 'BADGE_NOT_FOUND')->count(),
                    'badge_inactive' => AccessAttempt::whereDate('attempted_at', $today)
                        ->where('attempt_type', 'BADGE_INACTIVE')->count(),
                ],
                'this_week' => [
                    'total' => AccessAttempt::where('attempted_at', '>=', $thisWeek)->count(),
                    'by_day' => AccessAttempt::where('attempted_at', '>=', $thisWeek)
                        ->select(DB::raw('DATE(attempted_at) as date'), DB::raw('count(*) as count'))
                        ->groupBy(DB::raw('DATE(attempted_at)'))
                        ->orderBy('date')
                        ->get(),
                ],
                'this_month' => [
                    'total' => AccessAttempt::where('attempted_at', '>=', $thisMonth)->count(),
                    'most_frequent_ports' => AccessAttempt::with('port')
                        ->where('attempted_at', '>=', $thisMonth)
                        ->select('port_id', 'port_label', DB::raw('count(*) as count'))
                        ->groupBy('port_id', 'port_label')
                        ->orderBy('count', 'desc')
                        ->limit(5)
                        ->get(),
                ],
                'recent_attempts' => AccessAttempt::with(['badge', 'user', 'port'])
                    ->where('attempt_type', 'UNAUTHORIZED_PORT')
                    ->orderBy('attempted_at', 'desc')
                    ->limit(10)
                    ->get(),
            ];

            return response()->json([
                'success' => true,
                'data' => $dashboard
            ]);

        } catch (\Exception $exception) {
            Log::error('Error getting access attempts dashboard', ['error' => $exception->getMessage()]);
            return response()->json([
                'success' => false,
                'error' => $exception->getMessage()
            ], 500);
        }
    }


    /**
     * Get saved ID
     */
    public function getID(Request $request)
    {
        try {
            $type = $request->input('type', 'system');
            $id = cache()->get('pointage_' . $type . '_id');

            return response()->json([
                'success' => true,
                'id' => $id
            ]);
        } catch (\Exception $exception) {
            Log::error('Error getting ID', ['error' => $exception->getMessage()]);
            return response()->json([
                'success' => false,
                'error' => $exception->getMessage()
            ], 500);
        }
    }

    /**
     * Save system logs
     */
    public function saveLog(Request $request)
    {
        try {
            $validatedData = $request->validate([
                'message' => 'required|string',
                'level' => 'required|string|in:info,warning,error,debug',
                'context' => 'nullable|array'
            ]);

            Log::log(
                $validatedData['level'],
                $validatedData['message'],
                $validatedData['context'] ?? []
            );

            return response()->json([
                'success' => true,
                'message' => 'Log sauvegardé avec succès'
            ]);
        } catch (\Exception $exception) {
            Log::error('Error saving log', ['error' => $exception->getMessage()]);
            return response()->json([
                'success' => false,
                'error' => $exception->getMessage()
            ], 500);
        }
    }

    /**
     * Get system logs (limited)
     */
    public function getLog(Request $request)
    {
        try {
            $date = $request->input('date', now()->format('Y-m-d'));
            $level = $request->input('level', 'all');
            
            // Pour des raisons de sécurité, retourner seulement un message
            // Les vrais logs doivent être consultés via les fichiers système
            return response()->json([
                'success' => true,
                'message' => 'Consultez les fichiers de logs système pour plus de détails',
                'logs' => []
            ]);
        } catch (\Exception $exception) {
            Log::error('Error getting logs', ['error' => $exception->getMessage()]);
            return response()->json([
                'success' => false,
                'error' => $exception->getMessage()
            ], 500);
        }
    }

    /**
     * Get statistics for pointages
     */
    public function getStatistics(Request $request)
    {
        try {
            $dateFrom = $request->input('date_from', now()->startOfMonth());
            $dateTo = $request->input('date_to', now()->endOfMonth());

            $stats = [
                'total_pointages' => PointageBadge::whereBetween('date', [$dateFrom, $dateTo])->count(),
                'entrees' => PointageBadge::whereBetween('date', [$dateFrom, $dateTo])
                    ->whereIn('sens', ['ENTREE', 'IN'])->count(),
                'sorties' => PointageBadge::whereBetween('date', [$dateFrom, $dateTo])
                    ->whereIn('sens', ['SORTIE', 'OUT'])->count(),
                'anomalies' => PointageBadge::whereBetween('date', [$dateFrom, $dateTo])
                    ->where('edited', true)->count(),
                'users_actifs' => PointageBadge::whereBetween('date', [$dateFrom, $dateTo])
                    ->whereNotNull('user_id')->distinct('user_id')->count(),
                'badges_utilises' => PointageBadge::whereBetween('date', [$dateFrom, $dateTo])
                    ->distinct('badge_id')->count()
            ];

            return response()->json([
                'success' => true,
                'data' => $stats,
                'period' => [
                    'from' => $dateFrom,
                    'to' => $dateTo
                ]
            ]);

        } catch (\Exception $exception) {
            Log::error('Error getting statistics', ['error' => $exception->getMessage()]);
            return response()->json([
                'success' => false,
                'error' => $exception->getMessage()
            ], 500);
        }
    }
}