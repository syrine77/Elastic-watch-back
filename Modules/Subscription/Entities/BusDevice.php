<?php

namespace Modules\Subscription\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use OwenIt\Auditing\Contracts\Auditable;

class BusDevice extends Model implements Auditable
{
    use HasFactory;
    use \OwenIt\Auditing\Auditable;

    protected $fillable = ['device_id', 'bus_id'];
    protected $table = 'bus_device';

    protected static function newFactory()
    {
        return \Modules\Subscription\Database\factories\BusDeviceFactory::new();
    }

    public function bus() {
        return $this->belongsTo(Bus::class);
    }
}
