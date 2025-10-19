<?php

namespace Modules\Indice\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Log;
use Modules\DataCollection\Entities\DataCollection;
use Modules\Zones\Entities\Zone;
use OwenIt\Auditing\Contracts\Auditable;

class Indice extends Model implements Auditable
{
    use HasFactory;
    use SoftDeletes;
    use \OwenIt\Auditing\Auditable;

    protected $fillable = ['designation', 'code', 'component','symbole', 'valeur', 'created_by', 'updated_by', 'isAi'];
    protected $table = 'indice';


    protected static function newFactory()
    {
        return \Modules\Indice\Database\factories\Indice::new();
    }

    public function datacollection()
    {
        return $this->hasMany(DataCollection::class, 'indice_id');
    }
    public function zones()
    {
        return $this->hasMany(Zone::class, 'indice_id');
    }

    public static function generateIndiceCode($indice)
    {
        $code = strtolower($indice['designation']);
        Log::info('Generating code for indice: ' . $code);

        if (str_contains($code, ' ')) {
            $code = str_replace(' ', '_', trim($code));
        }

        if ($indice['isAi']) {
            $code = 'ai_' . $code;
        }

        return $code;
    }

}
