<?php

namespace App\Filament\Resources\Proyectos\Pages;

use App\Filament\Resources\Proyectos\Pages\Concerns\ConDocumentacion;
use App\Filament\Resources\Proyectos\Pages\Concerns\ConTareas;
use App\Filament\Resources\Proyectos\ProyectoResource;
use App\Support\FilamentUrl;
use Filament\Actions\Action;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;

class VistaProyecto extends Page
{
    use ConDocumentacion;
    use ConTareas;
    use InteractsWithRecord;

    protected static string $resource = ProyectoResource::class;

    protected string $view = 'filament.resources.proyectos.pages.vista-proyecto';

    private const PESTANAS = [
        'resumen' => ['Resumen', 'heroicon-m-clipboard-document-list'],
        'tecnica' => ['Ficha técnica', 'heroicon-m-cpu-chip'],
        'documentacion' => ['Documentación', 'heroicon-m-book-open'],
        'roadmap' => ['Hoja de ruta', 'heroicon-m-map'],
    ];

    /** La pestaña abierta. Va en la dirección, para volver a ella o enviar el enlace. */
    #[Url(except: 'resumen')]
    public string $tab = 'resumen';

    #[Locked]
    public string $volverA = '';

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
        $this->volverA = FilamentUrl::volver(FilamentUrl::anterior(ProyectoResource::getUrl('index')));
    }

    protected function getViewData(): array
    {
        $puedeEditar = Auth::user()->can('update', $this->record);
        // La dirección la puede escribir cualquiera: lo que no exista abre el resumen.
        $pestana = array_key_exists($this->tab, self::PESTANAS) ? $this->tab : 'resumen';

        return [
            'pestanas' => self::PESTANAS,
            'pestana' => $pestana,
            'editar' => $puedeEditar ? $this->enlaceEditar($pestana) : null,
            'pendiente' => $puedeEditar && $pestana === 'resumen' ? $this->pendiente() : [],
        ];
    }

    private function enlaceEditar(string $pestana): string
    {
        return ProyectoResource::getUrl('edit', ['record' => $this->record, 'tab' => $pestana]);
    }

    /**
     * Lo que le falta a la ficha, con el sitio donde se rellena.
     *
     * @return array<string, string>
     */
    private function pendiente(): array
    {
        $proyecto = $this->record;

        return array_filter([
            'Descripción' => $proyecto->tiene_descripcion ? null : $this->enlaceEditar('resumen'),
            'Objetivo' => $proyecto->tiene_objetivo ? null : $this->enlaceEditar('resumen'),
            'Repositorio' => $proyecto->repositorio_url ? null : $this->enlaceEditar('resumen'),
            'Tecnologías' => $proyecto->tecnologias->isNotEmpty() ? null : $this->enlaceEditar('tecnica'),
            'Imágenes' => $proyecto->imagenes->isNotEmpty() ? null : $this->enlaceEditar('multimedia'),
            'README' => filled($proyecto->readme?->contenido) ? null : $this->urlDe(),
            'Tareas' => $proyecto->roadmapItems()->exists() ? null : ProyectoResource::hojaDeRuta($proyecto),
        ]);
    }

    public function getTitle(): string
    {
        return $this->record->nombre;
    }

    public function getBreadcrumb(): string
    {
        return 'Ficha';
    }

    protected function getHeaderActions(): array
    {
        return [

            Action::make('volver')

                ->label('Volver')

                ->icon('heroicon-o-arrow-left')
                ->url($this->volverA)

                ->color('gray'),

            Action::make('editar')

                ->label('Editar proyecto')

                ->authorize(fn () => Auth::user()->can('update', $this->record))

                ->icon('heroicon-o-pencil-square')

                ->url(fn () => $this->enlaceEditar($this->tab)),

        ];
    }
}
