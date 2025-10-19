<?php

namespace Modules\Pointage\Entities;

use Illuminate\Database\Eloquent\Model;

class Task extends Model
{   
    
    protected $fillable = [
        'title',
        'description',
        'priority'
    ];
    // Define the table name
    protected $table = 'tasks';
}