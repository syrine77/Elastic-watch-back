<?php

namespace Modules\Subscription\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use OwenIt\Auditing\Contracts\Auditable;

class TravelSchedule extends Model implements Auditable
{
    use HasFactory;
    use \OwenIt\Auditing\Auditable;

    protected $fillable = ['source', 'destination', 'departure_date', 'estimated_arrival_date', 'actual_arrival_date', 'driver_id', 'bus_id'];
    
    protected static function newFactory()
    {
        return \Modules\Subscription\Database\factories\TravelScheduleFactory::new();
    }
}
