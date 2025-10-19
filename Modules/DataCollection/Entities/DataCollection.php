<?php

namespace Modules\DataCollection\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\Device\Entities\Device;
use Modules\Indice\Entities\Indice;
use Modules\Notification\Entities\Notification;
use Modules\Position\Entities\Position;
use Modules\SubDevice\Entities\SubDevice;
use Modules\Zones\Entities\Zone;

class DataCollection extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $fillable = ['device_id', 'sub_devices_id', 'device_serial_number', 'ip', 'date_event', 'indice_id', 'capteur_id', 'position_id', 'valeur', 'image', 'video', 'level', 'created_by', 'updated_by', 'zone_id', 'info', 'falsePositive', 'confirmedValue', 'created_at', 'updated_at'];
    protected $table = 'data_collection';

    protected static function newFactory()
    {
        return \Modules\DataCollection\Database\factories\DataCollectionFactory::new();
    }

    public function indice()
    {
        return $this->belongsTo(Indice::class, 'indice_id');
    }

    public function position()
    {
        return $this->belongsTo(Position::class, 'position_id');
    }
    public function zone()
    {
        return $this->belongsTo(Zone::class, 'zone_id');
    }

    // added after new migration : fk device id
    public function device()
    {
        return $this->belongsTo(Device::class, 'device_id');
    }
    public function sub_device()
    {
        return $this->belongsTo(SubDevice::class, 'sub_devices_id');
    }
    public function notifications()
    {
        return $this->hasMany(Notification::class, 'data_collection_id');
    }
}
