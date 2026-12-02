<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreInformacionPersonalRequest;
use App\Http\Requests\UpdateInformacionPersonalRequest;
use App\Models\InformacionPersonal;
use Illuminate\Http\Request;

class InformacionPersonalController extends Controller
{
    public function __construct()
    {
        $this->authorizeResource(InformacionPersonal::class, 'informacionPersonal');
    }

    public function index(Request $request)
    {
        return response()->json(
            $this->filterByWorker(
                InformacionPersonal::query()->with(['trabajador', 'estadoCivil']),
                $request,
            )->get()
        );
    }

    public function store(StoreInformacionPersonalRequest $request)
    {
        return response()->json(
            InformacionPersonal::create($request->validated())->load(['trabajador', 'estadoCivil']),
            201
        );
    }

    public function show(InformacionPersonal $informacionPersonal)
    {
        return response()->json($informacionPersonal->load(['trabajador', 'estadoCivil']));
    }

    public function update(UpdateInformacionPersonalRequest $request, InformacionPersonal $informacionPersonal)
    {
        $informacionPersonal->update($request->validated());

        return response()->json($informacionPersonal->load(['trabajador', 'estadoCivil']));
    }

    public function destroy(InformacionPersonal $informacionPersonal)
    {
        $informacionPersonal->delete();

        return response()->noContent();
    }
}
