<?php

namespace Modules\Device\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class DeviceAccess extends Model
{
    use HasFactory;

    protected $fillable = [
        "device_id", "user_id", "subdevice_id", "action"
    ];
    protected $table = "device_accesses";
    
    protected static function newFactory()
    {
        return \Modules\Device\Database\factories\DeviceAccessFactory::new();
    }
}
