<?php

namespace Modules\Subscription\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Modules\Device\Entities\Device;
use OwenIt\Auditing\Contracts\Auditable;

class Bus extends Model implements Auditable
{
    use HasFactory;
    use \OwenIt\Auditing\Auditable;

    protected $fillable = ['label', 'plate_number', 'type', 'longitude', 'latitude', 'capacity'];
    protected $table = 'bus';

    protected static function newFactory()
    {
        return \Modules\Subscription\Database\factories\BusFactory::new();
    }

    public function devices(): BelongsToMany
    {
        return $this->belongsToMany(Device::class);
    }

}
