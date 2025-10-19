<?php

namespace Modules\Position\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\Device\Entities\Device;
use Modules\Espace\Entities\Espace;
use Modules\Indice\Entities\Indice;
use Modules\Position\Entities\Scopes\PositionScope;
use OwenIt\Auditing\Contracts\Auditable;

class Position extends Model implements Auditable
{
    use HasFactory;
    use SoftDeletes;
    use \OwenIt\Auditing\Auditable;

    protected $fillable = ['espace_id', 'pos_x', 'pos_y', 'designation', 'created_by', 'updated_by', 'camera', 'size', 'icon', 'rotation', 'color', 'ip', 'rtsp'];
    protected $table = 'position';

    protected $with = [
        'espace'
    ];

    protected static function booted()
    {
        static::addGlobalScope(new PositionScope());
    }

    protected static function newFactory()
    {
        return \Modules\Site\Database\factories\SiteFactory::new();
    }

    public function espace()
    {
        return $this->belongsTo(Espace::class, 'espace_id', 'id');
    }

    public function indices()
    {
        return $this->belongsToMany(Indice::class, 'position_has_indice', 'position_id', 'indice_id');
    }

    public function devices()
    {
        return $this->belongsToMany(Device::class, 'position_has_device', 'position_id', 'device_id');
    }

    public function attachedDevices()
    {
        return $this->belongsToMany(Device::class, 'position_has_device', 'position_id', 'device_id')->whereNull('date_fin');
    }
    public function systemInfos()
    {
        return $this->hasMany(Device::class, 'position_id');
    }

    // new .. TODO check  // Not needed , redundant. Fixed
    /*public function data_collection()
    {
        return $this->hasMany(DataCollection::class, 'position_id', 'id');
    }
    */
}
