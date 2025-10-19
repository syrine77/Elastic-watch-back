<?php

namespace Modules\Region\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\Country\Entities\Country;
use OwenIt\Auditing\Contracts\Auditable;

class Region extends Model implements Auditable
{
    use HasFactory;
    use SoftDeletes;
    use \OwenIt\Auditing\Auditable;

    protected $fillable = ['designation', 'country_id', 'created_by', 'updated_by']; 
    protected $table = 'region';
    
    protected static function newFactory()
    {
        return \Modules\Region\Database\factories\RegionFactory::new();
    }

    public function country()
    {
        return $this->belongsTo(Country::class,'country_id','id');
    }
}
