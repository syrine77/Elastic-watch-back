<?php

namespace Modules\Pointage\Repositories;

use Modules\Core\Repositories\BaseRepository;
use Modules\Pointage\Entities\EtatBadge;

class EtatBadgeRepository extends BaseRepository
{
    /**
     * @var string
     */
    protected $cacheKey = '';

    public function model(): string
    {
        return EtatBadge::class;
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
        return [
            'id',
            'title',
            'color'
        ];
    }
}