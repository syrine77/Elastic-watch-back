<?php

namespace Modules\Pointage\Http\Controllers;

use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Pointage\Repositories\EtatBadgeRepository;
use Modules\Pointage\Http\Requests\EtatBadgeRequest;

class EtatBadgeController extends Controller
{
    /**
     * @var EtatBadgeRepository
     */
    private $repo;

    public function __construct()
    {
        $this->repo = resolve(EtatBadgeRepository::class);
    }

    /**
     * Get all etat badges with pagination
     * @param Request $request
     * @return JsonResponse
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
            
            $etatBadges = $this->repo->allQuery()
                ->when(
                    $request->has('filter'),
                    function ($query) use ($request) {
                        $query->where('title', 'like', '%' . $request->filter . '%');
                        return $query;
                    }
                )
                ->orderBy($sortBy, $orderBy)
                ->paginate($request->input('perPage') ?? config('constants.pagination'));

            return $etatBadges;
        } catch (\Exception $exception) {
            return response()->json(['error' => $exception->getMessage()], 500);
        }
    }

    /**
     * Get all etat badges without pagination
     * @param Request $request
     * @return JsonResponse
     */
    public function all(Request $request)
    {
        $request->merge(["perPage" => 0]);
        return $this->index($request);
    }

    /**
     * Store a newly created etat badge
     * @param EtatBadgeRequest $request
     * @return JsonResponse
     */
    public function store(Request $request)
    {
        try {
            $input = $request->validate([
                'title' => 'required|string|max:255',
                'color' => 'required|string|max:7' // Pour les codes couleur hex
            ]);

            $etatBadge = $this->repo->create($input);
            return $this->repo->passViewAfterCreated($etatBadge, 'etat_badges');
        } catch (\Exception $exception) {
            return response()->json(['error' => $exception->getMessage()], 500);
        }
    }

    /**
     * Show the specified etat badge
     * @param int $id
     * @return JsonResponse
     */
    public function show($id)
    {
        try {
            return $this->repo->find($id);
        } catch (\Exception $exception) {
            return response()->json(['error' => $exception->getMessage()], 500);
        }
    }

    /**
     * Update the specified etat badge
     * @param Request $request
     * @param int $id
     * @return JsonResponse
     */
    public function update(Request $request, $id)
    {
        try {
            $input = $request->validate([
                'title' => 'required|string|max:255',
                'color' => 'required|string|max:7'
            ]);
            
            $input['id'] = $id;
            $etatBadge = $this->repo->update($input, $id);
            return $this->repo->passViewAfterUpdated($etatBadge, 'etat_badges');
        } catch (\Exception $exception) {
            return response()->json(['error' => $exception->getMessage()], 500);
        }
    }

    /**
     * Remove the specified etat badge
     * @param int $id
     * @return JsonResponse
     */
    public function destroy($id)
    {
        try {
            return $this->repo->passViewAfterDeleted($this->repo->delete($id), 'etat_badge');
        } catch (\Exception $exception) {
            return response()->json(['error' => $exception->getMessage()], 500);
        }
    }
}