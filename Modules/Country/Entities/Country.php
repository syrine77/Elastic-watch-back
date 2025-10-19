<?php

namespace Modules\Country\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\Site\Entities\Site;
use Modules\User\Entities\User;
use OwenIt\Auditing\Contracts\Auditable;

class Country extends Model implements Auditable
{
    use HasFactory;
    use SoftDeletes;
    use \OwenIt\Auditing\Auditable;

    protected $fillable = ['designation','created_by', 'updated_by'];
    protected $table = 'country';

    protected static function newFactory()
    {
        return \Modules\Country\Database\factories\CountryFactory::new();
    }

    public function user_creator()
    {
        return $this->belongsTo(User::class,'created_by','id');
    }

    public function user_updater()
    {
        return $this->belongsTo(User::class,'updated_by','id');
    }
    public function site()
    {
        return $this->hasOne(Site::class,'country_id','id');
    }

}
