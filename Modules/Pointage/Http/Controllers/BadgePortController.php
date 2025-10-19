<?php

namespace Modules\Pointage\Http\Controllers;

use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Log;
use Modules\Pointage\API\BadgeResource;
use Modules\Pointage\Entities\Badge;
use Modules\Pointage\Entities\BadgePort;
use Modules\Pointage\Http\Requests\BadgePortRequest;
use Modules\Pointage\Repositories\BadgePortRepository;

class BadgePortController extends Controller
{

    /**
     * @var BadgePortRepository
     */

    private $repo;

    public function __construct()
    {
        $this->repo = resolve(BadgePortRepository::class);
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
            $badges =  $this->repo->allQuery()
                /*->with("badges")
                  ->with("etat")
                 ->with("historique")*/
                ->with("badges", function ($query) {
                    $query->with('getBadgeAffectedName');
                })

                ->when(
                    $request->has('label'),
                    function ($query) use ($request) {
                        return $query->where('label', 'like', '%' . $request->label . '%');
                    }
                )
                ->when(
                    !auth()->user(),
                    // ->can('manage port badges')
                    function ($query) use ($request) {
                        $user_id = auth()->user()->employer->id;
                        return $query->whereJsonContains('assigned', $user_id);
                    }
                )
                ->when(
                    $request->has('code'),
                    function ($query) use ($request) {
                        return $query->where('rfid',  'like', '%' . $request->code . '%');
                    }
                )
                ->orderBy(
                    $sortBy,
                    $orderBy
                )->paginate(
                    $request->input('perPage') ?? config('constants.pagination'),
                );

            return $badges;
        } catch (\Exception $exception) {
            return $exception->getMessage();
        }
    }

    /**
     * ✅ NOUVELLE MÉTHODE : Récupérer tous les ports affectés à un badge spécifique
     * 
     * @param int $badgeId
     * @return \Illuminate\Http\JsonResponse
     */
    public function getPortsByBadge(int $badgeId)
    {
        try {
            Log::info("Fetching ports for badge ID: {$badgeId}");
            
            // Vérifier si le badge existe
            $badge = Badge::find($badgeId);
            if (!$badge) {
                return response()->json([
                    'error' => 'Badge not found',
                    'message' => "Badge with ID {$badgeId} does not exist"
                ], 404);
            }

            // Récupérer les ports affectés à ce badge via la table pivot
            $ports = BadgePort::whereHas('badges', function ($query) use ($badgeId) {
                $query->where('badge_id', $badgeId);
            })
            ->select('id', 'code', 'label', 'created_at')
            ->orderBy('label', 'asc')
            ->get();

            Log::info("Found " . $ports->count() . " ports for badge ID: {$badgeId}");

            return response()->json([
                'success' => true,
                'data' => $ports,
                'badge_id' => $badgeId,
                'total_ports' => $ports->count(),
                'message' => $ports->count() > 0 
                    ? "Found {$ports->count()} port(s) for this badge"
                    : "No ports assigned to this badge"
            ], 200);

        } catch (\Exception $exception) {
            Log::error("Error fetching ports for badge {$badgeId}: " . $exception->getMessage());
            
            return response()->json([
                'success' => false,
                'error' => 'Internal server error',
                'message' => 'An error occurred while fetching badge ports',
                'debug' => config('app.debug') ? $exception->getMessage() : null
            ], 500);
        }
    }

    public function all(Request $request)
    {
        Log::alert("in the all api ----------------------");
        $badges = $this->repo->allQuery()->when(
            !auth()->user(),
            // ->can('manage port badges')
            function ($query) use ($request) {
                $user_id = auth()->user()->id;
                return $query->whereJsonContains('assigned', $user_id);
            }
        )->with('badges.affectedTo.user')->get();

        return $badges;
    }

    public function store(BadgePortRequest $request)
    {
        $input = $request->validated();
        try {
            $input["code"] = rand(100000, 999999);
            $badge = $this->repo->create($input);
            /* if(isset($input['user_id']) ){
                AffectationBadge::create(['user_id' => $input["user_id"] ,'badge_id' => $badge['id'], 'date_affectation' => date('Y-m-d H:i:s')]);
                DB::table('badges')
                ->where('id', $badge['id'])
                ->update(['etat_id' => 2, 'actif' => 1]);
             }else if(isset($input['description'])){
                AffectationBadge::create(['badge_id' => $badge['id'], 'date_affectation' => date('Y-m-d H:i:s'),
                'description'=>$input["description"] ]);
                DB::table('badges')
                ->where('id', $badge['id'])
                ->update(['etat_id' => 2, 'actif' => 1]);
             } */
            return $this->repo->passViewAfterCreated($badge, 'badges');
        } catch (\Exception $exception) {
            return $exception->getMessage();
        }
    }

    
   public function show($id)
    {
        try {
            // ✅ SOLUTION : Charger les badges avec TOUTES les relations possibles
            $port = BadgePort::with([
                'badges' => function ($query) {
                    $query->with([
                        'getBadgeAffectedName.user:id,name,email,prenom', // Relation principale
                        'affectedTo.user:id,name,email,prenom',           // Alternative 1
                        'affected_to.user:id,name,email,prenom',          // Alternative 2
                        'affectation.user:id,name,email,prenom',          // Alternative 3
                        'type:id,title',                                  // Bonus: type de badge
                        'etat:id,title,color'                            // Bonus: état du badge
                    ]);
                }
            ])->findOrFail($id);

            return response()->json($port);
            
        } catch (\Exception $exception) {
            return response()->json([
                'error' => 'Port not found',
                'message' => $exception->getMessage()
            ], 404);
        }
    }

   
    public function update(BadgePortRequest $request)
    {

        try {

            $input = $request->validated();
            $badges = $this->repo->update($input, $request['id']);
            return $this->repo->passViewAfterUpdated($badges, 'badges');
        } catch (\Exception $exception) {
            return $exception->getMessage();
        }
    }



    public function destroy(int $id)
    {
        return $this->repo->passViewAfterDeleted($this->repo->delete($id), 'badge');
    }

    public function badges_not_aff_port(int $id)
    {
        $badges = Badge::whereDoesntHave('ports', function ($query) use ($id) {
            $query->where('badge_port_id', $id);
        })
            ->has('affectedTo')
            ->with(['affectedTo.user:id,name']) // ✅ relation directe vers user
            ->get();

        return $badges;
    }

    public function storeAffectBadgeToPort(Request $request)
    {
        //return $request->all();
        try {
            $port = BadgePort::find($request->port_id);
            $port->badges()->attach($request->badge_ids);
            return response()->json('Affectation réussi', 200);
        } catch (\Exception $exception) {
            return $exception->getMessage();
        }
    }

    public function desaffecterBadgePort(Request $request)
    {
        //return $request->all();
        try {
            $port = BadgePort::find($request->port_id);
            $port->badges()->detach($request->badge_id);
            return response()->json('Désaffectation réussi', 200);
        } catch (\Exception $exception) {
            return $exception->getMessage();
        }
    }
}
