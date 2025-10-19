<?php

namespace Modules\Subscription\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use OwenIt\Auditing\Contracts\Auditable;

class Subscription extends Model implements Auditable
{
    use HasFactory;
    use SoftDeletes;
    use \OwenIt\Auditing\Auditable;

    protected $fillable = ['start_date', 'end_date', 'passenger_id', 'badge_id', 'price'];
    protected $table = 'subscription';

    protected static function newFactory()
    {
        return \Modules\Subscription\Database\factories\SubscriptionFactory::new();
    }

    public function passengers()
    {
        return $this->hasMany(Passenger::class)
            ->where('start_date', '<=', now())
            ->where('end_date', '>=', now());
    }

    public function passenger()
    {
        return $this->belongsTo(Passenger::class);
    }

    public function badge()
    {
        return $this->belongsTo(Badge::class);
            
    }

    public function isActive()
    {
        return $this->end_date <= now();
    }
}
