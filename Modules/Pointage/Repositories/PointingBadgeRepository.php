<?php


namespace Modules\Pointage\Repositories;


use Modules\Core\Repositories\BaseRepository;
use Modules\Pointage\Entities\PointageBadge as EntitiesPointageBadge;

class PointingBadgeRepository extends BaseRepository
{

    /**
     * @var string
     */
    protected $cacheKey = '';

    public function model(): string
    {
        return EntitiesPointageBadge::class;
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
        'user_id',
        'badge_id',
        'date',
        'sens',
        'port',
        'nbr_update',
        'description',
        'edited'
        ];
    }

}
