<?php

namespace App\Filament\Pages;

use App\Enums\Estado;
use App\Filament\Actions\ActualizarTareaAction;
use App\Filament\Actions\AprobarCuentaAction;
use App\Filament\Actions\CompletarTareaAction;
use App\Filament\Actions\DarTareaAction;
use App\Filament\Actions\NuevaTareaAction;
use App\Filament\Actions\RechazarCuentaAction;
use App\Filament\Actions\VerTareaAction;
use App\Filament\Widgets\PrimerosPasos;
use App\Filament\Widgets\ProximasEntregas;
use App\Filament\Widgets\ProyectosPorCategoria;
use App\Filament\Widgets\TareasPorEstado;
use App\Models\Grupo;
use App\Models\Proyecto;
use App\Models\RoadmapItem;
use App\Models\User;
use App\Support\EquipoEnMarcha;
use Filament\Actions\Action;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

/**
 * Lo que toca hoy: al administrador, lo que espera una respuesta suya; a los demás, sus tareas.
 * Después, cómo van los proyectos.
 */
class Dashboard extends BaseDashboard
{
    /** Cuántas filas salen de cada cosa antes de enviar a la lista completa. */
    public const FILAS = 5;

    protected string $view = 'filament.pages.escritorio';

    protected static string|\BackedEnum|null $navigationIcon =
        Heroicon::OutlinedChartBar;

    protected static string|\UnitEnum|null $navigationGroup =
        'General';

    public function getHeading(): string
    {
        return 'Hola, '.Str::before(Auth::user()->name, ' ');
    }

    public function getSubheading(): string
    {
        return Str::ucfirst(Carbon::parse(RoadmapItem::hoy())->isoFormat('dddd, D [de] MMMM')).'.';
    }

    protected function getHeaderActions(): array
    {
        return [
            NuevaTareaAction::make()->successRedirectUrl(static::getUrl()),
        ];
    }

    public function getWidgets(): array
    {
        return [
            ProximasEntregas::class,
            TareasPorEstado::class,
            ProyectosPorCategoria::class,
        ];
    }

    public function verTareaAction(): Action
    {
        return VerTareaAction::make('verTarea')->record($this->tarea(...));
    }

    public function actualizarAction(): Action
    {
        return ActualizarTareaAction::make()->record($this->tarea(...));
    }

    public function completarAction(): Action
    {
        return CompletarTareaAction::make()->record($this->tarea(...));
    }

    public function aprobarAction(): Action
    {
        return AprobarCuentaAction::make()
            ->record(fn (array $arguments) => User::findOrFail($arguments['persona'] ?? null));
    }

    public function rechazarAction(): Action
    {
        return RechazarCuentaAction::make()
            // Sin findOrFail: se vuelve a buscar después de eliminarla.
            ->record(fn (array $arguments) => User::find($arguments['persona'] ?? null));
    }

    public function darTareaAction(): Action
    {
        return DarTareaAction::make();
    }

    private function tarea(array $arguments): RoadmapItem
    {
        return RoadmapItem::visiblesPara(Auth::user())->findOrFail($arguments['tarea'] ?? null);
    }

    /**
     * Los gráficos son componentes aparte: al cerrar una ventana se cuentan otra vez.
     */
    public function unmountAction(bool|string|null $cancelParentActions = null): void
    {
        parent::unmountAction($cancelParentActions);

        $this->dispatch('tareas-cambiadas');
    }

    protected function getViewData(): array
    {
        $user = Auth::user();
        $esAdmin = $user->hasRole('admin');

        return [
            'esAdmin' => $esAdmin,
            ...$this->proyectos($user, $esAdmin),
            ...$esAdmin ? $this->porResolver() : $this->misTareas($user),
        ];
    }

    private function porResolver(): array
    {
        $cuentas = User::pendientes()->oldest()->get();
        $atrasadas = RoadmapItem::atrasadas()->with(['proyecto', 'responsable'])->porUrgencia()->get();
        $libres = User::practicantes()
            ->whereDoesntHave('tareas', fn ($query) => $query->abiertas())
            ->with('grupo')
            ->orderBy('name')
            ->get();

        $pendiente = array_filter([
            $atrasadas->isEmpty() ? null : trans_choice('{1} 1 tarea atrasada|[2,*] :count tareas atrasadas', $atrasadas->count()),
            $cuentas->isEmpty() ? null : trans_choice('{1} 1 cuenta por aprobar|[2,*] :count cuentas por aprobar', $cuentas->count()),
        ]);

        return [
            'cuentas' => $cuentas,
            'atrasadas' => $atrasadas,
            'libres' => $libres,
            'titular' => implode(' y ', $pendiente) ?: 'Todo al día',
            'resumen' => implode(' ', array_filter([
                $pendiente ? null : 'Nadie va con retraso ni espera tu aprobación.',
                $libres->isEmpty() ? null : EquipoEnMarcha::nombres($libres).($libres->containsOneItem() ? ' no tiene tareas.' : ' no tienen tareas.'),
            ])),
            'totales' => [
                'practicantes' => User::practicantes()->count(),
                'proyectos' => Proyecto::count(),
                'grupos' => Grupo::count(),
            ],
        ];
    }

    private function misTareas(User $user): array
    {
        $user->load('tareas.cambiosEstado');
        $abiertas = $user->tareas()->abiertas()->with('proyecto')->porUrgencia()->get();
        $atrasadas = $abiertas->filter->estaAtrasada()->count();
        $siguiente = $abiertas->first(fn (RoadmapItem $tarea) => $tarea->fecha_fin && ! $tarea->estaAtrasada());
        $tiempos = $user->tiempos();
        $diferencia = $tiempos['real'] - $tiempos['previsto'];

        return [
            'abiertas' => $abiertas,
            'titular' => match (true) {
                $atrasadas > 0 => trans_choice('{1} Tienes 1 tarea atrasada|[2,*] Tienes :count tareas atrasadas', $atrasadas),
                default => trans_choice('{0} No tienes tareas abiertas|{1} Tienes 1 tarea abierta|[2,*] Tienes :count tareas abiertas', $abiertas->count()),
            },
            'resumen' => match (true) {
                $abiertas->isEmpty() => 'Aquí saldrán las que crees o te asignen, primero las más urgentes.',
                $siguiente !== null => ($atrasadas ? 'La siguiente ' : 'La primera ').$siguiente->textoEntrega().'.',
                default => null,
            },
            'terminadas' => $user->tareas->where('estado', Estado::Completado)->count(),
            'ritmo' => match (true) {
                $tiempos['tareas'] === 0 => null,
                $diferencia === 0 => 'justo en lo previsto',
                default => trans_choice('{1} en 1 día|[2,*] en :count días', abs($diferencia)).($diferencia > 0 ? ' más' : ' menos').' de lo previsto',
            },
            // A quien acaba de llegar, la guía le dice más que una lista vacía.
            'guiaPrimero' => PrimerosPasos::canView() && $abiertas->isEmpty(),
        ];
    }

    /**
     * Los proyectos abiertos, primero los que peor van y al final los que no han empezado.
     */
    private function proyectos(User $user, bool $esAdmin): array
    {
        $mios = Proyecto::query()->unless($esAdmin, fn ($query) => $query->dondeParticipa($user));
        $terminados = (clone $mios)->where('estado', Estado::Completado)->count();
        $proyectos = $mios
            ->whereIn('estado', Estado::abiertos())
            ->with(['categoria', 'usuario', 'miembros', 'roadmapItems'])
            ->get()
            ->sortBy(fn (Proyecto $proyecto) => [
                $proyecto->sinEmpezar(),
                -$proyecto->resumenTareas()['atrasadas'],
                ! $proyecto->vaPorDetras(),
                $proyecto->fecha_fin?->toDateString() ?? '9999',
                $proyecto->nombre,
            ])
            ->values();

        return [
            'proyectos' => $proyectos,
            'hayProyectos' => $esAdmin || $proyectos->isNotEmpty() || $terminados > 0,
            'resumenProyectos' => $this->resumenProyectos($proyectos, $terminados, $esAdmin),
        ];
    }

    private function resumenProyectos(Collection $proyectos, int $terminados, bool $esAdmin): string
    {
        $detras = $proyectos->filter->vaPorDetras();

        if ($proyectos->isNotEmpty() && ($esAdmin || $detras->isNotEmpty())) {
            return match ($detras->count()) {
                0 => 'Ninguno va por detrás de su plazo.',
                1 => "{$detras->first()->nombre} va por detrás de su plazo.",
                default => "{$detras->count()} van por detrás de su plazo.",
            };
        }

        return Str::ucfirst(implode(' y ', array_filter([
            trans_choice('{0} ninguno abierto|{1} 1 abierto|[2,*] :count abiertos', $proyectos->count()),
            $terminados ? trans_choice('{1} 1 terminado|[2,*] :count terminados', $terminados) : null,
        ]))).'.';
    }
}
