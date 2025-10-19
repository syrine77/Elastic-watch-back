<?php

namespace Modules\Pointage\Http\Controllers;

use Exception;
use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Validation\ValidationException;
use Modules\Pointage\Entities\Badge;
use Modules\Pointage\Repositories\TypeBadgeRepository;

class TypeBadgeController extends Controller
{
    /**
     * @var TypeBadgeRepository
     */

     private $repo;

     public function __construct()
     {
         $this->repo = resolve(TypeBadgeRepository::class);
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
            
            $typeBadges = $this->repo->allQuery()
                ->when(
                    $request->has('filter'),
                    function ($query) use ($request) {
                        $query->where('title', 'like', '%' . $request->filter . '%');
                        return $query;
                    }
                )
                ->orderBy($sortBy, $orderBy)
                ->paginate($request->input('perPage') ?? config('constants.pagination'));

            return $typeBadges;
        } catch (\Exception $exception) {
            return response()->json(['error' => $exception->getMessage()], 500);
        }
    }
 
     
     public function all(Request $request)
     {
         $request->merge(["perPage" => 0]);
         $badges = $this->index($request);
 
         return $badges;
     }


    /**
     * Store a newly created resource in storage.
     * @param Request $request
     * @return Renderable
     */
    public function store(Request $request)
    {
       try {
            $input = $request->validate([
                'title' => 'required|string|max:255|unique:type_badges,title'
            ]);

            $typeBadge = $this->repo->create($input);
            return $this->repo->passViewAfterCreated($typeBadge, 'type_badges');
        } catch (ValidationException $e) {
            return response()->json([
                'error' => 'Validation failed',
                'messages' => $e->errors()
            ], 422);
        } catch (Exception $exception) {
            return response()->json(['error' => $exception->getMessage()], 500);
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
            $typeBadge = $this->repo->find($id);
            
            if (!$typeBadge) {
                return response()->json(['error' => 'Type badge not found'], 404);
            }
            
            return response()->json(['data' => $typeBadge], 200);
        } catch (Exception $exception) {
            return response()->json(['error' => $exception->getMessage()], 500);
        }
    }



    /**
     * Update the specified resource in storage.
     * @param Request $request
     * @param int $id
     * @return Renderable
     */
    public function update(Request $request, $id)
    {
        try {
            // Vérifier si le type badge existe
            $existingTypeBadge = $this->repo->find($id);
            if (!$existingTypeBadge) {
                return response()->json(['error' => 'Type badge not found'], 404);
            }

            $input = $request->validate([
                'title' => 'required|string|max:255|unique:type_badges,title,' . $id
            ]);
            
            $input['id'] = $id;
            $typeBadge = $this->repo->update($input, $id);
            return $this->repo->passViewAfterUpdated($typeBadge, 'type_badges');
        } catch (ValidationException $e) {
            return response()->json([
                'error' => 'Validation failed',
                'messages' => $e->errors()
            ], 422);
        } catch (Exception $exception) {
            return response()->json(['error' => $exception->getMessage()], 500);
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
            // Vérifier si le type badge existe
            $existingTypeBadge = $this->repo->find($id);
            if (!$existingTypeBadge) {
                return response()->json(['error' => 'Type badge not found'], 404);
            }

            // Vérifier s'il y a des badges qui utilisent ce type
            $badgesCount = Badge::where('type_id', $id)->count();
            if ($badgesCount > 0) {
                return response()->json([
                    'error' => 'Cannot delete this type badge because it is being used by ' . $badgesCount . ' badge(s)'
                ], 409);
            }

            $result = $this->repo->delete($id);
            return $this->repo->passViewAfterDeleted($result, 'type_badge');
        } catch (Exception $exception) {
            return response()->json(['error' => $exception->getMessage()], 500);
        }
    }

    /**
     * Show the form for creating a new resource.
     * @return Renderable
     * @deprecated This method is for web views, not needed for API
     */
    public function create()
    {
        return response()->json(['message' => 'Use POST /api/type_badges to create a new type badge'], 200);
    }

    /**
     * Show the form for editing the specified resource.
     * @param int $id
     * @return Renderable
     * @deprecated This method is for web views, not needed for API
     */
    public function edit($id)
    {
        return response()->json(['message' => 'Use PUT /api/type_badges/' . $id . ' to update this type badge'], 200);
    }
}
