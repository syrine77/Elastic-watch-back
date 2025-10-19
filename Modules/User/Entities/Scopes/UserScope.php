<?php

namespace Modules\User\Entities\Scopes;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use Illuminate\Support\Facades\Auth;
use Modules\User\Entities\UserHasAccessToModel;

class UserScope implements Scope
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
         //$user = Auth::user();
         //dd("builder:", $builder);
        // if ($user->id == 1) {
        //     // super admin, do not filter
        // } else {
        //     $resultSet = UserHasAccessToModel::where('model_type', 'User')
        //         ->where('user_id', $user->id)
        //         ->pluck('model_id')
        //         ->toArray();

        //     if (count($resultSet) > 0) {
        //         $builder->whereIn('id', $resultSet);
        //     } else {
        //         // If the result set is empty, prevent fetching any records
        //         $builder->where('id', '=', null);
        //     }
        // }
    }
}
