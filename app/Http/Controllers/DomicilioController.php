<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreDomicilioRequest;
use App\Http\Requests\UpdateDomicilioRequest;
use App\Models\Domicilio;
use Illuminate\Http\Request;

class DomicilioController extends Controller
{
    public function __construct()
    {
        $this->authorizeResource(Domicilio::class, 'domicilio');
    }

    public function index(Request $request)
    {
        return response()->json(
            $this->filterByWorker(Domicilio::query()->with('trabajador'), $request)->get()
        );
    }

    public function store(StoreDomicilioRequest $request)
    {
        return response()->json(
            Domicilio::create($request->validated())->load('trabajador'),
            201
        );
    }

    public function show(Domicilio $domicilio)
    {
        return response()->json($domicilio->load('trabajador'));
    }

    public function update(UpdateDomicilioRequest $request, Domicilio $domicilio)
    {
        $domicilio->update($request->validated());

        return response()->json($domicilio->load('trabajador'));
    }

    public function destroy(Domicilio $domicilio)
    {
        $domicilio->delete();

        return response()->noContent();
    }
}
