<?php

namespace Modules\Pointage\Entities;

use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;

class EtatBadge extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable;


    protected $fillable = [
        'id',
        'title',
        'color'
    ];
    protected $table = 'etat_badges';


}
