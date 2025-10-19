<?php

namespace Modules\Country\Http\Controllers;

use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Country\API\CountryResource;
use Modules\Country\Http\Requests\CountryRequest;
use Modules\Country\Repositories\CountryRepository;

class CountryController extends Controller
{
   /**
     * @var CountryRepository
     */
    private $repo;

    public function __construct()
    {
        $this->repo = resolve(CountryRepository::class);
    }

    /**
     * get all countries
     * @param Request
     * @return JsonResponse
     *   @OA\Get(
     *     path="/api/countries",
     *     summary="Get list of countries with pagination",
     *     tags={"countries"},
     *     description="Returns list of countries with pagination",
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
            $countries =  $this->repo->allQuery()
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

            return $countries;
        } catch (\Exception $exception) {
            return $exception->getMessage();
        }
    }

   /**
     * @param Request
     * @return CountryResource
     * @OA\Get(
     *     path="/api/countries/all",
     *     summary="Get list of all countries",
     *     tags={"countries"},
     *     description="Returns list of all countries with pagination",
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
    public function all()
    {
        $countries = $this->repo->allQuery()->get();

        return $countries;
    }



    /**
     * store country
     * @param CountryRequest
     * @return object
     *  * @OA\Post(
     *    path="/api/countries",
     *    summary="Store new country",
     *    tags={"countries"},
     *    description="create country",
     *    @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *              required={"designation"},
     *              @OA\Property(property="designation", type="string"),
     *         ),
     *    ),
     *    @OA\Response(response=200, description="Successful operation",@OA\JsonContent()),
     * )
     */
    public function store(CountryRequest $request)
    {
        $input = $request->validated();
        try {
            $input['created_by'] = auth()->id();
            $country = $this->repo->create($input);
            return $this->repo->passViewAfterCreated($country, 'country');
        } catch (\Exception $exception) {
            return $exception->getMessage();
        }
    }

    /**
     * Show the specified resource.
     * @param int $id
     * @return Renderable
     *  * @OA\Get(
     *     path="/api/countries/{id}",
     *     summary="Show country",
     *     tags={"countries"},
     *     description="show country",
     *     @OA\Response(response=200, description="show country details"),
     *     @OA\Parameter(
     *          description="id of country to show",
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
        return new CountryResource(
            $this->repo->find(
                $id
            )
        );
    }

    /**
     * @param CountryRequest
     *  * @OA\Put(
     *    path="/api/countries/{id}",
     *    summary="Update country",
     *    tags={"countries"},
     *    description="update country",
     *    @OA\Response(response=201, description="created with sucess",@OA\JsonContent()),
     *    @OA\Parameter(
     *          description="id of country to show",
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
     *              required={"designation"},
     *              @OA\Property(property="designation", type="string"),
     *         ),
     *    ),
     *
     * )
     */
    public function update(CountryRequest $request)
    {
        try {

            $input = $request->validated();
            $input['updated_by'] = auth()->id();
            $country = $this->repo->update($input, $request['id']);
           
            return $this->repo->passViewAfterUpdated($country, 'country');
        } catch (\Exception $exception) {
            return $exception->getMessage();
        }
    }



    /**
     * @param  int  $id
     * @return JsonResponse
     * @throws Exception
     *  * @OA\Delete(
     *     path="/api/countries/{id}",
     *     summary="Delete country",
     *     tags={"countries"},
     *     description="delete country",
     *     @OA\Response(response=202, description="Successful operation"),
     *     @OA\Parameter(
     *          description="id of country to delete",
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
        return $this->repo->passViewAfterDeleted($this->repo->delete($id), 'country');
    }
}
