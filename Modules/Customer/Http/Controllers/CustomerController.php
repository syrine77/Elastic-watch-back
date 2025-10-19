<?php

namespace Modules\Customer\Http\Controllers;

use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Customer\API\CustomerResource;
use Modules\Customer\Http\Requests\CustomerRequest;
use Modules\Customer\Repositories\CustomerRepository;

class CustomerController extends Controller
{

    /**
     * @var CustomerRepository
     */
    private $repo;

    public function __construct()
    {
        $this->repo = resolve(CustomerRepository::class);
    }


    /**
     * @param Request
     * @return JsonResponse
     * @OA\Get(
     *     path="/api/customers",
     *     summary="Get list of cutomers with pagination",
     *     tags={"customers"},
     *     description="Returns list of customers with pagination",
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
            $customers =  $this->repo->allQuery()
                // ->when(
                //     $request->has('filter') && $request->filter == 'is_new',
                //     function ($query) use ($request) {
                //         return $query->where('is_new', 1);
                //     }
                // )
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

            return $customers;
        } catch (\Exception $exception) {
            return $exception->getMessage();
        }
    }

    /**
     * @param Request
     * @return CustomerResource
     * @OA\Get(
     *     path="/api/customers/all",
     *     summary="Get list of all cutomers",
     *     tags={"customers"},
     *     description="Returns list of all customers with pagination",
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
        $customers = $this->index($request);

        return $customers;
    }



    /**
     * @param CustomerRequest
     * @return object
     * @OA\Post(
     *    path="/api/customers",
     *    summary="Store new customer",
     *    tags={"customers"},
     *    description="create customer",
     *    @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *            required={"designation"},
     *            @OA\Property(property="designation", type="string", format="string", example=""),
     *         ),
     *    ),
     *    @OA\Response(response=200, description="Successful operation",@OA\JsonContent()),
     * ),
     */
    public function store(CustomerRequest $request)
    {
        $input = $request->validated();
        try {
            $input['created_by'] = auth()->id();
            $customer = $this->repo->create($input);
            return $this->repo->passViewAfterCreated($customer, 'customer');
        } catch (\Exception $exception) {
            return $exception->getMessage();
        }
    }

    /**
     * @param int $id
     * @return Renderable
     * @OA\Get(
     *     path="/api/customers/{id}",
     *     summary="Show customer",
     *     tags={"customers"},
     *     description="show customer",
     *     @OA\Response(response=200, description="show customer details"),
     *     @OA\Parameter(
     *          description="id of customer to show",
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
        return new CustomerResource(
            $this->repo->find(
                $id
            )
        );
    }

    /**
     * @param CustomerRequest
     * @OA\Put(
     *    path="/api/customers/{id}",
     *    summary="Update customer",
     *    tags={"customers"},
     *    description="update customer",
     *    @OA\Response(response=201, description="created with sucess",@OA\JsonContent()),
     *    @OA\Parameter(
     *          description="id of customer to show",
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
     *            @OA\Property(property="designation", type="string", format="string", example=""),
     *         ),
     *    ),
     *
     * ),
     */
    public function update(CustomerRequest $request)
    {
        try {
            $input = $request->validated();
            $input['updated_by'] = auth()->id();

            $customer = $this->repo->update($input, $request['id']);

            return $this->repo->passViewAfterUpdated($customer, 'customer');
        } catch (\Exception $exception) {
            return $exception->getMessage();
        }
    }



    /**
     * @param  int  $id
     * @return JsonResponse
     * @throws Exception
     * @OA\Delete(
     *     path="/api/customers/{id}",
     *     summary="Delete customer",
     *     tags={"customers"},
     *     description="delete customer",
     *     @OA\Response(response=202, description="Successful operation"),
     *     @OA\Parameter(
     *          description="id of customer to delete",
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
        return $this->repo->passViewAfterDeleted($this->repo->delete($id), 'customers');
    }
}
