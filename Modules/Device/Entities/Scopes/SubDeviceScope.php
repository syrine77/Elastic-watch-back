<?php

namespace Modules\Device\Entities\Scopes;

use App\Models\Organization;
use App\Models\Report;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Modules\User\Entities\UserHasAccessToModel;

class SubDeviceScope implements Scope
{
    /**
     * Apply the scope to a given Eloquent query builder.
     *
     * @param  \Illuminate\Database\Eloquent\Builder  $builder
     * @param  \Illuminate\Database\Eloquent\Model  $model
     * @return void
     */
    public function apply(Builder $builder, Model $model)
    {
        $user = Auth::user();
        if ($user->id == 1) {
            # code...
            // do not filter  ( super admin )
        } else {
            $resultSet = UserHasAccessToModel::where('accessible_type', 'SubDevice')
                ->where('user_id', $user->id)
                ->pluck('accessible_id')
                ->toArray();

            if (count($resultSet) > 0) {
                $builder->whereIn('id', $resultSet);
            } else {
                // If the result set is empty, prevent fetching any records
                $builder->where('id', '=', null);
            }
        }
    }
}
