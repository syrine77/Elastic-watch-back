<?php

namespace Modules\Position\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Modules\DataCollection\Entities\DataCollection;
use Modules\Device\Entities\Device;
use Modules\DeviceSerial\Entities\DeviceSerial;
use OwenIt\Auditing\Contracts\Auditable;

class PositionDevice extends Model implements Auditable
{
    use HasFactory;
    use \OwenIt\Auditing\Auditable;

    protected $fillable = ['position_id', 'device_id', 'date_affectation']; // todo added date_fin
    protected $table = 'position_has_device';
    
    protected static function newFactory()
    {
        return \Modules\Position\Database\factories\PositionIndiceFactory::new();
    }

    public function position()
    {
        return $this->belongsTo(Position::class,'position_id','id');
    }

    public function devices()
    {
        return $this->hasMany(Device::class,'id','device_id');
    }



}
