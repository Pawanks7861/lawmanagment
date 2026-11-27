<?php

namespace App\Models\Scopes;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

class ChamberScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        if (! app()->bound('current_chamber_id')) {
            return;
        }

        $chamberId = app('current_chamber_id');

        if ($chamberId) {
            $builder->where($model->getTable().'.chamber_id', $chamberId);
        }
    }
}