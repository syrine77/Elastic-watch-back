<?php


namespace Modules\Pointage\Repositories;


use Modules\Core\Repositories\BaseRepository;
use Modules\Pointage\Entities\AffectationBadge;

class AffectationBadgeRepository extends BaseRepository
{

    /**
     * @var string
     */
    protected $cacheKey = '';

    public function model(): string
    {
        return AffectationBadge::class;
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
            'badge_id',
            'user_id',
            'date_affectation',
            'statut',
            'created_at',
            'updated_at'
        ];
    }

}
