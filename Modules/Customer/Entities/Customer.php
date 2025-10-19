<?php

namespace Modules\Customer\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use OwenIt\Auditing\Contracts\Auditable;

class Customer extends Model implements Auditable
{
    use HasFactory;
    use \OwenIt\Auditing\Auditable;

    protected $fillable = ['designation'];
    protected $table = 'customers';


    protected static function newFactory()
    {
        return \Modules\Customer\Database\factories\CustomerFactory::new();
    }

}
