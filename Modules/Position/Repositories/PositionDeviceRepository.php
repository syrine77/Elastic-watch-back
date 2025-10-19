<?php


namespace Modules\Position\Repositories;

use Modules\Core\Repositories\BaseRepository;
use Modules\Position\Entities\PositionDevice;

class PositionDeviceRepository extends BaseRepository
{

    /**
     * @var string
     */
    protected $cacheKey = '';

    public function model(): string
    {
        return PositionDevice::class;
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