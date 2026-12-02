<?php

use App\Http\Controllers\DomicilioController;
use App\Http\Controllers\DepartamentoController;
use App\Http\Controllers\EstadoCivilController;
use App\Http\Controllers\GerenciaController;
use App\Http\Controllers\ObraController;
use App\Http\Controllers\ParentescoController;
use App\Http\Controllers\PuestoController;
use App\Http\Controllers\TipoUsuarioController;
use App\Http\Controllers\LugarNacimientoController;
use App\Http\Controllers\TipoSangreController;
use App\Http\Controllers\TrabajadorController;
use App\Http\Controllers\VacacionController;
use App\Http\Controllers\ContratoController;
use App\Http\Controllers\IncapacidadController;
use App\Http\Controllers\PsicologiaController;
use App\Http\Controllers\ClinicoController;
use App\Http\Controllers\EscolaridadController;
use App\Http\Controllers\CursoController;
use App\Http\Controllers\SancionController;
use App\Http\Controllers\HistorialTrabajadorController;
use App\Http\Controllers\InformacionPersonalController;
use App\Http\Controllers\ContactoEmergenciaController;
use App\Http\Controllers\DependienteFamiliarController;
use App\Http\Controllers\EquipoSeguridadController;
use App\Http\Controllers\EquipoElectronicoController;
use App\Http\Controllers\EquipoAsignadoController;
use App\Http\Controllers\EppAsignadoController;
use App\Http\Controllers\FallaEquipoElectronicoController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\VacanteController;
use App\Http\Controllers\CandidatoController;
use App\Http\Controllers\PostulacionController;

Route::middleware(['web', 'auth'])->group(function () {
    Route::apiResource('vacantes', VacanteController::class)
        ->parameters(['vacantes' => 'vacante']);
    Route::apiResource('candidatos', CandidatoController::class)
        ->parameters(['candidatos' => 'candidato']);
    Route::apiResource('postulaciones', PostulacionController::class)
        ->parameters(['postulaciones' => 'postulacion']);
    Route::apiResource('trabajadores', TrabajadorController::class)
        ->parameters(['trabajadores' => 'trabajador'])
        ->names([
            'index' => 'api.trabajadores.index',
            'store' => 'api.trabajadores.store',
            'show' => 'api.trabajadores.show',
            'update' => 'api.trabajadores.update',
            'destroy' => 'api.trabajadores.destroy',
        ]);
    Route::apiResource('tipos-sangre', TipoSangreController::class)
        ->parameters(['tipos-sangre' => 'tipoSangre']);
    Route::apiResource('lugares-nacimiento', LugarNacimientoController::class)
        ->parameters(['lugares-nacimiento' => 'lugarNacimiento']);
    Route::apiResource('domicilios', DomicilioController::class)
        ->parameters(['domicilios' => 'domicilio']);
    Route::apiResource('departamentos', DepartamentoController::class)
        ->parameters(['departamentos' => 'departamento']);
    Route::apiResource('estados-civiles', EstadoCivilController::class)
        ->parameters(['estados-civiles' => 'estadoCivil']);
    Route::apiResource('gerencias', GerenciaController::class)
        ->parameters(['gerencias' => 'gerencia']);
    Route::apiResource('obras', ObraController::class)
        ->parameters(['obras' => 'obra']);
    Route::apiResource('parentescos', ParentescoController::class)
        ->parameters(['parentescos' => 'parentesco']);
    Route::apiResource('puestos', PuestoController::class)
        ->parameters(['puestos' => 'puesto']);
    Route::apiResource('tipos-usuario', TipoUsuarioController::class)
        ->parameters(['tipos-usuario' => 'tipoUsuario']);
    Route::apiResource('vacaciones', VacacionController::class)
        ->parameters(['vacaciones' => 'vacacion']);
    Route::apiResource('contratos', ContratoController::class)
        ->parameters(['contratos' => 'contrato']);
    Route::apiResource('incapacidades', IncapacidadController::class)
        ->parameters(['incapacidades' => 'incapacidad']);
    Route::apiResource('psicologias', PsicologiaController::class)
        ->parameters(['psicologias' => 'psicologia']);
    Route::apiResource('clinicos', ClinicoController::class)
        ->parameters(['clinicos' => 'clinico']);
    Route::apiResource('escolaridades', EscolaridadController::class)
        ->parameters(['escolaridades' => 'escolaridad']);
    Route::apiResource('cursos', CursoController::class)
        ->parameters(['cursos' => 'curso']);
    Route::apiResource('sanciones', SancionController::class)
        ->parameters(['sanciones' => 'sancion']);
    Route::apiResource('historial-trabajadores', HistorialTrabajadorController::class)
        ->parameters(['historial-trabajadores' => 'historialTrabajador']);
    Route::apiResource('informacion-personal', InformacionPersonalController::class)
        ->parameters(['informacion-personal' => 'informacionPersonal']);
    Route::apiResource('contactos-emergencia', ContactoEmergenciaController::class)
        ->parameters(['contactos-emergencia' => 'contactoEmergencia']);
    Route::apiResource('dependientes-familiares', DependienteFamiliarController::class)
        ->parameters(['dependientes-familiares' => 'dependienteFamiliar']);
    Route::apiResource('equipos-seguridad', EquipoSeguridadController::class)
        ->parameters(['equipos-seguridad' => 'equipoSeguridad']);
    Route::apiResource('equipos-electronicos', EquipoElectronicoController::class)
        ->parameters(['equipos-electronicos' => 'equipoElectronico']);
    Route::apiResource('equipos-asignados', EquipoAsignadoController::class)
        ->parameters(['equipos-asignados' => 'equipoAsignado']);
    Route::apiResource('epp-asignados', EppAsignadoController::class)
        ->parameters(['epp-asignados' => 'eppAsignado']);
    Route::apiResource('fallas-equipo-electronico', FallaEquipoElectronicoController::class)
        ->parameters(['fallas-equipo-electronico' => 'fallaEquipoElectronico']);
});
