<?php


namespace Modules\Espace\Repositories;

use Modules\Core\Repositories\BaseRepository;
use Modules\Espace\Entities\Nature;


class NatureRepository extends BaseRepository
{

    /**
     * @var string
     */
    protected $cacheKey = '';

    public function model(): string
    {
        return Nature::class;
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
