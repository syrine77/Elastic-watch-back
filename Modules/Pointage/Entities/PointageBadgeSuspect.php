<?php

namespace Modules\Pointage\Entities;

use App\Models\Employe;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class PointageBadgeSuspect extends Model
{
    use HasFactory;

    protected $fillable = [];
    protected $table = 'pointage_badge_suspects';

    public function employee()
    {
        return $this->belongsTo(Employe::class , 'user_id')->with('user');
    }
    
    protected static function newFactory()
    {
        return \Modules\GRH\Database\factories\PointageBadgeSuspectFactory::new();
    }
}
