<?php

namespace Modules\Espace\Http\Controllers;

use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Espace\API\NatureResource;
use Modules\Espace\Http\Requests\NatureRequest;
use Modules\Espace\Repositories\NatureRepository;

class NatureController extends Controller
{
    /**
     * @var NatureRepository
     */
    private $repo;

    public function __construct()
    {
        $this->repo = resolve(NatureRepository::class);
    }
    /**
     * get all natures
     * @param Request
     * @return JsonResponse
     *  @OA\Get(
     *     path="/api/natures",
     *     summary="Get list of natures with pagination",
     *     tags={"natures"},
     *     description="Returns list of natures with pagination",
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
            $espaces =  $this->repo->allQuery()

                ->when(
                    $request->has('filter'),
                    function ($query) use ($request) {
                        return $query->where('type', 'like', '%' . $request->filter . '%');
                    }
                )
                ->orderBy(
                    $sortBy,
                    $orderBy
                )->paginate(
                    $request->input('perPage') ?? config('constants.pagination'),
                );

            return $espaces;
        } catch (\Exception $exception) {
            return $exception->getMessage();
        }
    }
    /**
     * @param Request
     * @return NatureResource
     * * @OA\Get(
     *     path="/api/natures/all",
     *     summary="Get list of all natures",
     *     tags={"natures"},
     *     description="Returns list of all natures with pagination",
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
        $request->merge(["perPage" => 0]);
        $natures = $this->index($request);

        return $natures;
    }
    /**
     * store nature
     * @param NatureRequest
     * @return object
     * * @OA\Post(
     *    path="/api/natures",
     *    summary="Store new nature",
     *    tags={"natures"},
     *    description="create nature",
     *    @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *            required={"type"},
     *            @OA\Property(property="type", type="string"),
     *         ),
     *    ),
     *    @OA\Response(response=200, description="Successful operation",@OA\JsonContent()),
     * ),
     */
    public function store(NatureRequest $request)
    {
        $input = $request->validated();
        try {
            $input['created_by'] = auth()->id();
            $nature = $this->repo->create($input);
            return $this->repo->passViewAfterCreated($nature, 'nature');
        } catch (\Exception $exception) {
            return $exception->getMessage();
        }
    }
    /**
     * Show the specified resource.
     * @param int $id
     * @return Renderable
     * @OA\Get(
     *     path="/api/natures/{id}",
     *     summary="Show nature",
     *     tags={"natures"},
     *     description="show nature",
     *     @OA\Response(response=200, description="show espace details"),
     *     @OA\Parameter(
     *          description="id of nature to show",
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
        return new NatureResource(
            $this->repo->find(
                $id
            )
        );
    }
    /**
     * @param NatureRequest
     *  * @OA\Put(
     *    path="/api/natures/{id}",
     *    summary="Update nature",
     *    tags={"natures"},
     *    description="update nature",
     *    @OA\Response(response=201, description="created with sucess",@OA\JsonContent()),
     *    @OA\Parameter(
     *          description="id of nature to update",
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
     *            required={"type"},
     *            @OA\Property(property="type", type="string"),
     *         ),
     *    ),
     *
     * ),
     */
    public function update(NatureRequest $request)
    {
        try {
            $input = $request->validated();
            $input['updated_by'] = auth()->id();

            $nature = $this->repo->update($input, $request['id']);

            return $this->repo->passViewAfterUpdated($nature, 'nature');
        } catch (\Exception $exception) {
            return $exception->getMessage();
        }
    }
    /**
     * @param  int  $id
     * @return JsonResponse
     * @throws Exception
     * 
     *   * @OA\Delete(
     *     path="/api/natures/{id}",
     *     summary="Delete nature",
     *     tags={"natures"},
     *     description="delete nature",
     *     @OA\Response(response=202, description="Successful operation"),
     *     @OA\Parameter(
     *          description="id of nature to delete",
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
        return $this->repo->passViewAfterDeleted($this->repo->delete($id), 'natures');
    }
}