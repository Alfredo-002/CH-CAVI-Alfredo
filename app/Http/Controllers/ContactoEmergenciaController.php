<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreContactoEmergenciaRequest;
use App\Http\Requests\UpdateContactoEmergenciaRequest;
use App\Models\ContactoEmergencia;
use Illuminate\Http\Request;

class ContactoEmergenciaController extends Controller
{
    public function __construct()
    {
        $this->authorizeResource(ContactoEmergencia::class, 'contactoEmergencia');
    }

    public function index(Request $request)
    {
        return response()->json(
            $this->filterByWorker(
                ContactoEmergencia::query()->with(['trabajador', 'parentesco']),
                $request,
            )->get()
        );
    }

    public function store(StoreContactoEmergenciaRequest $request)
    {
        return response()->json(
            ContactoEmergencia::create($request->validated())->load(['trabajador', 'parentesco']),
            201
        );
    }

    public function show(ContactoEmergencia $contactoEmergencia)
    {
        return response()->json($contactoEmergencia->load(['trabajador', 'parentesco']));
    }

    public function update(UpdateContactoEmergenciaRequest $request, ContactoEmergencia $contactoEmergencia)
    {
        $contactoEmergencia->update($request->validated());

        return response()->json($contactoEmergencia->load(['trabajador', 'parentesco']));
    }

    public function destroy(ContactoEmergencia $contactoEmergencia)
    {
        $contactoEmergencia->delete();

        return response()->noContent();
    }
}
