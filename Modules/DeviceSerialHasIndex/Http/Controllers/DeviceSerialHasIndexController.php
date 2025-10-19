<?php

namespace Modules\DeviceSerialHasIndex\Http\Controllers;

use Exception;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Illuminate\Contracts\Support\Renderable;
use Modules\Device\Entities\Device;
use Modules\Device\Entities\Scopes\DeviceScope;
use Modules\DeviceSerialHasIndex\Repositories\DeviceSerialHasIndexRepository;
use Modules\DeviceSerialHasIndex\API\DeviceSerialHasIndexResource;
use Modules\DeviceSerialHasIndex\Entities\DeviceSerialHasIndex;
use Modules\DeviceSerialHasIndex\Http\Requests\DeviceSerialHasIndexRequest;


class DeviceSerialHasIndexController extends Controller
{

    /**
     * @var DeviceSerialHasIndexRepository
     */
    private $repo;

    public function __construct()
    {
        $this->repo = resolve(DeviceSerialHasIndexRepository::class);
    }


    /**
     * get all DeviceSerialHasIndex
     * @param Request
     * @return JsonResponse
     * @OA\Get(
     *     path="/api/DeviceSerialHasIndex",
     *     summary="Get list of cutomers with pagination",
     *     tags={"DeviceSerialHasIndex"},
     *     description="Returns list of DeviceSerialHasIndex with pagination",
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
            $index = $this->repo->allQuery()
                ->with('device_serial')
                ->with('indice')
                /*->join('device_serial', function ($index)use($request){
                                $index->on('device_serial.id', '=', 'device_serial_has_indice.device_serial_id')
                                 ->select('device_serial.designation')
                                 ->where('device_serial_has_indice.device_serial_id',$request->device_serial_id);
                 })
                 /*->join('indice', function ($index)  use($request) {
                                $index->on('indice.id', '=', 'device_serial_has_indice.indice_id')
                                 ->select('indice.symbole','indice.designation')
                                ->where('device_serial_has_indice.indice_id',$request->indice_id);
                 })
                ->when(
                        $request->has('filter'),
                        function ($query) use ($request) {
                            return $query->where('device_serial_id',$request->filter)
                                        ->orWhere('indice_id',$request->filter);
                        }
                    )*/
                ->orderBy(
                    $sortBy,
                    $orderBy
                )->paginate(
                    $request->input('perPage') ?? config('constants.pagination'),
                );

            return $index;
        } catch (\Exception $exception) {
            return $exception->getMessage();
        }
    }

    /**
     * @param Request
     * @return DeviceSerialHasIndexResource
     * @OA\Get(
     *     path="/api/DeviceSerialHasIndex/all",
     *     summary="Get list of all cutomers",
     *     tags={"DeviceSerialHasIndex"},
     *     description="Returns list of all DeviceSerialHasIndex with pagination",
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
        $index = $this->index($request);
        return $index;
    }


    public function getBySerialId($id)
    {
        $serialIndices = DeviceSerialHasIndex::where('device_serial_id', $id)->with('indice')->get();

        return $serialIndices;
    }

    public function getBySerialIds(Request $request)
    {
        // Validate that listIds is an array
        $request->validate([
            'listIds' => 'required|array',
        ]);

        // Fetch all device serial indices for the list of ids and ensure unique results
        $serialIndices = DeviceSerialHasIndex::whereIn('device_serial_id', $request->listIds)
            ->with('indice')
            ->get()
            ->unique('indice.designation'); // Assuming 'indice.designation' is the attribute you want to filter by

        return $serialIndices->values(); // Resetting the keys for a clean array
    }



    public function getBySerialIdAndToken($id, $token)
    {
        try {
            $device = Device::withoutGlobalScope(DeviceScope::class)->findOrFail($id);

            if ($device->token === $token) {
                $serialIndices = DeviceSerialHasIndex::where('device_serial_id', $device->device_serial_id)
                    ->with('indice')
                    ->get();
                return response()->json($serialIndices, 200);
            }
            return response()->json(['error' => 'Unauthorized'], 401);
        } catch (Exception $e) {
            return response()->json(['error' => 'An error occurred'], 500);
        }
    }



    /**
     * store DeviceSerialHasIndex
     * @param DeviceSerialHasIndexRequest
     * @return object
     * @OA\Post(
     *    path="/api/DeviceSerialHasIndex",
     *    summary="Store new DeviceSerialHasIndex",
     *    tags={"DeviceSerialHasIndex"},
     *    description="create DeviceSerialHasIndex",
     *    @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *            required={"device_serial_id","indice_id"},
     *            @OA\Property(property="device_serial_id", type="integer", format="integer", example=""),
     *              @OA\Property(property="indice_id", type="integer", format="integer", example=""),
     *         ),
     *    ),
     *    @OA\Response(response=200, description="Successful operation",@OA\JsonContent()),
     * ),
     */
    public function store(DeviceSerialHasIndexRequest $request)
    {
        $input = $request->validated();
        try {

            //authentification not used yet


            $input['created_by'] = auth()->id();

            $DeviceSerialHasIndex = $this->repo->create($input);
            return $this->repo->passViewAfterCreated($DeviceSerialHasIndex, 'DeviceSerialHasIndex');
        } catch (\Exception $exception) {
            return $exception->getMessage();
        }
    }

    /**
     * Show the specified resource.
     * @param int $id
     * @return Renderable
     * @OA\Get(
     *     path="/api/DeviceSerialHasIndex/{id}",
     *     summary="Show DeviceSerialHasIndex",
     *     tags={"DeviceSerialHasIndex"},
     *     description="show DeviceSerialHasIndex",
     *     @OA\Response(response=200, description="show DeviceSerialHasIndex details"),
     *     @OA\Parameter(
     *          description="id of DeviceSerialHasIndex to show",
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
        return new DeviceSerialHasIndexResource(
            $this->repo->find(
                $id
            )
        );
    }

    /**
     * @param DeviceSerialHasIndexRequest
     * @OA\Put(
     *    path="/api/DeviceSerialHasIndex/{id}",
     *    summary="Update DeviceSerialHasIndex",
     *    tags={"DeviceSerialHasIndex"},
     *    description="update DeviceSerialHasIndex",
     *    @OA\Response(response=201, description="created with sucess",@OA\JsonContent()),
     *    @OA\Parameter(
     *          description="id of DeviceSerialHasIndex to show",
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
     *            required={"device_serial_id","indice_id"},
     *            @OA\Property(property="device_serial_id", type="integer", format="integer", example=""),
     *              @OA\Property(property="indice_id", type="integer", format="integer", example="")
     *         ),
     *    ),
     *
     * ),
     */
    public function update(DeviceSerialHasIndexRequest $request)
    {
        try {
            $input = $request->validated();

            //authentification not used yet

            // $input['created_by'] = auth()->id();
            $input['updated_by'] = auth()->id();

            //test postman


            $DeviceSerialHasIndex = $this->repo->update($input, $request['id']);
            return $this->repo->passViewAfterUpdated($DeviceSerialHasIndex, 'DeviceSerialHasIndex');
        } catch (\Exception $exception) {
            return $exception->getMessage();
        }
    }



    /**
     * @param  int  $id
     * @return JsonResponse
     * @throws Exception
     * @OA\Delete(
     *     path="/api/DeviceSerialHasIndex/{id}",
     *     summary="Delete DeviceSerialHasIndex",
     *     tags={"DeviceSerialHasIndex"},
     *     description="delete DeviceSerialHasIndex",
     *     @OA\Response(response=202, description="Successful operation"),
     *     @OA\Parameter(
     *          description="id of DeviceSerialHasIndex to delete",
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
        return $this->repo->passViewAfterDeleted($this->repo->delete($id), 'DeviceSerialHasIndex');
    }
}
