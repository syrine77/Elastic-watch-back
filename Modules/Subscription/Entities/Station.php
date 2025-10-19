<?php

namespace Modules\Subscription\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use OwenIt\Auditing\Contracts\Auditable;

class Station extends Model implements Auditable
{
    use HasFactory;
    use \OwenIt\Auditing\Auditable;

    protected $fillable = ['label', 'number', 'type', 'longitude', 'latitude'];
    
    protected static function newFactory()
    {
        return \Modules\Subscription\Database\factories\StationFactory::new();
    }
}
