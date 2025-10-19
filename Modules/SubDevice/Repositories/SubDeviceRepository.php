<?php


namespace Modules\SubDevice\Repositories;

use Modules\Core\Repositories\BaseRepository;
use Modules\SubDevice\Entities\SubDevice;


class SubDeviceRepository extends BaseRepository
{

    /**
     * @var string
     */
    protected $cacheKey = '';

    public function model(): string
    {
        return SubDevice::class;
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
