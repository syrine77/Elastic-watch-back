<?php

namespace Modules\Pointage\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use OwenIt\Auditing\Contracts\Auditable;

class BadgePort extends Model implements Auditable
{
    use SoftDeletes;
    use \OwenIt\Auditing\Auditable;


    protected $fillable = [
        'id',
        'code',
        'label',
        'assigned'
    ];
    protected $casts = [
        'assigned' => 'array',
    ];
    protected $table = 'badge_ports';

    public function badges()
    {
        return $this->belongsToMany(Badge::class);
    }
}
