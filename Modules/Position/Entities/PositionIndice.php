<?php

namespace Modules\Position\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\Indice\Entities\Indice;
use OwenIt\Auditing\Contracts\Auditable;

class PositionIndice extends Model implements Auditable
{
    use HasFactory;
    use SoftDeletes;
    use \OwenIt\Auditing\Auditable;

    protected $fillable = ['position_id', 'indice_id', 'min_val', 'max_val'];
    protected $table = 'position_has_indice';
    
    protected static function newFactory()
    {
        return \Modules\Position\Database\factories\PositionIndiceFactory::new();
    }

    public function position()
    {
        return $this->belongsTo(Position::class,'position_id','id');
    }

    public function indice()
    {
        return $this->belongsTo(Indice::class,'indice_id','id');
    }
}
