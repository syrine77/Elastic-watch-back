<?php

namespace Modules\Indice\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Illuminate\Contracts\Support\Renderable;
use Illuminate\Support\Facades\Log;
use Modules\Indice\Repositories\IndiceRepository;
use Modules\Indice\API\IndiceResource;
use Modules\Indice\Entities\Indice;
use Modules\Indice\Http\Requests\IndiceRequest;
use Modules\User\Entities\UserHasAccessToModel;

class IndiceController extends Controller
{

    /**
     * @var IndiceRepository
     */
    private $repo;

    public function __construct()
    {
        $this->repo = resolve(IndiceRepository::class);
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
            $index =  $this->repo->allQuery()
                ->when(
                    $request->has('filter'),
                    function ($query) use ($request) {
                        return $query->where('designation', 'like', '%' . $request->filter . '%')
                            ->orWhere('symbole', 'like', '%' . $request->filter . '%');
                    }
                )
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
    public function store(IndiceRequest $request)
    {
        $input = $request->validated();

        try {
            $input['code'] = Indice::generateIndiceCode($input);

            $userId = auth()->id();

            // Include trashed records in the search
            $exist = Indice::query()
                ->withTrashed()
                ->where(function ($query) use ($input) {
                    $query->where('designation', $input['designation'])
                        ->orWhere('code', $input['code']);
                })
                ->first();

            if ($exist && $exist->trashed()) {
                // Restore and update the soft-deleted record
                $exist->restore();
                $exist->update([
                    'designation' => $input['designation'],
                    'valeur' => $input['valeur'],
                    'component' => $input['component'],
                    'code'=> Indice::generateIndiceCode($input),
                    'isAi' => $input['isAi'],
                    'updated_by' => auth()->id(),
                ]);

                if ($userId != null) {
                    UserHasAccessToModel::create([
                        'user_id' => $userId,
                        'accessible_id' => $exist->id,
                        'accessible_type' => 'Modules\Indice\Entities\Indice',
                    ]);
                }

                Log::info('Indice already existed (soft deleted), restored and updated with input: ', $input);
                return $this->repo->passViewAfterCreated($exist, 'indice');
            }

            if ($exist) {
                return response()->json([
                    'success' => false,
                    'message' => 'An indice with this designation or code already exists.',
                ], 422);
            }

            // Create new Indice
            $input['created_by'] = auth()->id();
            $indice = $this->repo->create($input);

            if ($userId != null) {
                UserHasAccessToModel::create([
                    'user_id' => $userId,
                    'accessible_id' => $indice->id,
                    'accessible_type' => 'Modules\Indice\Entities\Indice',
                ]);
            }

            Log::info('Creating new Indice with input: ', $input);
            return $this->repo->passViewAfterCreated($indice, 'indice');
        } catch (\Exception $exception) {
            Log::error('Error creating Indice: ' . $exception->getMessage(), [
                'input' => $input,
                'user_id' => auth()->id(),
            ]);
            return response()->json([
                'success' => false,
                'message' => 'An error occurred while creating the Indice.',
                'error' => $exception->getMessage(),
            ], 500);
        }
    }

    public function show($id)
    {
        return new IndiceResource(
            $this->repo->find(
                $id
            )
        );
    }
    public function update(IndiceRequest $request)
    {
        try {
            $input = $request->only(['designation', 'valeur', 'isAi', 'component']); // Allow only these fields
            $input['updated_by'] = auth()->id();
            $indice = $this->repo->update($input, $request->id); // Use $request->id to fetch the resource
            return $this->repo->passViewAfterUpdated($indice, 'indice');
        } catch (\Exception $exception) {
            return response()->json(['message' => $exception->getMessage()], 500);
        }
    }

    public function destroy(int $id): JsonResponse
    {
        return $this->repo->passViewAfterDeleted($this->repo->delete($id), 'indice');
    }
}
