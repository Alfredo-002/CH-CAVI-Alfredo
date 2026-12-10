<?php

namespace App\Livewire\Trabajadores;

use App\Models\Departamento;
use App\Models\GerenciaTrabajador;
use App\Models\HistorialTrabajador as HistorialTrabajadorModel;
use App\Models\Obra;
use App\Models\Puesto;
use App\Models\Trabajador;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;

class HistorialLaboral extends Component
{
    public Trabajador $trabajador;

    public ?int $editingId = null;

    public array $form = [
        'gerencia_trabajador_id' => '',
        'departamento_id' => '',
        'obra_id' => '',
        'puesto_id' => '',
        'fecha_inicio' => '',
        'fecha_fin' => '',
        'salario_base' => '',
        'salario_diario' => '',
        'registro_patronal' => '',
        'activo' => true,
        'correo_laboral' => '',
    ];

    #[Locked]
    public bool $returnToExpediente = false;

    public function mount(Trabajador $trabajador): void
    {
        $this->trabajador = $trabajador;
        $this->authorize('viewAny', HistorialTrabajadorModel::class);

        if (request()->boolean('desde_expediente')) {
            $historyId = filter_var(request()->query('editar'), FILTER_VALIDATE_INT);
            $this->edit($historyId ?: 0);
            $this->returnToExpediente = true;
        }
    }

    public function save(): void
    {
        if ($this->editingId === null) {
            $this->authorize('create', HistorialTrabajadorModel::class);
        } else {
            $this->authorize('update', $this->findHistory($this->editingId));
        }

        $validated = $this->validate();
        $data = Arr::only($validated['form'], [
            'gerencia_trabajador_id',
            'departamento_id',
            'obra_id',
            'puesto_id',
            'fecha_inicio',
            'fecha_fin',
            'salario_base',
            'salario_diario',
            'registro_patronal',
            'activo',
            'correo_laboral',
        ]);

        $historyId = $this->editingId;
        DB::transaction(function () use ($data): void {
            if ($this->editingId === null) {
                $this->trabajador->historialLaboral()->create($data);

                return;
            }

            $this->findHistory($this->editingId)->update($data);
        });

        session()->flash('status', $this->editingId === null
            ? 'Registro de historial laboral creado.'
            : 'Registro de historial laboral actualizado.');

        $this->resetForm();

        if ($this->returnToExpediente && $historyId !== null) {
            redirect()->route('trabajadores.expediente', [
                'trabajador' => $this->trabajador->id,
                'seccion' => 'historial-laboral',
            ]);
        }
    }

    public function edit(int $historyId): void
    {
        $history = $this->findHistory($historyId);
        $this->authorize('update', $history);

        $this->editingId = $history->id;
        $this->form = [
            'gerencia_trabajador_id' => $history->gerencia_trabajador_id,
            'departamento_id' => $history->departamento_id,
            'obra_id' => $history->obra_id,
            'puesto_id' => $history->puesto_id,
            'fecha_inicio' => $history->fecha_inicio->format('Y-m-d'),
            'fecha_fin' => $history->fecha_fin?->format('Y-m-d') ?? '',
            'salario_base' => $history->salario_base,
            'salario_diario' => $history->salario_diario,
            'registro_patronal' => $history->registro_patronal,
            'activo' => $history->activo,
            'correo_laboral' => $history->correo_laboral ?? '',
        ];

        $this->resetValidation();
    }

    public function delete(int $historyId): void
    {
        $history = $this->findHistory($historyId);
        $this->authorize('delete', $history);
        $history->delete();

        session()->flash('status', 'Registro de historial laboral dado de baja.');
    }

    public function cancelEdit(): void
    {
        $this->resetForm();
    }

    protected function rules(): array
    {
        return [
            'form.gerencia_trabajador_id' => ['required', 'integer', 'exists:gerencia_trabajadores,id'],
            'form.departamento_id' => $this->catalogRules('departamentos', 'departamento_id'),
            'form.obra_id' => $this->catalogRules('obras', 'obra_id'),
            'form.puesto_id' => $this->catalogRules('puestos', 'puesto_id'),
            'form.fecha_inicio' => ['required', 'date'],
            'form.fecha_fin' => ['nullable', 'date', 'after_or_equal:form.fecha_inicio'],
            'form.salario_base' => ['required', 'numeric', 'min:0', 'decimal:0,2'],
            'form.salario_diario' => ['required', 'numeric', 'min:0', 'decimal:0,2'],
            'form.registro_patronal' => ['required', 'string', 'max:100'],
            'form.activo' => ['required', 'boolean'],
            'form.correo_laboral' => ['nullable', 'email', 'max:100'],
        ];
    }

    public function render()
    {
        $this->authorize('viewAny', HistorialTrabajadorModel::class);

        return view('livewire.trabajadores.historial-laboral', [
            'historiales' => $this->trabajador->historialLaboral()
                ->with(['gerenciaTrabajador', 'gerencia', 'departamento', 'obra', 'puesto'])
                ->orderByDesc('fecha_inicio')
                ->get(),
            'gerenciaTrabajadores' => GerenciaTrabajador::query()->orderBy('nombre')->get(),
            'departamentos' => $this->catalogOptions(Departamento::query(), 'departamento_id'),
            'obras' => $this->catalogOptions(Obra::query(), 'obra_id'),
            'puestos' => $this->catalogOptions(Puesto::query(), 'puesto_id'),
            'puedeCrear' => auth()->user()->can('create', HistorialTrabajadorModel::class),
        ])->layout('layouts.app');
    }

    private function findHistory(int $historyId): HistorialTrabajadorModel
    {
        return $this->trabajador->historialLaboral()->findOrFail($historyId);
    }

    private function catalogRules(string $table, string $column): array
    {
        $history = $this->editingId === null
            ? null
            : $this->findHistory($this->editingId);

        return [
            'required',
            'integer',
            Rule::exists($table, 'id')->where(
                function (QueryBuilder $query) use ($history, $column): void {
                    $query->where('activo', true);

                    if ($history !== null) {
                        $query->orWhere('id', $history->{$column});
                    }
                }
            ),
        ];
    }

    private function catalogOptions(Builder $query, string $column): Collection
    {
        $query->where('activo', true);

        if ($this->editingId !== null) {
            $history = $this->findHistory($this->editingId);
            $query->orWhere('id', $history->{$column});
        }

        return $query->orderBy('nombre')->get();
    }

    private function resetForm(): void
    {
        $this->editingId = null;
        $this->form = [
            'gerencia_trabajador_id' => '',
            'departamento_id' => '',
            'obra_id' => '',
            'puesto_id' => '',
            'fecha_inicio' => '',
            'fecha_fin' => '',
            'salario_base' => '',
            'salario_diario' => '',
            'registro_patronal' => '',
            'activo' => true,
            'correo_laboral' => '',
        ];
        $this->resetValidation();
    }
}
