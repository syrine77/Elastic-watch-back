<?php

namespace Modules\DeviceSerial\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Modules\Device\Entities\Device;
use Modules\DeviceSerial\Entities\Scopes\DeviceSerialScope;
use OwenIt\Auditing\Contracts\Auditable;

class DeviceSerial extends Model implements Auditable
{
    use HasFactory;
    use \OwenIt\Auditing\Auditable;

    protected $fillable = ['designation', 'created_by', 'updated_by'];
    protected $table = 'device_serial';

    protected static function booted()
    {
        static::addGlobalScope(new DeviceSerialScope());
    }

    protected static function newFactory()
    {
        return \Modules\DeviceSerial\Database\factories\DeviceSerial::new();
    }

    public function devices()
    {
        return $this->hasMany(Device::class);
    }
}
