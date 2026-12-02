<?php

namespace App\Http\Controllers;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller as BaseController;
use Illuminate\Support\Facades\Validator;

abstract class Controller extends BaseController
{
    use AuthorizesRequests;

    protected function filterByWorker(Builder $query, Request $request): Builder
    {
        if (! $request->query->has('trabajador_id')) {
            return $query;
        }

        $validated = Validator::make(
            ['trabajador_id' => $request->query('trabajador_id')],
            ['trabajador_id' => ['required', 'integer', 'exists:trabajadors,id']],
        )->validate();

        return $query->where('trabajador_id', $validated['trabajador_id']);
    }
}
