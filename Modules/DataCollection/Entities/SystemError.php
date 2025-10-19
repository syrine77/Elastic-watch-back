<?php

namespace Modules\DataCollection\Entities;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Modules\Device\Entities\Device;
use Modules\Device\Entities\Scopes\DeviceScope;
use Modules\Position\Entities\Position;
use Modules\Position\Entities\Scopes\PositionScope;
use Modules\Zones\Entities\Zone;

class SystemError extends Model
{
    use HasFactory;

    protected $table = 'system_errors';
    protected $fillable = [
        'device_id',
        'position_id',
        'valeur',
        'type',
        'message',
        'type_error',
        'created_at',
        'updated_at',
    ];

    public function device()
    {
        return $this->belongsTo(Device::class)->withoutGlobalScope(DeviceScope::class);
    }
    public function position()
    {
        return $this->belongsTo(Position::class)->withoutGlobalScope(PositionScope::class);
    }
}
