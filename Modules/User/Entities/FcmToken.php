<?php

namespace Modules\User\Entities;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Modules\User\Entities\User;

class FcmToken extends Model
{
    use HasFactory;
    protected $fillable = ['user_id', 'fcm_token'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
