<?php

namespace Modules\Position\Http\Controllers;

use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Log;
use Modules\DataCollection\Entities\DataCollection;
use Modules\DeviceSerialHasIndex\Entities\DeviceSerialHasIndex;
use Modules\Indice\Entities\Indice;
use Modules\Position\API\PositionIndiceResource;
use Modules\Position\Entities\PositionDevice;
use Modules\Position\Entities\PositionIndice;
use Modules\Position\Http\Requests\PositionIndiceRequest;
use Modules\Position\Repositories\PositionIndiceRepository;
use Symfony\Component\HttpKernel\DataCollector\DataCollector;

class PositionHasIndiceController extends Controller
{
    /**
     * @var PositionIndiceRepository
     */
    private $repo;

    public function __construct()
    {
        $this->repo = resolve(PositionIndiceRepository::class);
    }

    /**
     * get all positionsHasIndices
     * @param Request
     * @return JsonResponse
     *   @OA\Get(
     *     path="/api/positionsHasIndices",
     *     summary="Get list of positionsHasIndices with pagination",
     *     tags={"positionsHasIndices"},
     *     description="Returns list of positionsHasIndices with pagination",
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
            $positionsHasIndices =  $this->repo->allQuery()
                ->with('position')
                ->with('indice')
                ->when(
                    $request->has('filter'),
                    function ($query) use ($request) {
                        return $query->where('min_val', 'like', '%' . $request->filter . '%');
                    }
                )
                ->orderBy(
                    $sortBy,
                    $orderBy
                )->paginate(
                    $request->input('perPage') ?? config('constants.pagination'),
                );

            return $positionsHasIndices;
        } catch (\Exception $exception) {
            return $exception->getMessage();
        }
    }

    /**
     * @param Request
     * @return PositionIndiceResource
     * @OA\Get(
     *     path="/api/positionsHasIndices/all",
     *     summary="Get list of all positionsHasIndices",
     *     tags={"positionsHasIndices"},
     *     description="Returns list of all positionsHasIndices with pagination",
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
        $positionsHasIndices = $this->index($request);

        return $positionsHasIndices;
    }



    /**
     * store positionHasIndices
     * @param PositionIndiceRequest
     * @return object
     *  * @OA\Post(
     *    path="/api/positionsHasIndices",
     *    summary="Store new positionHasIndices",
     *    tags={"positionsHasIndices"},
     *    description="create positionHasIndices",
     *    @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *              required={"position_id", "indice_id"},
     *              @OA\Property(property="position_id", type="integer"),
     *              @OA\Property(property="indice_id", type="integer" ),
     *              @OA\Property(property="min_val", type="string" ),
     *              @OA\Property(property="max_val", type="string" ),
     *         ),
     *    ),
     *    @OA\Response(response=200, description="Successful operation",@OA\JsonContent()),
     * )
     */
    public function store(PositionIndiceRequest $request)
    {
        // if indice is streaming or boolean , no need for max and min, valeur is 0..
        // else, max and min are needed

        $input = $request->validated();
        try {

            // if ($input['indice_id'] == 6 or $input['indice_id'] == 4) {     // boolean or streaming
            //     # code...
            //     $input['max_val'] = null;
            //     $input['min_val'] = null;
            // }

            $input['max_val'] = $request->max_val;
            $input['min_val'] = $request->min_val;
            $input['created_by'] = auth()->id();

            $positionHasIndices = $this->repo->create($input);
            return $this->repo->passViewAfterCreated($positionHasIndices, 'positionHasIndices');
        } catch (\Exception $exception) {
            return $exception->getMessage();
        }
    }

    /**
     * Show the specified resource.
     * @param int $id
     * @return Renderable
     *  * @OA\Get(
     *     path="/api/positionsHasIndices/{id}",
     *     summary="Show positionHasIndices",
     *     tags={"positionsHasIndices"},
     *     description="show positionHasIndices",
     *     @OA\Response(response=200, description="show positionHasIndices details"),
     *     @OA\Parameter(
     *          description="id of positionHasIndices to show",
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
        return new PositionIndiceResource(
            $this->repo->find(
                $id
            )
        );
    }

    /**
     * @param PositionIndiceRequest
     *  * @OA\Put(
     *    path="/api/positionsHasIndices/{id}",
     *    summary="Update positionHasIndices",
     *    tags={"positionsHasIndices"},
     *    description="update positionHasIndices",
     *    @OA\Response(response=201, description="created with sucess",@OA\JsonContent()),
     *    @OA\Parameter(
     *          description="id of positionHasIndices to show",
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
     *             required={"position_id", "indice_id"},
     *              @OA\Property(property="position_id", type="integer"),
     *              @OA\Property(property="indice_id", type="integer" ),
     *              @OA\Property(property="min_val", type="string" ),
     *              @OA\Property(property="max_val", type="string" ),
     *         ),
     *    ),
     *
     * )
     */
    public function update(PositionIndiceRequest $request, $id)
    {
        try {
            $input = $request->validated();
            $input['updated_by'] = auth()->id();
            $input['min_val'] = $request->min_val;
            $input['max_val'] = $request->max_val;
            Log::info($input);
            $positionHasIndices = $this->repo->update($input, $id);
            return $this->repo->passViewAfterUpdated($positionHasIndices, 'positionHasIndices');
        } catch (\Exception $exception) {
            return $exception->getMessage();
        }
    }

    // todo add validation / if else to avoid not found
    public function getOnePositionIndices(string $id)
    {
        try {
            $positionIndices = PositionIndice::where('position_id', $id)->with('indice')->get();
            $positionDevices = PositionDevice::where('position_id', $id)
                ->with('devices')
                ->get();

            $deviceSerialIds = $positionDevices->flatMap(function ($positionDevice) {
                return collect($positionDevice->devices)->pluck('device_serial_id');
            })
                ->unique()->values();

            $indicesFromDevices = DeviceSerialHasIndex::whereIn('device_serial_id', $deviceSerialIds)
                ->get() // Fetch data
                ->unique('some_unique_field') // Adjust 'some_unique_field' to the field you want uniqueness on
                ->values();

            $positionIndices = $positionIndices->map(function ($positionIndice) use ($indicesFromDevices) {
                $positionIndice->appartient = $indicesFromDevices->contains('indice_id', $positionIndice->indice_id);
                return $positionIndice;
            });

            return $positionIndices;
        } catch (Exception $e) {
            return $e->getMessage();
        }
    }




    /**
     * @param  int  $id
     * @return JsonResponse
     * @throws Exception
     *  * @OA\Delete(
     *     path="/api/positionsHasIndices/{id}",
     *     summary="Delete positionHasIndices",
     *     tags={"positionsHasIndices"},
     *     description="delete positionHasIndices",
     *     @OA\Response(response=202, description="Successful operation"),
     *     @OA\Parameter(
     *          description="id of positionHasIndices to delete",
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
        return $this->repo->passViewAfterDeleted($this->repo->delete($id), 'positionHasIndices');
    }


    /**
     * Return the collected data of a position over time
     *
     * @param int $id The id of the position
     * @param Request $request The request object
     * @return array The collected data of the position over time
     *
     *  * @OA\Get(
     *     path="/api/positionsHasIndices/{id}/collectedDataOverTime",
     *     summary="Get the collected data of a position over time",
     *     tags={"positions"},
     *     description="Get the collected data of a position over time",
     *     @OA\Parameter(
     *          description="id of the position",
     *          in="path",
     *          name="id",
     *          required=true,
     *          example="",
     *          @OA\Schema(
     *              type="integer",
     *              format="int64"
     *          )
     *      ),
     *     @OA\Response(response=200, description="Successful operation"),
     *  )
     */
    public function positionCollectedDataOverTime(Request $request)
    {
        $request->validate([
            "position_id" => "required|array",
            "dateDebut" => "required|date",
            "dateFin" => "required|date",
        ]);

        $positions = $request->position_id;
        $result = [];

        foreach ($positions as $position_id) {
            $position_has_devices_ids = PositionDevice::where('position_id', $position_id)
                ->whereNull('date_fin')
                ->pluck('device_id');

            $result[$position_id] = [];

            foreach ($position_has_devices_ids as $device_id) {
                $dataCollection = DataCollection::where('device_id', $device_id)
                    ->whereBetween('created_at', [$request->dateDebut, $request->dateFin])
                    ->with('zone')
                    ->with('device')
                    ->select('created_at', 'valeur', 'zone_id', 'id', 'device_id')
                    ->get();

                $countOccurrences = [];

                foreach ($dataCollection as $data) {
                    $valeurData = json_decode($data->valeur, true) ?? [];
                    $day = $data->created_at->format('Y-m-d');

                    // Cas avec zone_id non null
                    if ($data->zone_id !== null) {
                        $zoneLabel = $data->zone->label;
                        if (!isset($countOccurrences[$day][$zoneLabel])) {
                            $countOccurrences[$day][$zoneLabel] = [
                                'count' => 0,
                                'data' => null
                            ];
                        }

                        // Gestion de la valeur (donnée numérique ou non)
                        if (!is_numeric($valeurData)) {
                            $countOccurrences[$day][$zoneLabel]['count']++;
                            $countOccurrences[$day][$zoneLabel]['data'] = $valeurData;
                        } else {
                            $countOccurrences[$day][$zoneLabel] = [
                                'count' => $valeurData,
                                'data' => $valeurData
                            ];
                        }
                    }
                    // Cas avec IA sans zone_id
                    else if (!is_array($valeurData)) {
                        $labelIA = $data->device->designation . " *IA";
                        if (!isset($countOccurrences[$day][$labelIA])) {
                            $countOccurrences[$day][$labelIA] = [
                                'count' => 0,
                                'data' => null
                            ];
                        }
                        $countOccurrences[$day][$labelIA]['count']++;
                        $countOccurrences[$day][$labelIA]['data'] = $valeurData;
                    }
                    // Si c'est un tableau (valeurs multiples)
                    else {
                        $result[$position_id][] = array_merge(
                            ['day' => $data->created_at->format('Y-m-d')],
                            $valeurData
                        );
                    }
                }

                // Ajout des résultats dans le tableau final
                foreach ($countOccurrences as $day => $zones) {
                    foreach ($zones as $zoneLabel => $zoneData) {
                        $result[$position_id][] = [
                            'day' => $day,
                            $zoneLabel . " " . $zoneData['data'] => $zoneData['count'],
                        ];
                    }
                }
            }
        }

        return response()->json($result);
    }
}
