<?php

namespace Modules\Subscription\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Access extends Model
{
    use HasFactory;

    protected $fillable = ["subscription_id","bus_id","passenger_id","station_id","badge_id"];
    protected $table = "access";
    
    protected static function newFactory()
    {
        return \Modules\Subscription\Database\factories\AccessFactory::new();
    }
}
