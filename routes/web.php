<?php

use App\Livewire\Psicologia\Inicio as PsicologiaInicio;
use App\Livewire\Nominas\Inicio as NominasInicio;
use App\Livewire\Sistemas\Inicio as SistemasInicio;
use App\Livewire\Reclutamiento\Inicio as ReclutamientoInicio;
use App\Livewire\Seguridad\Inicio as SeguridadInicio;
use App\Livewire\Trabajadores\Expediente;
use App\Livewire\Trabajadores\HistorialLaboral;
use App\Livewire\Trabajadores\Index;
use App\Livewire\Usuarios\Permissions;
use App\Livewire\Admin\Usuarios as AdminUsuarios;
use App\Livewire\Laboratorio\Inicio as LaboratorioInicio;
use App\Livewire\Vacaciones\Inicio as VacacionesInicio;
use App\Livewire\ConsultaGlobal\Inicio as ConsultaGlobalInicio;
use App\Livewire\ConsultaGlobal\Expediente as ConsultaGlobalExpediente;
use App\Livewire\ConsultaGlobal\Equipo as ConsultaGlobalEquipo;
use App\Livewire\Reportes\Generador as ReportesGenerador;
use App\Http\Controllers\CursoController;
use App\Http\Controllers\ContratoController;
use App\Http\Controllers\SancionController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Entrada principal
|--------------------------------------------------------------------------
|
| La raíz del sistema redirige a /inicio.
| /inicio determina el panel correspondiente según la gerencia
| del usuario autenticado.
|
*/

Route::redirect('/', '/inicio');


/*
|--------------------------------------------------------------------------
| Rutas protegidas
|--------------------------------------------------------------------------
*/

Route::middleware('auth')->group(function () {

    Route::get('/cursos/{curso}/constancia', [CursoController::class, 'constancia'])
        ->name('cursos.constancia');

    Route::get('/contratos/{contrato}/documento', [ContratoController::class, 'documento'])
        ->name('contratos.documento');

    Route::get('/sanciones/{sancion}/adjunto', [SancionController::class, 'documento'])
        ->name('sanciones.adjunto');

    /*
    |--------------------------------------------------------------------------
    | Inicio según gerencia
    |--------------------------------------------------------------------------
    */

    Route::get('/inicio', function () {

        $user = auth()->user();

        /*
         * Todo usuario que acceda a los paneles debe tener
         * una gerencia asignada.
         */
        abort_if(
            $user->gerencia === null,
            403,
            'Tu usuario no tiene una gerencia asignada.'
        );

        /*
         * La gerencia determina el panel al que entra el usuario.
         *
         * El tipo de usuario:
         * - Administrador
         * - Recursos Humanos
         * - Consulta
         *
         * sigue utilizándose para determinar permisos.
         */
        return match ($user->gerencia->nombre) {

            'Admin' => redirect()
                ->route('admin.inicio'),

            'Sistemas' => redirect()
                ->route('sistemas.inicio'),

            'Psicología' => redirect()
                ->route('psicologia.inicio'),

            'Reclutamiento' => redirect()
                ->route('reclutamiento.inicio'),

            'Seguridad' => redirect()
                ->route('seguridad.inicio'),

            'Nóminas' => redirect()
                ->route('nominas.inicio'),

            'Laboratorio' => redirect()
                ->route('laboratorio.inicio'),

            'CH/Vacaciones' => redirect()
                ->route('vacaciones.inicio'),

            'Consulta Global' => redirect()
                ->route('consulta-global.inicio'),

            default => abort(
                403,
                'La gerencia asignada a tu usuario todavía no tiene una pantalla de inicio configurada.'
            ),
        };

    })->name('inicio');


    /*
    |--------------------------------------------------------------------------
    | GERENCIA: SISTEMAS
    |--------------------------------------------------------------------------
    */

    Route::get('/sistemas', SistemasInicio::class)
        ->name('sistemas.inicio');


    /*
    |--------------------------------------------------------------------------
    | GERENCIA: PSICOLOGÍA
    |--------------------------------------------------------------------------
    */

    Route::get('/psicologia', PsicologiaInicio::class)
        ->name('psicologia.inicio');


    /*
    |--------------------------------------------------------------------------
    | GERENCIA: RECLUTAMIENTO
    |--------------------------------------------------------------------------
    */

    Route::get('/reclutamiento', ReclutamientoInicio::class)
        ->name('reclutamiento.inicio');


    /*
    |--------------------------------------------------------------------------
    | GERENCIA: SEGURIDAD
    |--------------------------------------------------------------------------
    */

    Route::get('/seguridad', SeguridadInicio::class)
        ->name('seguridad.inicio');


    /*
    |--------------------------------------------------------------------------
    | GERENCIA: NÓMINAS
    |--------------------------------------------------------------------------
    */

    Route::get('/nominas', NominasInicio::class)
        ->name('nominas.inicio');

    Route::get('/laboratorio', LaboratorioInicio::class)
        ->name('laboratorio.inicio');

    Route::get('/vacaciones', VacacionesInicio::class)
        ->name('vacaciones.inicio');

    /*
    |--------------------------------------------------------------------------
    | GERENCIA: CONSULTA GLOBAL
    |--------------------------------------------------------------------------
    */

    Route::get('/consulta-global', ConsultaGlobalInicio::class)
        ->name('consulta-global.inicio');

    Route::get('/consulta-global/trabajadores/{trabajador}/expediente', ConsultaGlobalExpediente::class)
        ->name('consulta-global.trabajadores.expediente');

    Route::get('/consulta-global/equipos/{equipo}/expediente', ConsultaGlobalEquipo::class)
        ->name('consulta-global.equipos.show');

    Route::get('/consulta-global/reportes', ReportesGenerador::class)
        ->name('consulta-global.reportes');


    /*
    |--------------------------------------------------------------------------
    | TRABAJADORES
    |--------------------------------------------------------------------------
    */

    Route::get('/trabajadores', Index::class)
        ->name('trabajadores.index');


    Route::get(
        '/trabajadores/{trabajador}/expediente',
        Expediente::class
    )->name('trabajadores.expediente');


    Route::get(
        '/trabajadores/{trabajador}/historial-laboral',
        HistorialLaboral::class
    )->name('trabajadores.historial-laboral');


    /*
    |--------------------------------------------------------------------------
    | USUARIOS / PERMISOS
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/usuarios/permisos',
        Permissions::class
    )->name('usuarios.permisos');

    /*
    |--------------------------------------------------------------------------
    | ADMINISTRACIÓN GLOBAL DE USUARIOS
    |--------------------------------------------------------------------------
    */

    Route::get('/admin', AdminUsuarios::class)
        ->middleware('auth')
        ->name('admin.inicio');

    Route::get('/admin/usuarios', AdminUsuarios::class)
        ->middleware('auth')
        ->name('admin.usuarios');

});