<?php


namespace Modules\DataCollection\Repositories;


use Modules\Core\Repositories\BaseRepository;
use Modules\DataCollection\Entities\DataCollection;

class DataCollectionRepository extends BaseRepository
{

    /**
     * @var string
     */
    protected $cacheKey = '';

    public function model(): string
    {
        return DataCollection::class;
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
