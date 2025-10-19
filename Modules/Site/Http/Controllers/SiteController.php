<?php

namespace Modules\Site\Http\Controllers;

use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Modules\Device\Entities\Device;
use Modules\Espace\Entities\Espace;
use Modules\Espace\Repositories\EspaceRepository;
use Modules\Position\Entities\Position;
use Modules\Position\Entities\PositionDevice;
use Modules\Site\API\SiteResource;
use Modules\Site\Http\Requests\SiteRequest;
use Modules\Site\Repositories\SiteRepository;
use Modules\User\Entities\UserHasAccessToModel;
use Spatie\Permission\Middleware\PermissionMiddleware;

class SiteController extends Controller
{

    /**
     * @var SiteRepository
     */
    private $repo;

    public function __construct()
    {
        $this->repo = resolve(SiteRepository::class);
        $this->middleware(PermissionMiddleware::class . ':view-site', ['only' => ['index', 'all', 'show']]);
        $this->middleware(PermissionMiddleware::class . ':create-site', ['only' => ['store']]);
        $this->middleware(PermissionMiddleware::class . ':update-site', ['only' => ['update']]);
        $this->middleware(PermissionMiddleware::class . ':delete-site', ['only' => ['destroy']]);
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
            $sites =  $this->repo->allQuery()
                ->with('customer')
                ->with('espaces')
                ->with('country')
                ->when(
                    $request->has('filter'),
                    function ($query) use ($request) {
                        return $query->where('designation', 'like', '%' . $request->filter . '%');
                    }
                )->orderBy(
                    $sortBy,
                    $orderBy
                )->paginate(10);
            return $sites;
        } catch (\Exception $exception) {
            return $exception->getMessage();
        }
    }

    public function all()
    {
        $sites = $this->repo->allQuery()->get();

        return $sites;
    }

    public function store(SiteRequest $request)
    {
        $input = $request->validated();
        try {
            $userId = auth()->id();

            $input['created_by'] = $userId;
            $site = $this->repo->create($input);
            if ($userId != null) {
                UserHasAccessToModel::create([
                    'user_id' => $userId,
                    'accessible_id' => $site->id,
                    'accessible_type' => 'Modules\Site\Entities\Site',
                ]);
            }
            return $this->repo->passViewAfterCreated($site, 'site');
        } catch (\Exception $exception) {
            return $exception->getMessage();
        }
    }

    public function show($id)
    {
        return new SiteResource(
            $this->repo->find(
                $id
            )
        );
    }

    public function update(SiteRequest $request)
    {
        try {

            $input = $request->validated();
            $input['updated_by'] = auth()->id();
            $site = $this->repo->update($input, $request['id']);

            return $this->repo->passViewAfterUpdated($site, 'site');
        } catch (\Exception $exception) {
            return $exception->getMessage();
        }
    }

    public function destroy(int $id)
    {
        try {
            Log::debug("Removing Site " . $id);
            $site_has_space_ids = Espace::where('site_id', $id)->get('id');
            $spaceIds = [];
            foreach ($site_has_space_ids as $key => $value) {
                array_push($spaceIds, $value['id']);
            }
            Log::debug("spaces ids : ");
            Log::debug($spaceIds);
            foreach ($spaceIds as $espace_id) {
                try {
                    $space_has_position_ids = Position::where('espace_id', $espace_id)->get('id');

                    $positionsIds = [];
                    foreach ($space_has_position_ids as $key => $value) {
                        array_push($positionsIds, $value['id']);
                    }
                    Log::debug("positions ids");
                    Log::debug($positionsIds);
                    foreach ($positionsIds as $position_id) {
                        $position_has_devices_ids = PositionDevice::where('position_id', $position_id)->whereNull('date_fin')->get('device_id');
                        $myArr = [];
                        foreach ($position_has_devices_ids as $key => $value) {
                            array_push($myArr, $value['device_id']);
                        }
                        Device::whereIn('id', $myArr)->update([
                            'etat_id' => 4
                        ]);
                        PositionDevice::where('position_id', $position_id)->whereNull('date_fin')->update([
                            'date_fin' => date('Y-m-d h:i:s')
                        ]);
                        Log::debug("Detached devices in position");
                        Position::find($position_id)->delete();
                        Log::debug("Deleted position " . $position_id);
                    }
                    Log::debug("Deleting space " . $espace_id);
                    $espaceRepo = app(EspaceRepository::class);
                    $espaceRepo->passViewAfterDeleted($espaceRepo->delete($espace_id), 'espace');
                } catch (\Throwable $th) {
                    return $th->getMessage();
                }
            }
            return $this->repo->passViewAfterDeleted($this->repo->delete($id), 'site');
        } catch (\Throwable $th) {
            return $th->getMessage();
        }
    }
}
