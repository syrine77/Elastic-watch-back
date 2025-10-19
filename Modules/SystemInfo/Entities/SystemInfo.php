<?php

namespace Modules\SystemInfo\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\Device\Entities\Device;
use Modules\Device\Entities\Scopes\DeviceScope;
use Modules\Position\Entities\Position;
use OwenIt\Auditing\Contracts\Auditable;

class SystemInfo extends Model implements Auditable
{
    use HasFactory;
    use SoftDeletes;
    use \OwenIt\Auditing\Auditable;

    protected $fillable = ['device_id', 'message', 'data_created_at', 'type', 'position_id', 'message', 'level'];
    protected $table = 'system_info';

    protected static function booted() {}
    protected static function newFactory() {}
    public function device()
    {
        return $this->belongsTo(Device::class, 'device_id');
    }
    public function position()
    {
        return $this->belongsTo(Position::class, 'position_id');
    }
}
