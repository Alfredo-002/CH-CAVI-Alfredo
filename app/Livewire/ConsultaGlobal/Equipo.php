<?php

namespace App\Livewire\ConsultaGlobal;

use App\Models\EquipoElectronico;
use App\Models\FallaEquipoElectronico;
use App\Models\Gerencia;
use App\Models\IncidenciaEquipoElectronico;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;

class Equipo extends Component
{
    use AuthorizesRequests;

    public EquipoElectronico $equipo;

    public function mount(EquipoElectronico $equipo): void
    {
        $this->authorizeConsultaGlobal();
        $this->authorize('view', $equipo);
        $this->authorize('viewAny', FallaEquipoElectronico::class);
        $this->authorize('viewAny', IncidenciaEquipoElectronico::class);
        $this->authorize('viewAny', \App\Models\EquipoAsignado::class);

        $this->equipo = $equipo;
    }

    public function render(): View
    {
        $this->authorizeConsultaGlobal();
        $this->authorize('view', $this->equipo);

        $this->equipo->load([
            'obra',
            'asignaciones' => fn ($query) => $query->with('trabajador')->orderByDesc('fecha_alta'),
            'fallas' => fn ($query) => $query->orderByDesc('fecha'),
            'incidenciasPatrimoniales' => fn ($query) => $query->orderByDesc('fecha'),
        ]);

        $photoPath = $this->equipo->foto;
        $disk = Storage::disk('public');
        $photoUrl = filled($photoPath) && $disk->exists($photoPath)
            ? asset('storage/'.$photoPath)
            : null;

        return view('livewire.consulta-global.equipo', [
            'photoUrl' => $photoUrl,
            'canViewCosts' => auth()->user()->canAccess('costos_equipos', 'view'),
            'pendingFailures' => $this->equipo->fallas->where('solucionado', false),
            'resolvedFailures' => $this->equipo->fallas->where('solucionado', true),
        ])->layout('layouts.app', ['title' => 'Expediente de equipo | Consulta Global']);
    }

    private function authorizeConsultaGlobal(): void
    {
        $user = auth()->user();
        abort_unless(
            $user instanceof User
            && $user->gerencia?->nombre === Gerencia::CONSULTA_GLOBAL
            && $user->tipoUsuario?->nombre === User::TIPO_CONSULTA,
            403,
        );
    }
}
