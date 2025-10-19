<?php

namespace Modules\Pointage\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

//  Fix by CH on 2024-03-06 , change structure of algorithm in arduino
//  (the log is created by server)

class PointageBadgeText extends Model
{
    use HasFactory;
    protected $fillable = [
        'text',
        'etat'
    ];
    protected $table = 'pointage_badge_texts';

  }
