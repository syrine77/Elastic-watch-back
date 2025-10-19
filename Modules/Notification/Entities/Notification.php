<?php

namespace Modules\Notification\Entities;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Modules\DataCollection\Entities\DataCollection;
use Modules\DataCollection\Entities\SystemError;
use Modules\Device\Entities\Device;
use Modules\User\Entities\User;

class Notification extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'body',
        'user_id',
        'device_id',
        'data_collection_id',
        'system_error_id',
        'is_read',
        'created_at'
    ];

    protected $casts = [
        'id' => 'integer',
        'device_id' => 'integer',
        'user_id' => 'integer',
        'data_collection_id' => 'integer',
        'is_read' => 'boolean',
    ];

    public function user()
    {
        return $this->belongsTo(User::class)->withoutGlobalScopes();
    }

    public function device()
    {
        return $this->belongsTo(Device::class)->withoutGlobalScopes();
    }
    public function dataCollection()
    {
        return $this->belongsTo(DataCollection::class, 'data_collection_id')->withoutGlobalScopes();
    }

    public function systemError()
    {
        return $this->belongsTo(SystemError::class, 'system_error_id')->withoutGlobalScopes();
    }
}
