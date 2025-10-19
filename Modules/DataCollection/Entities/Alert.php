<?php

namespace Modules\DataCollection\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Alert extends Model
{
    use HasFactory;

    protected $fillable = ['device_id','device_serial_number', 'ip', 'date_event', 'indice_id', 'capteur_id', 'position_id', 'valeur', 'image','video', 'level', 'created_by', 'updated_by'];
    
    protected static function newFactory()
    {
        return \Modules\DataCollection\Database\factories\AlertFactory::new();
    }
}
