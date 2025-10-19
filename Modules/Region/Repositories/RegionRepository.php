<?php


namespace Modules\Region\Repositories;


use Modules\Core\Repositories\BaseRepository;
use Modules\Region\Entities\Region;

class RegionRepository extends BaseRepository
{

    /**
     * @var string
     */
    protected $cacheKey = '';

    public function model(): string
    {
        return Region::class;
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
