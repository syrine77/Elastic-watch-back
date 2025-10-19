<?php


namespace Modules\Device\Repositories;

use Modules\Core\Repositories\BaseRepository;
use Modules\Device\Entities\DeviceEtat;


class DeviceEtatRepository extends BaseRepository
{

    /**
     * @var string
     */
    protected $cacheKey = '';

    public function model(): string
    {
        return DeviceEtat::class;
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

}
