<?php

namespace Modules\DeviceSerial\Entities\Scopes;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use Illuminate\Support\Facades\Auth;
use Modules\User\Entities\UserHasAccessToModel;

class DeviceSerialScope implements Scope
{
    public function apply(Builder $builder, Model $model)
    {
        $user = Auth::user();

        // Prevent running when no user is authenticated (e.g., in CLI or unauthenticated requests)
        if (!$user) {
            return;
        }

        // Fetch model IDs the user has access to (model class name is used in 'accessible_type')
        $accessibleIds = UserHasAccessToModel::where('user_id', $user->id)
            ->where('accessible_type', get_class($model)) // Matches fully qualified class name like "Modules\Site\Entities\Site"
            ->pluck('accessible_id')
            ->toArray();

        // Apply scope: only include models the user has access to
        $builder->whereIn($model->getQualifiedKeyName(), $accessibleIds);
    }
}
