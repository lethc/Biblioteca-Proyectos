<?php

namespace App\Filament\Pages;

use App\Enums\Estado;
use App\Enums\Plazo;
use App\Filament\Actions\DarTareaAction;
use App\Filament\Actions\NuevaTareaAction;
use App\Filament\Actions\VerTareaAction;
use App\Models\RoadmapItem;
use App\Support\EquipoEnMarcha;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Url;
use UnitEnum;

/**
 * En qué está cada practicante, por grupo, y cómo va frente a lo previsto.
 */
class Seguimiento extends Page
{
    protected string $view = 'filament.pages.seguimiento';

    protected static ?string $title = 'Seguimiento';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    protected static string|UnitEnum|null $navigationGroup = 'Trabajo';

    protected static ?int $navigationSort = 10;

    /** Qué personas se enseñan: todos, atrasos o libres. */
    #[Url(as: 'quien', except: 'todos')]
    public string $quienes = 'todos';

    #[Url(except: '')]
    public string $grupo = '';

    /** «abiertas», «todas», un estado o un plazo de entrega. Los gráficos del Escritorio enlazan con él. */
    #[Url(except: 'abiertas')]
    public string $tareas = 'abiertas';

    #[Url(except: '')]
    public string $buscar = '';

    public function getSubheading(): ?string
    {
        return match (true) {
            Auth::user()->hasRole('admin') => 'Las tareas de todos los grupos.',
            blank(Auth::user()->grupo_id) => 'Tus tareas. Cuando tengas grupo, también verás las de tus compañeros.',
            default => 'Tus tareas y las de tu grupo.',
        };
    }

    protected function getHeaderActions(): array
    {
        return [
            NuevaTareaAction::make()->successRedirectUrl(static::getUrl()),
        ];
    }

    public function verTareaAction(): Action
    {
        return VerTareaAction::make('verTarea')
            ->record(fn (array $arguments) => RoadmapItem::visiblesPara(Auth::user())->findOrFail($arguments['tarea'] ?? null));
    }

    public function darTareaAction(): Action
    {
        return DarTareaAction::make();
    }

    public function quitarFiltros(): void
    {
        $this->reset('quienes', 'grupo', 'buscar');
        // Si no queda nada abierto, volver a «abiertas» dejaría la pantalla igual de vacía.
        $this->tareas = RoadmapItem::visiblesPara(Auth::user())->abiertas()->exists() ? 'abiertas' : 'todas';
    }

    protected function getViewData(): array
    {
        $equipo = new EquipoEnMarcha(Auth::user());

        return [
            'equipo' => $equipo,
            'grupos' => $equipo->buscar($this->quienes, $this->grupo, $this->tareas, $this->buscar),
            'cuentas' => $equipo->cuentas($this->grupo),
            'esAdmin' => Auth::user()->hasRole('admin'),
            'opciones' => [
                'Por estado' => collect(Estado::cases())->mapWithKeys(fn (Estado $estado) => [$estado->value => $estado->getLabel()]),
                'Por entrega' => collect(Plazo::cases())->mapWithKeys(fn (Plazo $plazo) => [$plazo->value => $plazo->getLabel()]),
            ],
        ];
    }
}
