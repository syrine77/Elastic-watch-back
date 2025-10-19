<?php

namespace Modules\Site\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\Country\Entities\Country;
use Modules\Customer\Entities\Customer;
use Modules\Espace\Entities\Espace;
use Modules\Site\Entities\Scopes\SiteScope;
use Modules\User\Entities\User;
use OwenIt\Auditing\Contracts\Auditable;

class Site extends Model implements Auditable
{
    use HasFactory;
    use SoftDeletes;
    use \OwenIt\Auditing\Auditable;

    protected $fillable = ['designation', 'customer_id', 'region', 'created_by', 'updated_by', 'country_id'];
    protected $table = 'site';

    protected static function booted()
    {
        static::addGlobalScope(new SiteScope());
    }
    protected static function newFactory()
    {
        return \Modules\Site\Database\factories\SiteFactory::new();
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class, 'customer_id', 'id');
    }

    public function espaces()
    {
        return $this->hasMany(Espace::class, 'site_id', 'id');
    }

    public function user_creator()
    {
        return $this->belongsTo(User::class, 'created_by', 'id');
    }

    public function user_updater()
    {
        return $this->belongsTo(User::class, 'updated_by', 'id');
    }


    public function country()
    {
        return $this->belongsTo(Country::class, 'country_id', 'id');
    }


    // public function region()
    // {
    //     return $this->belongsTo(Region::class,'region_id','id')->with('country');
    // }
}
