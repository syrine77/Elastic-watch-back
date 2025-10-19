<?php

namespace Modules\Region\Http\Controllers;

use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Region\API\RegionResource;
use Modules\Region\Http\Requests\RegionRequest;
use Modules\Region\Repositories\RegionRepository;

class RegionController extends Controller
{
   /**
     * @var RegionRepository
     */
    private $repo;

    public function __construct()
    {
        $this->repo = resolve(RegionRepository::class);
    }

    /**
     * get all regions
     * @param Request
     * @return JsonResponse
     *   @OA\Get(
     *     path="/api/regions",
     *     summary="Get list of regions with pagination",
     *     tags={"regions"},
     *     description="Returns list of regions with pagination",
     *     @OA\Response(response=200, description="Successful operation"),
     *     @OA\Parameter(
     *      description="number of result per page",
     *      in="query",
     *      name="perPage",
     *      required=false, 
     *      example="",
     *      @OA\Schema(
     *          type="integer",
     *          format="int64"
     *      )
     *     ),
     *      @OA\Parameter(
     *          description="sort of result, variable - ordre, exemple = created_at-desc",
     *          in="query",
     *          name="sortBy",
     *          required=false,
     *          example="",
     *          @OA\Schema(
     *              type="string"
     *          )
     *      ),
     *      @OA\Parameter(
     *          description="param to search %Like%",
     *          in="query",
     *          name="filter",
     *          required=false,
     *          example="",
     *          @OA\Schema(
     *              type="string"
     *          )
     *      )
     *  )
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
            $regions =  $this->repo->allQuery()
                ->with('country')
                ->when(
                    $request->has('filter'),
                    function ($query) use ($request) {
                        return $query->where('designation', 'like', '%' . $request->filter . '%');
                    }
                )
                ->orderBy(
                    $sortBy,
                    $orderBy
                )->paginate(
                    $request->input('perPage') ?? config('constants.pagination'),
                );

            return $regions;
        } catch (\Exception $exception) {
            return $exception->getMessage();
        }
    }

   /**
     * @param Request
     * @return RegionResource
     * @OA\Get(
     *     path="/api/regions/all",
     *     summary="Get list of all regions",
     *     tags={"regions"},
     *     description="Returns list of all regions with pagination",
     *     @OA\Response(response=200, description="Successful operation"),
     *      @OA\Parameter(
     *          description="sort of result, variable - ordre, exemple = created_at-desc",
     *          in="query",
     *          name="sortBy",
     *          required=false,
     *          example="",
     *          @OA\Schema(
     *           type="string"
     *          )
     *      ),
     *      @OA\Parameter(
     *          description="param to search %Like%",
     *          in="query",
     *          name="filter",
     *          required=false,
     *          example="",
     *          @OA\Schema(
     *            type="string"
     *          )
     *      )
     * )
     */
    public function all(Request $request)
    {
        $request->merge(["perPage"=> 0]);
        $regions = $this->index($request);

        return $regions;
    }



    /**
     * store region
     * @param RegionRequest
     * @return object
     *  * @OA\Post(
     *    path="/api/regions",
     *    summary="Store new region",
     *    tags={"regions"},
     *    description="create region",
     *    @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *              required={"designation", "country_id"},
     *              @OA\Property(property="designation", type="string"),
     *              @OA\Property(property="country_id", type="integer" ),
     *         ),
     *    ),
     *    @OA\Response(response=200, description="Successful operation",@OA\JsonContent()),
     * )
     */
    public function store(RegionRequest $request)
    {
        $input = $request->validated();
        try {
            $input['created_by'] = auth()->id();
            $region = $this->repo->create($input);
            return $this->repo->passViewAfterCreated($region, 'region');
        } catch (\Exception $exception) {
            return $exception->getMessage();
        }
    }

    /**
     * Show the specified resource.
     * @param int $id
     * @return Renderable
     *  * @OA\Get(
     *     path="/api/regions/{id}",
     *     summary="Show region",
     *     tags={"regions"},
     *     description="show region",
     *     @OA\Response(response=200, description="show region details"),
     *     @OA\Parameter(
     *          description="id of region to show",
     *          in="path",
     *          name="id",
     *          required=true,
     *          example="",
     *          @OA\Schema(
     *              type="integer",
     *              format="int64"
     *          )
     *      ),
     *  )
     */
    public function show($id)
    {
        return new RegionResource(
            $this->repo->find(
                $id
            )
        );
    }

    /**
     * @param RegionRequest
     *  * @OA\Put(
     *    path="/api/regions/{id}",
     *    summary="Update region",
     *    tags={"regions"},
     *    description="update region",
     *    @OA\Response(response=201, description="created with sucess",@OA\JsonContent()),
     *    @OA\Parameter(
     *          description="id of region to show",
     *          in="path",
     *          name="id",
     *          required=true,
     *          example="",
     *          @OA\Schema(
     *              type="integer",
     *              format="int64"
     *          )
     *     ),
     *    @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *              required={"designation", "country_id"},
     *              @OA\Property(property="designation", type="string"),
     *              @OA\Property(property="country_id", type="integer" ),
     *         ),
     *    ),
     *
     * )
     */
    public function update(RegionRequest $request)
    {
        try {

            $input = $request->validated();
            $input['updated_by'] = auth()->id();
            $region = $this->repo->update($input, $request['id']);
           
            return $this->repo->passViewAfterUpdated($region, 'region');
        } catch (\Exception $exception) {
            return $exception->getMessage();
        }
    }



    /**
     * @param  int  $id
     * @return JsonResponse
     * @throws Exception
     *  * @OA\Delete(
     *     path="/api/regions/{id}",
     *     summary="Delete region",
     *     tags={"regions"},
     *     description="delete region",
     *     @OA\Response(response=202, description="Successful operation"),
     *     @OA\Parameter(
     *          description="id of region to delete",
     *          in="path",
     *          name="id",
     *          required=true,
     *          example="",
     *          @OA\Schema(
     *              type="integer",
     *              format="int64"
     *          )
     *      ),
     *  )
     */
    public function destroy(int $id): JsonResponse
    {
        return $this->repo->passViewAfterDeleted($this->repo->delete($id), 'region');
    }
}
