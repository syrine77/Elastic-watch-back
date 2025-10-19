<?php

namespace Modules\Pointage\Http\Controllers;

use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Modules\Pointage\API\BadgeResource;
use Modules\Pointage\Entities\AffectationBadge;
use Modules\Pointage\Entities\Badge;
use Modules\Pointage\Entities\EtatBadge;
use Modules\Pointage\Entities\TypeBadge;
use Modules\Pointage\Http\Requests\BadgeRequest;
use Modules\Pointage\Repositories\BadgeRepository;

class BadgeController extends Controller
{
    /**
     * @var BadgeRepository
     */
    private $repo;

    public function __construct()
    {
        $this->repo = resolve(BadgeRepository::class);
    }


    public function index(Request $request)
    {
        try {
            $sortBy = 'created_at';
            $orderBy = 'desc';
            if ($request->input('sortBy')) {
                $sortBy = explode('-', $request->input('sortBy'))[0];
                $orderBy = explode('-', $request->input('sortBy'))[1];
            }

            $badges = $this->repo->allQuery()
                ->with([
                    'type',
                    'etat',
                    'historique' => function($query) {
                        $query->with('user')->orderBy('date_affectation', 'desc');
                    },
                    'ports',
                    'affectedTo' => function ($query) {
                        $query->with('user');
                    }
                ])
                ->when($request->has('actif'), function ($query) use ($request) {
                    return $query->where('actif', $request->actif);
                })
                ->when($request->has('type'), function ($query) use ($request) {
                    return $query->where('type_id', $request->type);
                })
                ->when($request->has('etat'), function ($query) use ($request) {
                    return $query->where('etat_id', $request->etat);
                })
                ->when($request->has('code'), function ($query) use ($request) {
                    return $query->where('rfid', 'like', '%' . $request->code . '%');
                })
                ->when($request->has('externe'), function ($query) use ($request) {
                    $externe = $request->externe;
                    return $query->where(function ($query) use ($externe) {
                        $query->whereHas('affectedTo', function ($query) use ($externe) {
                            $query->where('description', 'like', '%' . $externe . '%');
                        })
                        ->orWhereHas('historique', function ($query) use ($externe) {
                            $query->where('description', 'like', '%' . $externe . '%');
                        });
                    });
                })
                ->when($request->has('proprietaire'), function ($query) use ($request) {
                    $proprietaire = $request->proprietaire;
                    return $query->where(function ($query) use ($proprietaire) {
                        $query->whereHas('affectedTo', function ($query) use ($proprietaire) {
                            $query->where('user_id', $proprietaire);
                        })
                        ->orWhereHas('historique', function ($query) use ($proprietaire) {
                            $query->where('user_id', $proprietaire);
                        });
                    });
                })
                ->when($request->has('affectation_status'), function ($query) use ($request) {
                    if ($request->affectation_status === 'affected') {
                        return $query->whereHas('affectedTo');
                    } elseif ($request->affectation_status === 'not_affected') {
                        return $query->whereDoesntHave('affectedTo');
                    }
                })
                ->orderBy($sortBy, $orderBy)
                ->paginate($request->input('perPage') ?? config('constants.pagination'));

            return $badges;
        } catch (\Exception $exception) {
            return response()->json(['error' => $exception->getMessage()], 500);
        }
    }

    /**
     * Get all badges without pagination
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function all(Request $request)
    {   
        try {
            $badges = $this->repo->allQuery()
                ->with(['type', 'etat', 'historique', 'ports'])
                ->with(['affectedTo' => function ($query) {
                    // Utilise directement user au lieu de employee.user
                    $query->with('user:id,name,email');
                }])
                ->get();

            return response()->json([
                'data' => $badges,
                'total' => $badges->count()
            ], 200);
        } catch (\Exception $exception) {
            Log::error('Error in badge all', ['error' => $exception->getMessage()]);
            return response()->json(['error' => $exception->getMessage()], 500);
        }
    }

    public function store(Request $request)
    {   
        Log::info('Badge creation attempt', [
            'method' => $request->method(),
            'all_data' => $request->all(),
            'content_type' => $request->header('Content-Type')
        ]);

        try {
            // Validation des données
            $input = $request->validate([
                'rfid' => 'required|string|unique:badges,rfid|max:255',
                'type_id' => 'required|integer|exists:type_badges,id',
                'etat_id' => 'required|integer|exists:etat_badges,id',
                'actif' => 'sometimes|boolean',
                'user_id' => 'nullable|integer|exists:users,id',
                'description' => 'nullable|string|max:500',
                'port_ids' => 'nullable|array',
                'port_ids.*' => 'integer|exists:badge_ports,id',
                'port_order' => 'nullable|array', 
                'port_order.*' => 'integer|exists:badge_ports,id' 
            ]);

            Log::info('Validation passed', $input);

            // Définir actif à true par défaut
            $input['actif'] = $input['actif'] ?? true;

            // Validation métier : pas d'affectation double
            if (isset($input['user_id']) && isset($input['description'])) {
                return response()->json([
                    'error' => 'Validation failed',
                    'messages' => [
                        'user_id' => ['Un badge ne peut pas être affecté à la fois à un utilisateur et avoir une description externe.'],
                        'description' => ['Un badge ne peut pas être affecté à la fois à un utilisateur et avoir une description externe.']
                    ]
                ], 422);
            }

            DB::beginTransaction();

            // Créer le badge directement avec Eloquent
            $badge = Badge::create([
                'rfid' => $input['rfid'],
                'type_id' => $input['type_id'],
                'etat_id' => $input['etat_id'],
                'actif' => $input['actif'],
                'port_order' => isset($input['port_order']) ? json_encode($input['port_order']) : null // AJOUT: Sauvegarder port_order
            ]);

            Log::info('Badge created with ID', ['badge_id' => $badge->id]);

            // Gestion des affectations
            if (isset($input['user_id'])) {
                // Affectation à un utilisateur
                AffectationBadge::create([
                    'user_id' => $input["user_id"],
                    'badge_id' => $badge->id,
                    'date_affectation' => now()
                ]);
                
                // Mettre à jour l'état du badge (2 = affecté)
                $badge->update(['etat_id' => 2, 'actif' => true]);
                
                Log::info('Badge assigned to user', ['user_id' => $input['user_id']]);
                
            } elseif (isset($input['description'])) {
                // Affectation externe
                AffectationBadge::create([
                    'badge_id' => $badge->id,
                    'date_affectation' => now(),
                    'description' => $input["description"]
                ]);
                
                // Mettre à jour l'état du badge (2 = affecté)
                $badge->update(['etat_id' => 2, 'actif' => true]);
                
                Log::info('Badge assigned externally', ['description' => $input['description']]);
            }

            // Attacher les ports si spécifiés
            if (isset($input['port_ids']) && !empty($input['port_ids'])) {
                $badge->ports()->attach($input['port_ids']);
                Log::info('Ports attached to badge', ['port_ids' => $input['port_ids']]);
            }

            DB::commit();

            // Recharger le badge avec ses relations
            $badge->load(['type', 'etat', 'ports', 'affectedTo', 'historique']);

            return response()->json([
                'success' => true,
                'data' => $badge,
                'message' => 'Badge créé avec succès'
            ], 201);
            
        } catch (ValidationException $e) {
            DB::rollBack();
            Log::error('Validation failed', ['errors' => $e->errors()]);
            return response()->json([
                'error' => 'Validation failed',
                'messages' => $e->errors()
            ], 422);
        } catch (\Exception $exception) {
            DB::rollBack();
            Log::error('Badge creation failed', ['error' => $exception->getMessage(), 'trace' => $exception->getTraceAsString()]);
            return response()->json([
                'error' => 'Erreur lors de la création du badge',
                'message' => $exception->getMessage()
            ], 500);
        }
    }

    
    public function show($id)
    {
        try {
            $badge = Badge::with(['type', 'etat', 'ports', 'affectedTo', 'historique'])->find($id);
            
            if (!$badge) {
                return response()->json(['error' => 'Badge not found'], 404);
            }

            return response()->json([
                'success' => true,
                'data' => $badge
            ], 200);
        } catch (\Exception $exception) {
            Log::error('Error showing badge', ['id' => $id, 'error' => $exception->getMessage()]);
            return response()->json(['error' => $exception->getMessage()], 500);
        }
    }

    
     public function update(Request $request, $id)
    {
        try {
            // Vérifier si le badge existe
            $badge = Badge::find($id);
            if (!$badge) {
                return response()->json(['error' => 'Badge not found'], 404);
            }

            // Validation
            $input = $request->validate([
                'rfid' => 'sometimes|string|unique:badges,rfid,' . $id . '|max:255',
                'type_id' => 'sometimes|integer|exists:type_badges,id',
                'etat_id' => 'sometimes|integer|exists:etat_badges,id',
                'actif' => 'sometimes|boolean',
                'port_ids' => 'sometimes|array',
                'port_ids.*' => 'integer|exists:badge_ports,id',
                'port_order' => 'sometimes|array', // AJOUT: Validation pour port_order
                'port_order.*' => 'integer|exists:badge_ports,id' // AJOUT: Validation des IDs
            ]);

            Log::info('Badge update attempt', [
                'badge_id' => $id,
                'input' => $input,
                'badge_current_state' => [
                    'etat_id' => $badge->etat_id,
                    'actif' => $badge->actif,
                    'has_affectation' => $badge->affectedTo ? true : false
                ]
            ]);

            DB::beginTransaction();

            // Extraire port_ids et port_order avant de mettre à jour le badge
            $portIds = $input['port_ids'] ?? null;
            $portOrder = $input['port_order'] ?? null;
            
            unset($input['port_ids']); // Enlever port_ids des données de mise à jour du badge
            unset($input['port_order']); // AJOUT: Enlever port_order des données de mise à jour du badge

            // AJOUT: Gérer port_order dans les données de mise à jour du badge
            if ($portOrder !== null) {
                $input['port_order'] = json_encode($portOrder);
            }

            // Mettre à jour le badge
            $badge->update($input);

            // Gestion des ports SEULEMENT si port_ids est fourni
            if ($portIds !== null) {
                if (empty($portIds)) {
                    // Si array vide, détacher tous les ports
                    $badge->ports()->detach();
                    Log::info('All ports detached from badge', ['badge_id' => $id]);
                } else {
                    // Synchroniser avec les nouveaux ports
                    $badge->ports()->sync($portIds);
                    Log::info('Ports synchronized for badge', [
                        'badge_id' => $id,
                        'port_ids' => $portIds
                    ]);
                }
            }

            // AJOUT: Log pour port_order
            if ($portOrder !== null) {
                Log::info('Port order updated for badge', [
                    'badge_id' => $id,
                    'port_order' => $portOrder
                ]);
            }

            DB::commit();

            // Recharger avec les relations
            $badge->load(['type', 'etat', 'ports', 'affectedTo', 'historique']);
            
            Log::info('Badge updated successfully', [
                'badge_id' => $id,
                'updated_fields' => array_keys($input),
                'ports_updated' => $portIds !== null,
                'port_order_updated' => $portOrder !== null // AJOUT: Log pour port_order
            ]);

            return response()->json([
                'success' => true,
                'data' => $badge,
                'message' => 'Badge mis à jour avec succès'
            ], 200);
            
        } catch (ValidationException $e) {
            DB::rollBack();
            Log::error('Badge update validation failed', [
                'badge_id' => $id,
                'errors' => $e->errors()
            ]);
            return response()->json([
                'error' => 'Validation failed',
                'messages' => $e->errors()
            ], 422);
        } catch (\Exception $exception) {
            DB::rollBack();
            Log::error('Error updating badge', [
                'badge_id' => $id,
                'error' => $exception->getMessage(),
                'trace' => $exception->getTraceAsString()
            ]);
            return response()->json([
                'error' => $exception->getMessage()
            ], 500);
        }
    }

    
    public function destroy($id)
    {
        try {
            $badge = Badge::find($id);
            if (!$badge) {
                return response()->json(['error' => 'Badge not found'], 404);
            }

            DB::beginTransaction();

            // Supprimer les affectations liées
            AffectationBadge::where('badge_id', $id)->delete();
            
            // Détacher les ports
            $badge->ports()->detach();
            
            // Supprimer le badge (soft delete)
            $badge->delete();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Badge supprimé avec succès'
            ], 200);
        } catch (\Exception $exception) {
            DB::rollBack();
            Log::error('Error deleting badge', ['id' => $id, 'error' => $exception->getMessage()]);
            return response()->json(['error' => $exception->getMessage()], 500);
        }
    }


    public function getEtats()
    {
        try {
            $etats = EtatBadge::all();
            return response()->json([
                'success' => true,
                'data' => $etats
            ], 200);
        } catch (\Exception $exception) {
            Log::error('Error getting badge states', ['error' => $exception->getMessage()]);
            return response()->json(['error' => $exception->getMessage()], 500);
        }
    }

    /**
     * Get all badge types
     * @return \Illuminate\Http\JsonResponse
     * @OA\Get(
     *     path="/api/badges/types",
     *     summary="Get all badge types",
     *     tags={"Badges"},
     *     @OA\Response(response=200, description="List of badge types")
     * )
     */
    public function getTypes()
    {
        try {
            $types = TypeBadge::all();
            return response()->json([
                'success' => true,
                'data' => $types
            ], 200);
        } catch (\Exception $exception) {
            Log::error('Error getting badge types', ['error' => $exception->getMessage()]);
            return response()->json(['error' => $exception->getMessage()], 500);
        }
    }

    /**
     * Toggle badge active status
     * @param int $id
     * @return \Illuminate\Http\JsonResponse
     * @OA\Put(
     *     path="/api/badges/{id}/changeActif",
     *     summary="Toggle badge active status",
     *     tags={"Badges"},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Status changed successfully"),
     *     @OA\Response(response=404, description="Badge not found")
     * )
     */
    public function changeActif($id)
    {
        try {
            $badge = Badge::find($id);
            
            if (!$badge) {
                return response()->json(['error' => 'Badge not found'], 404);
            }

            $badge->actif = !$badge->actif;
            $badge->save();
            
            return response()->json([
                'success' => true,
                'message' => 'Statut changé avec succès',
                'data' => [
                    'id' => $badge->id,
                    'actif' => $badge->actif
                ]
            ], 200);
        } catch (\Exception $exception) {
            Log::error('Error changing badge status', ['id' => $id, 'error' => $exception->getMessage()]);
            return response()->json(['error' => $exception->getMessage()], 500);
        }
    }

    /**
     * Extract badge data to files
     * @return \Illuminate\Http\JsonResponse
     * @OA\Get(
     *     path="/api/badges/extract",
     *     summary="Extract badge data to files",
     *     tags={"Badges"},
     *     @OA\Response(response=200, description="Data extracted successfully")
     * )
     */
    public function extract_badge()
    {
        try {
            $badges = Badge::whereHas('affectedTo')
                ->with('affectedTo.user')  // Directement user au lieu de employee.user
                ->get();

            // Chemins des fichiers
            $rfidFilePath = storage_path('app/exports/rfids.txt');
            $nameFilePath = storage_path('app/exports/names.txt');

            // Créer le dossier s'il n'existe pas
            if (!file_exists(dirname($rfidFilePath))) {
                mkdir(dirname($rfidFilePath), 0755, true);
            }

            $rfidFileContent = '';
            $nameFileContent = '';

            foreach ($badges as $badge) {
                // RFID dans le premier fichier
                $rfidFileContent .= $badge->rfid . "\n";

                // Informations utilisateur dans le deuxième fichier
                if ($badge->affectedTo && $badge->affectedTo->user) {
                    $user = $badge->affectedTo->user;
                    $name = $user->name ?? '';
                    $nameFileContent .= $name . "\n";
                }
            }

            // Écrire les fichiers
            file_put_contents($rfidFilePath, $rfidFileContent);
            file_put_contents($nameFilePath, $nameFileContent);

            return response()->json([
                'success' => true,
                'message' => 'Extraction réussie',
                'data' => [
                    'badges_count' => $badges->count(),
                    'files' => [
                        'rfids' => $rfidFilePath,
                        'names' => $nameFilePath
                    ]
                ]
            ], 200);
        } catch (\Exception $exception) {
            Log::error('Error extracting badges', ['error' => $exception->getMessage()]);
            return response()->json(['error' => $exception->getMessage()], 500);
        }
    }
}