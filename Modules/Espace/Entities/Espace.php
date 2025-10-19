<?php

namespace Modules\Espace\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\Espace\Entities\Scopes\EspaceScope;
use Modules\Position\Entities\Position;
use Modules\Site\Entities\Site;
use OwenIt\Auditing\Contracts\Auditable;

class Espace extends Model implements Auditable
{
    use HasFactory , SoftDeletes;
    use \OwenIt\Auditing\Auditable;

    protected $fillable = ['designation','site_id','maps','plan', 'nature_id','created_by', 'updated_by'];
    protected $table = 'espace';

    protected static function booted()
    {
        static::addGlobalScope(new EspaceScope());
    }

    public function site()
    {
        return $this->belongsTo(Site::class) ;
    }
    public function nature()
    {
        return $this->belongsTo('Modules\Espace\Entities\Nature') ;
    }
    protected static function newFactory()
    {
        return \Modules\Espace\Database\factories\EspaceFactory::new();
    }

    public function positions()
    {
        return $this->hasMany(Position::class,'espace_id','id');
    }
}
