<?php

namespace Modules\Device\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;

class DeviceEtat extends Model
{
    use HasFactory , SoftDeletes;

    protected $fillable = ['designation','created_by', 'updated_by'];
    protected $table = 'device_etats';  
    
    public function devices()
    {
        return $this->hasMany('Modules\Device\Entities\Device') ;
    }
    
    protected static function newFactory()
    {
        return \Modules\Device\Database\factories\DeviceEtatFactory::new();
    }
}
