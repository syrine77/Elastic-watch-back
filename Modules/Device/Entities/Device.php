<?php

namespace Modules\Device\Entities;

use Illuminate\Database\Eloquent\Model;
use Modules\DeviceSerial\Entities\DeviceSerial;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Modules\DataCollection\Entities\DataCollection;
use Modules\DataCollection\Entities\SystemError;
use Modules\Device\Entities\Scopes\DeviceScope;
use Modules\Position\Entities\Position;
use Modules\Position\Entities\PositionDevice;
use Modules\Subscription\Entities\Bus;
use Modules\Subscription\Entities\BusDevice;
use OwenIt\Auditing\Contracts\Auditable;
use Modules\SubDevice\Entities\SubDevice;
use Modules\SystemInfo\Entities\SystemInfo;

class Device extends Model implements Auditable
{
    use HasFactory;
    use \OwenIt\Auditing\Auditable;

    protected $fillable = ['id', 'token', 'key', 'device_serial_id', 'support_alive', 'etat_id', 'device_id', 'type', 'mise_en_prod', 'add_mac', 'designation', 'created_by', 'updated_by', 'timer', 'unite_timer', 'frequence', 'in_live', 'parent_id', 'video'];
    protected $table = 'device';

    protected static function booted()
    {
        static::addGlobalScope(new DeviceScope());
    }
    protected static function newFactory()
    {
        return \Modules\Device\Database\factories\Device::new();
    }
    public function isChildOf()
    {
        return $this->belongsTo(Device::class, 'parent_id');
    }
    public function isParentOf()
    {
        return $this->hasMany(Device::class, 'parent_id');
    }
    public function device_serial()
    {
        return $this->belongsTo(DeviceSerial::class);
    }
    public function device()
    {
        return $this->belongsTo(Device::class);
    }
    public function device_etat()
    {
        return $this->belongsTo(DeviceEtat::class, 'etat_id');
    }
    public function sub_devices()
    {
        return $this->hasMany(SubDevice::class);
    }
    public function keep_in_live()
    {
        return $this->hasMany(KeepInLive::class);
    }
    // new.. TODO check foreign key
    public function data_collection()
    {
        return $this->hasMany(DataCollection::class, 'device_id')->orderBy('updated_at', 'desc');
    }
    public function system_errors()
    {
        return $this->hasMany(SystemError::class, 'device_id')->orderBy('updated_at', 'desc');
    }
    public function system_infos()
    {
        return $this->hasMany(SystemInfo::class, 'device_id')->orderBy('updated_at', 'desc');
    }
    // will return all the positions where the device has been or is attached
    public function positions()
    {
        return $this->belongsToMany(Position::class, 'position_has_device', 'device_id', 'position_id');
    }
    public function attachedToPosition()
    {
        return $this->hasOne(PositionDevice::class, 'device_id', 'id')->whereNull('date_fin')->with('position');
    }
    public function latest_data_collection()
    {
        return $this->hasOne(DataCollection::class, 'device_id')->orderBy('updated_at', 'desc');
    }
    public function buses(): BelongsToMany
    {
        return $this->belongsToMany(Bus::class);
    }
    public function attachedToBus()
    {
        return $this->hasOne(BusDevice::class, 'device_id', 'id')->with('bus');
    }
}
