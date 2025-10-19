<?php

namespace Modules\Pointage\Http\Controllers;


use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Pointage\Entities\AffectationBadge;
use Modules\Pointage\Entities\Badge;
use Modules\Pointage\Entities\PointageBadgeSuspect;
use Modules\Pointage\Repositories\PointingBadgeSuspectRepository;

class PointageBadgeSuspectController extends Controller
{
    /**
     * Display a listing of the resource.
     * @return Renderable
     */

    /**
     * @var PointingBadgeSuspectRepository
     */

    private $repo;

    public function __construct()
    {
        $this->repo = resolve(PointingBadgeSuspectRepository::class);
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
            $affectation_badges =  $this->repo->allQuery()
                ->with("employee")
                ->when(
                    $request->has('filter'),
                    function ($query) use ($request) {
                        $query->where('code', 'like', '%' . $request->filter . '%');
                        $query->where('sens', 'like', '%' . $request->filter . '%');
                        $query->where('date', 'like', '%' . $request->filter . '%');
                        return $query;
                    }
                )
                ->orderBy(
                    $sortBy,
                    $orderBy
                )->paginate(
                    $request->input('perPage') ?? config('constants.pagination'),
                );

            return $affectation_badges;
        } catch (\Exception $exception) {
            return $exception->getMessage();
        }
    }

    /**
     * Show the form for creating a new resource.
     * @return Renderable
     */
    public function create()
    {
        return view('grh::create');
    }

    /**
     * Store a newly created resource in storage.
     * @param Request $request
     * @return Renderable
     */
    public function store(Request $request)
    {
        //dd($request['rfid']);

        try {
            $badge = Badge::where('rfid', $request['code'])->first();
            $pointage = new PointageBadgeSuspect();
            $pointage->code = $request['code'];
            if ($badge) {
                $AffBadge = AffectationBadge::where('badge_id', $badge->id)->whereNull('date_fin_affectation')->first();
                if($AffBadge->user_id){
                    $pointage->user_id = $AffBadge->user_id;
                }/* else{
                    $pointage->description = $AffBadge->description;
                } */
            }
            $pointage->date = date('Y-m-d H:i:s');
            $pointage->sens = $request['sens'];
            $pointage->save();
            return response()->json(
                [
                    'success' => true,
                    'message' => "Pointage suspect success",
                ],
                200
            );
        } catch (\Exception $exception) {
            return $exception->getMessage();
        }
    }

    /**
     * Show the specified resource.
     * @param int $id
     * @return Renderable
     */


    /**
     * Show the form for editing the specified resource.
     * @param int $id
     * @return Renderable
     */
    public function edit($id)
    {
        return view('grh::edit');
    }

    /**
     * Update the specified resource in storage.
     * @param Request $request
     * @param int $id
     * @return Renderable
     */
    public function update(Request $request, $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     * @param int $id
     * @return Renderable
     */
    public function destroy($id)
    {
        //
    }

    public function storeOffline(Request $request)
    {
        $all = json_decode($request->getContent());
        foreach ($all as $data) {
            $badge = Badge::where('rfid', $data->code)->first();
            $pointage = new PointageBadgeSuspect();
            $pointage->code = $data->code;
            if ($badge) {
                $AffBadge = AffectationBadge::where('badge_id', $badge->id)->whereNull('date_fin_affectation')->first();
                if($AffBadge->user_id){
                    $pointage->user_id = $AffBadge->user_id;
                }/* else{
                    $pointage->description = $AffBadge->description;
                } */
            }
            $pointage->date = $data->date;
            $pointage->sens = $data->sens;
            $pointage->save();
        }
        return response()->json(
            [
                'success' => true,
                'message' => "Pointage success",
            ],
            200
        );
        /* return "Pointage success"; */
    }
}
