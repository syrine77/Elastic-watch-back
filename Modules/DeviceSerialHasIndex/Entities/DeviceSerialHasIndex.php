<?php

namespace Modules\DeviceSerialHasIndex\Entities;

use Modules\Indice\Entities\Indice;
use Illuminate\Database\Eloquent\Model;
use Modules\DeviceSerial\Entities\DeviceSerial;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use OwenIt\Auditing\Contracts\Auditable;

class DeviceSerialHasIndex extends Model implements Auditable
{
    use HasFactory;
    use \OwenIt\Auditing\Auditable;

    protected $fillable = ['device_serial_id','indice_id','created_by','updated_by'];
    protected $table = 'device_serial_has_indice';


    protected static function newFactory()
    {
        return \Modules\DeviceSerialHasIndex\Database\factories\DeviceSerialHasIndex::new();
    }

    public function device_serial()
    {
        return $this->belongsTo(DeviceSerial::class);
    }
     public function indice()
    {
        return $this->belongsTo(Indice::class);
    }

}
