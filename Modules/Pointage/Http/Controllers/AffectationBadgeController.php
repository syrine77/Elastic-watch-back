<?php

namespace Modules\Pointage\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\Request;
use Modules\Pointage\API\AffectationBadgeResource;
use Modules\Pointage\Entities\AffectationBadge;
use Modules\Pointage\Entities\Badge;
use Modules\Pointage\Entities\BadgePort;
use Modules\Pointage\Http\Requests\AffectationBadgeRequest;
use Modules\Pointage\Repositories\AffectationBadgeRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use PgSql\Lob;

use function Amp\Dns\resolve;

class AffectationBadgeController extends Controller
{
    private $repo;

    public function __construct()
    {
        $this->repo = resolve(AffectationBadgeRepository::class);
    }

    /**
     * Get all affectations with pagination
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

            $affectations = $this->repo->allQuery()
                ->with(['badge', 'user'])
                ->when($request->has('filter'), function ($query) use ($request) {
                    $query->whereHas('badge', function ($q) use ($request) {
                        $q->where('rfid', 'like', '%' . $request->filter . '%');
                    });
                })
                ->orderBy($sortBy, $orderBy)
                ->paginate($request->input('perPage') ?? config('constants.pagination'));

            return response()->json($affectations);
        } catch (\Exception $exception) {
            return response()->json(['error' => $exception->getMessage()], 500);
        }
    }

    /**
     * Get all affectations without pagination
     */
    public function all(Request $request)
    {
        try {
            $affectations = AffectationBadge::with(['badge', 'user'])
                ->when($request->has('active_only'), function ($query) {
                    $query->whereNull('date_fin_affectation');
                })
                ->orderBy('created_at', 'desc')
                ->get();

            return response()->json([
                'data' => $affectations,
                'total' => $affectations->count()
            ]);
        } catch (\Exception $exception) {
            return response()->json(['error' => $exception->getMessage()], 500);
        }
    }

    /**
     * Store new affectation
     */
    public function store(AffectationBadgeRequest $request)
    {
        try {
            DB::beginTransaction();
            Log::info('AffectationBadgeController.store', $request->all());
            $input = $request->validated();
            $input['date_affectation'] = now();

            // Vérifier si le badge est déjà affecté
            $existingAffectation = AffectationBadge::where('badge_id', $input['badge_id'])
                ->whereNull('date_fin_affectation')
                ->first();

            if ($existingAffectation) {
                return response()->json([
                    'success' => false,
                    'message' => 'Ce badge est déjà affecté'
                ], 400);
            }

            // Créer l'affectation
            $affectation = AffectationBadge::create($input);

            // Mettre à jour le statut du badge
            $badge = Badge::find($input['badge_id']);
            $badge->etat_id = 2; // État "Affecté"
            $badge->actif = 1;
            $badge->save();

            // Affecter les ports si fournis
            if (isset($input['port_ids']) && is_array($input['port_ids'])) {
                $badge->ports()->sync($input['port_ids']);
            }

            DB::commit();

            // Charger les relations pour la réponse
            $affectation->load(['badge', 'user']);

            return response()->json([
                'success' => true,
                'message' => 'Badge affecté avec succès',
                'data' => new AffectationBadgeResource($affectation)
            ], 201);
        } catch (\Exception $exception) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de l\'affectation: ' . $exception->getMessage()
            ], 500);
        }
    }

    /**
     * Show specific affectation
     */
    public function show($id)
    {
        try {
            $affectation = AffectationBadge::with(['badge', 'user'])->find($id);
            if (!$affectation) {
                return response()->json(['error' => 'Affectation non trouvée'], 404);
            }

            return new AffectationBadgeResource($affectation);
        } catch (\Exception $exception) {
            return response()->json(['error' => $exception->getMessage()], 500);
        }
    }

    /**
     * Update affectation
     */
    public function update(AffectationBadgeRequest $request, $id)
    {
        try {
            DB::beginTransaction();

            $affectation = AffectationBadge::find($id);
            if (!$affectation) {
                return response()->json(['error' => 'Affectation non trouvée'], 404);
            }

            $input = $request->validated();
            $affectation->update($input);

            // Mettre à jour les ports si fournis
            if (isset($input['port_ids']) && is_array($input['port_ids'])) {
                $affectation->badge->ports()->sync($input['port_ids']);
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Affectation modifiée avec succès',
                'data' => new AffectationBadgeResource($affectation->load(['badge', 'user']))
            ]);
        } catch (\Exception $exception) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la modification: ' . $exception->getMessage()
            ], 500);
        }
    }

    /**
     * Terminate affectation (désaffecter)
     */
    public function destroy($badgeId)
    {
        try {
            DB::beginTransaction();

            // Trouver l'affectation active pour ce badge
            $affectation = AffectationBadge::where('badge_id', $badgeId)
                ->whereNull('date_fin_affectation')
                ->first();

            if (!$affectation) {
                return response()->json([
                    'success' => false,
                    'message' => 'Aucune affectation active trouvée pour ce badge'
                ], 404);
            }

            // Terminer l'affectation
            $affectation->date_fin_affectation = now();
            $affectation->save();

            // Mettre à jour le statut du badge
            $badge = Badge::find($badgeId);
            $badge->etat_id = 1; // État "Disponible"
            $badge->actif = 0;
            $badge->save();

            // Détacher tous les ports
            $badge->ports()->detach();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Badge désaffecté avec succès'
            ]);
        } catch (\Exception $exception) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la désaffectation: ' . $exception->getMessage()
            ], 500);
        }
    }

    /**
     * Get affectation history for a badge
     */
    public function history($badgeId)
    {
        try {
            $history = AffectationBadge::where('badge_id', $badgeId)
                ->with(['user', 'badge'])
                ->orderBy('date_affectation', 'desc')
                ->get();

            return response()->json([
                'success' => true,
                'data' => AffectationBadgeResource::collection($history)
            ]);
        } catch (\Exception $exception) {
            return response()->json(['error' => $exception->getMessage()], 500);
        }
    }

    /**
     * Get current active affectations
     */
    public function active()
    {
        try {
            $affectations = AffectationBadge::whereNull('date_fin_affectation')
                ->with(['badge', 'user'])
                ->orderBy('date_affectation', 'desc')
                ->get();

            return response()->json([
                'success' => true,
                'data' => AffectationBadgeResource::collection($affectations)
            ]);
        } catch (\Exception $exception) {
            return response()->json(['error' => $exception->getMessage()], 500);
        }
    }

    /**
     * Get users for specific port
     */
    public function allUsers($portId)
    {
        try {
            $rfids = [];
            $affectations = AffectationBadge::whereNull('date_fin_affectation')
                ->whereHas('badge', function ($query) use ($portId) {
                    $query->where('actif', 1)
                        ->whereHas('ports', function ($query2) use ($portId) {
                            $query2->where('badge_port_id', $portId);
                        });
                })
                ->with('badge')
                ->get();

            foreach ($affectations as $affectation) {
                $rfids[] = $affectation->badge->rfid;
            }

            return response()->json($rfids);
        } catch (\Exception $exception) {
            return response()->json(['error' => $exception->getMessage()], 500);
        }
    }

    public function getAllAffBadgesByUser($userId)
    {
        try {
            $allAffBadgesByUser = AffectationBadge::where('user_id', $userId)->with('badge')->orderBy('created_at', 'desc')->get();
            return response()->json([
                'data' => $allAffBadgesByUser,
            ]);
        } catch (\Exception $exception) {
            return response()->json(['error' => $exception->getMessage()], 500);
        }
    }
}
