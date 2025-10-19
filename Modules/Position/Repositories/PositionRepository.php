<?php


namespace Modules\Position\Repositories;

use Modules\Core\Repositories\BaseRepository;
use Modules\Position\Entities\Position;

class PositionRepository extends BaseRepository
{

    /**
     * @var string
     */
    protected $cacheKey = '';

    public function model(): string
    {
        return Position::class;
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