<?php


namespace Modules\Position\Repositories;

use Modules\Core\Repositories\BaseRepository;
use Modules\Position\Entities\PositionIndice;

class PositionIndiceRepository extends BaseRepository
{

    /**
     * @var string
     */
    protected $cacheKey = '';

    public function model(): string
    {
        return PositionIndice::class;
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