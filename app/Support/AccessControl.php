<?php

namespace App\Support;

use App\Models\User;

class AccessControl
{
    private const GERENCIA_MODULES = [
        'Reclutamiento' => [
            'reclutamiento_vacantes',
            'reclutamiento_candidatos',
            'reclutamiento_postulaciones',
            'obras',
            'departamentos',
            'puestos',
        ],
        'Sistemas' => [
            'equipos_electronicos',
            'equipos_asignados',
            'fallas_equipo_electronico',
        ],
        'Seguridad' => [
            'equipos_seguridad',
            'inventario_epps',
            'datos_epp_trs',
            'epp_asignados',
        ],
        'Laboratorio' => [
            'clinicos',
        ],
        'Nóminas' => [
            'contratos',
            'incapacidades',
        ],
        'Psicología' => [
            'psicologias',
        ],
        'CH/Vacaciones' => [
            'vacaciones',
        ],
    ];

    public const ACTIONS = [
        'view' => 'Consultar',
        'create' => 'Crear',
        'update' => 'Editar',
        'delete' => 'Dar de baja',
    ];

    public const MODULES = [
        'usuarios' => 'Usuarios',
        'reclutamiento_vacantes' => 'Vacantes de Reclutamiento',
        'reclutamiento_candidatos' => 'Candidatos de Reclutamiento',
        'reclutamiento_postulaciones' => 'Postulaciones de Reclutamiento',
        'trabajadores' => 'Trabajadores',
        'historial_laboral' => 'Historial laboral',
        'tipos_sangre' => 'Tipos de sangre',
        'lugares_nacimiento' => 'Lugares de nacimiento',
        'domicilios' => 'Domicilios',
        'departamentos' => 'Departamentos',
        'estados_civiles' => 'Estados civiles',
        'gerencias' => 'Gerencias',
        'obras' => 'Obras',
        'parentescos' => 'Parentescos',
        'puestos' => 'Puestos',
        'tipos_usuario' => 'Tipos de usuario',
        'vacaciones' => 'Vacaciones',
        'contratos' => 'Contratos',
        'incapacidades' => 'Incapacidades',
        'psicologias' => 'Psicologías',
        'clinicos' => 'Clínicos',
        'escolaridades' => 'Escolaridades',
        'cursos' => 'Cursos',
        'sanciones' => 'Sanciones',
        'informacion_personal' => 'Información personal',
        'contactos_emergencia' => 'Contactos de emergencia',
        'dependientes_familiares' => 'Dependientes familiares',
        'equipos_seguridad' => 'Equipos de seguridad',
        'inventario_epps' => 'Inventario EPP',
        'datos_epp_trs' => 'Tallas EPP de trabajadores',
        'equipos_electronicos' => 'Equipos electrónicos',
        'equipos_asignados' => 'Equipos asignados',
        'epp_asignados' => 'EPP asignados',
        'fallas_equipo_electronico' => 'Fallas de equipo electrónico',
    ];

    public function allows(User $user, string $module, string $action): bool
    {
        if (! isset(self::MODULES[$module], self::ACTIONS[$action])) {
            return false;
        }

        $user->loadMissing(['gerencia', 'tipoUsuario']);

        if (! $this->isActionInScope($user, $module, $action)) {
            return false;
        }

        $override = $user->relationLoaded('permissions')
            ? $user->permissions
                ->first(fn ($permission): bool => $permission->module === $module && $permission->action === $action)
                ?->allowed
            : $user->permissions()
                ->where('module', $module)
                ->where('action', $action)
                ->value('allowed');

        if ($override !== null) {
            return (bool) $override;
        }

        return in_array(
            $action,
            $this->defaultsFor($user->tipoUsuario?->nombre, $module),
            true,
        );
    }

    public function defaultsFor(?string $role, string $module): array
    {
        return match ($role) {
            User::TIPO_ADMINISTRADOR => array_keys(self::ACTIONS),
            User::TIPO_CONSULTA => ['view'],
            default => [],
        };
    }

    public function isActionInScope(User $user, string $module, string $action): bool
    {
        if (! isset(self::MODULES[$module], self::ACTIONS[$action])) {
            return false;
        }

        $user->loadMissing(['gerencia', 'tipoUsuario']);
        $role = $user->tipoUsuario?->nombre;

        if (! in_array($role, [User::TIPO_ADMINISTRADOR, User::TIPO_CONSULTA], true)) {
            return false;
        }

        if ($role === User::TIPO_CONSULTA && $action !== 'view') {
            return false;
        }

        if ($user->isCentralAdmin()) {
            return true;
        }

        if ($module === 'trabajadores') {
            if (
                $action === 'create'
                && $role === User::TIPO_ADMINISTRADOR
                && $user->gerencia?->nombre === 'Reclutamiento'
            ) {
                return true;
            }

            if (
                $action === 'update'
                && $role === User::TIPO_ADMINISTRADOR
                && $user->gerencia?->nombre === 'Reclutamiento'
            ) {
                return true;
            }

            return $action === 'view';
        }

        if (
            in_array($role, [User::TIPO_ADMINISTRADOR, User::TIPO_CONSULTA], true)
            && $user->gerencia?->nombre === 'Reclutamiento'
            && in_array($action, ['view', 'create', 'update'], true)
            && in_array($module, [
                'historial_laboral',
                'informacion_personal',
                'domicilios',
                'contactos_emergencia',
                'escolaridades',
                'dependientes_familiares',
            ], true)
            && (
                in_array($action, ['view', 'create'], true)
                || ! in_array($module, ['historial_laboral', 'escolaridades'], true)
            )
        ) {
            return true;
        }

        $gerencia = $user->gerencia?->nombre;

        if (
            $module === 'historial_laboral'
            && $action === 'view'
            && in_array($gerencia, ['Nóminas', 'Seguridad', 'CH/Vacaciones'], true)
        ) {
            return true;
        }

        return in_array($module, self::GERENCIA_MODULES[$gerencia] ?? [], true);
    }
}
