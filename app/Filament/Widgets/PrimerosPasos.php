<?php

namespace App\Filament\Widgets;

use App\Filament\Pages\MiPerfil;
use App\Filament\Resources\Proyectos\ProyectoResource;
use App\Models\Proyecto;
use App\Models\User;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

/**
 * Guía a quien acaba de llegar. Cuando lo tiene todo hecho, desaparece del Escritorio.
 */
class PrimerosPasos extends Widget
{
    /** Lo que los demás necesitan para saber con quién trabajan. */
    private const PERFIL = ['Biografía', 'Objetivos', 'Tecnologías'];

    protected static bool $isLazy = false;

    protected string $view = 'filament.widgets.primeros-pasos';

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        $user = Auth::user();

        return $user && ! $user->hasRole('admin')
            && collect(self::pasos($user))->contains('hecho', false);
    }

    protected function getViewData(): array
    {
        return [
            'pasos' => self::pasos(Auth::user()),
            'sinGrupo' => blank(Auth::user()->grupo_id),
        ];
    }

    /**
     * @return array<int, array{titulo: string, texto: string, hecho: bool, enlace: ?string, accion: string}>
     */
    private static function pasos(User $user): array
    {
        $falta = array_intersect(self::PERFIL, $user->camposPerfilPendientes());
        $proyecto = Proyecto::dondeParticipa($user)->latest('updated_at')->first();

        return [
            [
                'titulo' => 'Completa tu perfil',
                'texto' => $falta
                    ? 'Te falta: '.Str::lower(collect($falta)->join(', ', ' y ')).'.'
                    : 'Tu grupo ya sabe quién eres.',
                'hecho' => ! $falta,
                'enlace' => MiPerfil::getUrl(),
                'accion' => 'Ir a mi perfil',
            ],
            [
                'titulo' => 'Crea tu primer proyecto',
                'texto' => 'Basta con el nombre. Si ya existe, pide a su responsable que te añada.',
                'hecho' => $proyecto !== null,
                'enlace' => ProyectoResource::getUrl('create'),
                'accion' => 'Crear proyecto',
            ],
            [
                'titulo' => 'Planifica una tarea',
                'texto' => $proyecto
                    ? 'Con sus fechas se ve el avance del proyecto.'
                    : 'Cuando tengas un proyecto, añade lo que hay que hacer.',
                'hecho' => $user->tareas()->exists(),
                'enlace' => $proyecto ? ProyectoResource::getUrl('roadmap', ['record' => $proyecto]) : null,
                'accion' => 'Abrir la hoja de ruta',
            ],
        ];
    }
}
