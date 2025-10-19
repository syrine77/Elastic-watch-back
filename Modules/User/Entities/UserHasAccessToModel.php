<?php

namespace Modules\User\Entities;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;

class UserHasAccessToModel extends Model implements Auditable
{
    use HasFactory;
    use \OwenIt\Auditing\Auditable;

    protected $table = 'user_has_access_to_models';

    protected $fillable = ['user_id', 'accessible_id', 'accessible_type', 'from', 'to'];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    public function accessible()
    {
        return $this->morphTo();
    }
}
