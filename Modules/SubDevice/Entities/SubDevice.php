<?php

namespace Modules\SubDevice\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Modules\SubDevice\Entities\Scopes\SubDeviceScope;
use Modules\Zones\Entities\Zone;
use OwenIt\Auditing\Contracts\Auditable;

class SubDevice extends Model implements Auditable
{
    use HasFactory;
    use \OwenIt\Auditing\Auditable;

    protected $fillable = ['name', 'device_id', 'position_id', 'type', 'nature', 'source', 'alert_value'];
    protected $table = "sub_devices";

    protected static function booted()
    {
        static::addGlobalScope(new SubDeviceScope());
    }

    protected static function newFactory()
    {
        return \Modules\SubDevice\Database\factories\SubDeviceFactory::new();
    }
    public function zones()
    {
        return $this->hasMany(Zone::class, 'sub_device_id');
    }
}
