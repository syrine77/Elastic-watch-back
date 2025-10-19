<?php


namespace Modules\Customer\Repositories;


use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Modules\Core\Repositories\BaseRepository;
use Modules\Customer\Entities\Customer;


class CustomerRepository extends BaseRepository
{

    /**
     * @var string
     */
    protected $cacheKey = '';

    public function model(): string
    {
        return Customer::class;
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
