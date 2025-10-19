<?php

namespace Modules\Zones\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Modules\DataCollection\Entities\DataCollection;
use Modules\SubDevice\Entities\SubDevice;
use Modules\Indice\Entities\Indice;
use OwenIt\Auditing\Contracts\Auditable;

class Zone extends Model implements Auditable
{
    use HasFactory;
    use \OwenIt\Auditing\Auditable;

    protected $fillable = ['id', 'label', 'category', 'interval', 'sub_device_id', 'indice_id', 'success', 'failure'];
    protected $table = 'zones';

    protected static function booted()
    {
        //static::addGlobalScope(new DeviceScope());
    }


    protected static function newFactory()
    {
        //return \Modules\Device\Database\factories\Zone::new();
    }

    public function sub_device()
    {
        return $this->belongsTo(SubDevice::class);
    }
    public function indice()
    {
        return $this->belongsTo(Indice::class);
    }
    public function datacollections()
    {
        return $this->hasMany(DataCollection::class, 'zone_id');
    }
}
