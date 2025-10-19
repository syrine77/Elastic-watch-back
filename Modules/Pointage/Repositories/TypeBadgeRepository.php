<?php


namespace Modules\Pointage\Repositories;


use Modules\Core\Repositories\BaseRepository;
use Modules\Pointage\Entities\TypeBadge;

class TypeBadgeRepository extends BaseRepository
{

    /**
     * @var string
     */
    protected $cacheKey = '';

    public function model(): string
    {
        return TypeBadge::class;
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
        return [
        'id',
        'title'
        ];
    }

}
