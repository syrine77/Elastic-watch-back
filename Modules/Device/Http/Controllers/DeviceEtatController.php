<?php

namespace Modules\Device\Http\Controllers;

use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Device\API\DeviceEtatResource;
use Modules\Device\Http\Requests\DeviceEtatRequest;
use Modules\Device\Repositories\DeviceEtatRepository;

class DeviceEtatController extends Controller
{
    /**
     * @var DeviceEtatRepository
     */
    private $repo;

    public function __construct()
    {
        $this->repo = resolve(DeviceEtatRepository::class);
    }
    /**
     * get all etats devices
     * @param Request
     * @return JsonResponse
     *  @OA\Get(
     *     path="/api/device_etats",
     *     summary="Get list of device etats  with pagination",
     *     tags={"device etats"},
     *     description="Returns list of device etats with pagination",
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
            $etats =  $this->repo->allQuery()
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

            return $etats;
        } catch (\Exception $exception) {
            return $exception->getMessage();
        }
    }
    /**
     * @param Request
     * @return DeviceEtatResource
     * * @OA\Get(
     *     path="/api/device_etats/all",
     *     summary="Get list of all etats  device",
     *     tags={"device etats"},
     *     description="Returns list of all etats device with pagination",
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
        $etats = $this->index($request);

        return $etats;
    }
    /**
     * store etat device
     * @param DeviceEtatRequest
     * @return object
     * * @OA\Post(
     *    path="/api/device_etats",
     *    summary="Store new etat device",
     *    tags={"device etats"},
     *    description="create etat device",
     *    @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *            required={"designation"},
     *            @OA\Property(property="designation", type="string"),
     *         ),
     *    ),
     *    @OA\Response(response=200, description="Successful operation",@OA\JsonContent()),
     * ),
     */
    public function store(DeviceEtatRequest $request)
    {
        $input = $request->validated();
        try {
            $input['created_by'] = auth()->id();
            $etat = $this->repo->create($input);
            return $this->repo->passViewAfterCreated($etat, 'etat');
        } catch (\Exception $exception) {
            return $exception->getMessage();
        }
    }
    /**
     * Show the specified resource.
     * @param int $id
     * @return Renderable
     * @OA\Get(
     *     path="/api/device_etats/{id}",
     *     summary="Show etat device",
     *     tags={"device etats"},
     *     description="show etat device",
     *     @OA\Response(response=200, description="show espace details"),
     *     @OA\Parameter(
     *          description="id of etat device to show",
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
        return new DeviceEtatResource(
            $this->repo->find(
                $id
            )
        );
    }
    /**
     * @param DeviceEtatRequest
     *  * @OA\Put(
     *    path="/api/device_etats/{id}",
     *    summary="Update etat device",
     *    tags={"device etats"},
     *    description="update etat device",
     *    @OA\Response(response=201, description="created with sucess",@OA\JsonContent()),
     *    @OA\Parameter(
     *          description="id of etat device to update",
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
     *            required={"designation"},
     *            @OA\Property(property="designation", type="string"),
     *         ),
     *    ),
     *
     * ),
     */
    public function update(DeviceEtatRequest $request)
    {
        try {
            $input = $request->validated();
            $input['updated_by'] = auth()->id();

            $etat = $this->repo->update($input, $request['id']);

            return $this->repo->passViewAfterUpdated($etat, 'etat');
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
     *     path="/api/device_etats/{id}",
     *     summary="Delete etat device",
     *     tags={"device etats"},
     *     description="delete etat device",
     *     @OA\Response(response=202, description="Successful operation"),
     *     @OA\Parameter(
     *          description="id of etat device to delete",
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
        return $this->repo->passViewAfterDeleted($this->repo->delete($id), 'device_etats');
    }
}
