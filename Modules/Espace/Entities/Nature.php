<?php

namespace Modules\Espace\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use OwenIt\Auditing\Contracts\Auditable;

class Nature extends Model implements Auditable
{
    use HasFactory, SoftDeletes;
    use \OwenIt\Auditing\Auditable;

    protected $fillable = ['type', 'created_by', 'updated_by'];
    protected $table = 'natures';

    public function espaces()
    {
        return $this->hasMany('Modules\Espace\Entities\Espace')->withoutGlobalScopes();
    }

    protected static function newFactory()
    {
        return \Modules\Espace\Database\factories\NatureFactory::new();
    }
}
