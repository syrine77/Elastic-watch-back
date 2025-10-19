<?php

namespace Modules\Device\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;

class KeepInLive extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = ['status', 'device_id'];
    protected $table = 'keep_in_live';

    protected static function newFactory()
    {
        return \Modules\Device\Database\factories\KeepInLiveFactory::new();
    }
    public function device()
    {
        return $this->belongsTo(Device::class, 'device_id');
    }


}
