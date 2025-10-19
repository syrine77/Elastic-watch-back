<?php


namespace Modules\Device\Repositories;


use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Modules\Core\Repositories\BaseRepository;
use Modules\Device\Entities\Device;


class DeviceRepository extends BaseRepository
{

    /**
     * @var string
     */
    protected $cacheKey = '';

    public function model(): string
    {
        return Device::class;
    }

    /**
     * @return string
     */
    public function cacheKey(): string
    {
        return $this->cacheKey;
    }

    public function getFieldsSearchable(): array
    {
        // TODO: Implement getFieldsSearchable() method.
    }

    public function delete($id): ?bool
    {
        $this->clearCache(); 
        $this->checkId($id);

        $model = $this->model->findOrFail($id);

        DB::beginTransaction();

        try {
            $relatedTables = [
                'bus_device',
                'data_collection',
                'device_accesses',
                'keep_in_live',
                'notifications',
                'position_has_device',
                'sub_devices',
                'system_errors',
                'system_info',
            ];

            foreach ($relatedTables as $table) {
                DB::table($table)->where('device_id', $id)->delete();
            }

            $result = $model->delete();

            DB::commit();

            return $result;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }
}
