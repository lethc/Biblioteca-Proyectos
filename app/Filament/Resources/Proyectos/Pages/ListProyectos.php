<?php

namespace App\Filament\Resources\Proyectos\Pages;

use App\Enums\Estado;
use App\Filament\Resources\Proyectos\ProyectoResource;
use App\Models\Categoria;
use App\Models\Grupo;
use App\Models\Proyecto;
use App\Models\Tecnologia;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\Page;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Session;
use Livewire\Attributes\Url;

/**
 * Todos los proyectos según cómo van: lo que está en marcha, lo que espera y lo que ya se cerró.
 */
class ListProyectos extends Page
{
    /** Cuántos salen de cada apartado antes de pedir más. */
    public const A_LA_VISTA = 12;

    /** El valor del filtro para los proyectos que no tienen categoría. */
    public const SIN_CATEGORIA = 'ninguna';

    protected static string $resource = ProyectoResource::class;

    protected static ?string $title = 'Proyectos';

    protected string $view = 'filament.resources.proyectos.pages.proyectos';

    /** Se recuerda mientras dure la sesión. */
    #[Session]
    public string $vista = 'galeria';

    /** «mios» o «todos». El administrador no participa en proyectos: ve siempre todos. */
    #[Url(as: 'cuales', except: 'mios')]
    public string $cuales = 'mios';

    #[Url(except: '')]
    public string $buscar = '';

    /** @var array<int, string> */
    #[Url(as: 'categoria', except: [])]
    public array $categorias = [];

    /** @var array<int, string> */
    #[Url(as: 'tecnologia', except: [])]
    public array $tecnologias = [];

    /** @var array<int, string> */
    #[Url(as: 'grupo', except: [])]
    public array $grupos = [];

    /** @var array<string, int> Cuántos se han pedido ya de cada apartado. */
    public array $pedidos = [];

    public function mount(): void
    {
        // Vienen de la dirección, donde cualquiera puede escribir otra cosa.
        foreach (['categorias', 'tecnologias', 'grupos'] as $filtro) {
            $this->{$filtro} = array_values(array_filter($this->{$filtro}, is_scalar(...)));
        }
    }

    public function getBreadcrumbs(): array
    {
        return [];
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }

    public function updated(string $propiedad): void
    {
        if ($propiedad !== 'pedidos') {
            $this->reset('pedidos');
        }
    }

    public function enGaleria(): bool
    {
        return $this->vista !== 'lista';
    }

    public function cambiarVista(): void
    {
        $this->vista = $this->enGaleria() ? 'lista' : 'galeria';
    }

    public function verMas(string $apartado): void
    {
        $this->pedidos[$apartado] = $this->caben($apartado) + self::A_LA_VISTA;
    }

    public function quitarFiltros(): void
    {
        $this->reset('buscar', 'categorias', 'tecnologias', 'grupos', 'pedidos');
    }

    private function caben(string $apartado): int
    {
        return $this->pedidos[$apartado] ?? self::A_LA_VISTA;
    }

    private function soloMios(): bool
    {
        return $this->cuales !== 'todos' && ! Auth::user()->hasRole('admin');
    }

    private function hayFiltros(): bool
    {
        return trim($this->buscar) !== '' || $this->categorias || $this->tecnologias || $this->grupos;
    }

    private function consulta(): Builder
    {
        $categorias = array_diff($this->categorias, [self::SIN_CATEGORIA]);

        return Proyecto::query()
            ->when($this->soloMios(), fn (Builder $query) => $query->dondeParticipa(Auth::user()))
            ->buscar($this->buscar)
            ->when($this->categorias, fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->whereIn('categoria_id', $categorias)
                ->when($categorias !== $this->categorias, fn (Builder $query) => $query->orWhereNull('categoria_id'))))
            ->when($this->tecnologias, fn (Builder $query, array $ids) => $query
                ->whereHas('tecnologias', fn (Builder $query) => $query->whereKey($ids)))
            ->when($this->grupos, fn (Builder $query, array $ids) => $query->deGrupo($ids));
    }

    /**
     * @return Collection<string, array{titulo: string, total: int, proyectos: Collection<int, Proyecto>}>
     */
    private function apartados(): Collection
    {
        return collect([
            'marcha' => ['En marcha', [Estado::EnProgreso], 'asc'],
            'espera' => ['Sin empezar o en pausa', [Estado::Pendiente, Estado::Pausado], 'asc'],
            'cerrados' => ['Terminados y cancelados', [Estado::Completado, Estado::Cancelado], 'desc'],
        ])
            ->map(function (array $apartado, string $clave): array {
                [$titulo, $estados, $orden] = $apartado;
                $consulta = $this->consulta()->whereIn('estado', $estados);

                return [
                    'titulo' => $titulo,
                    'total' => $consulta->count(),
                    'proyectos' => $consulta
                        ->with(['categoria', 'usuario', 'miembros', 'imagenes', 'tecnologias', 'roadmapItems:id,proyecto_id,estado,progreso,fecha_fin'])
                        // Primero lo que antes se entrega, y lo que no tiene fecha al final.
                        ->orderByRaw('fecha_fin is null')
                        ->orderBy('fecha_fin', $orden)
                        ->latest('id')
                        ->limit($this->caben($clave))
                        ->get(),
                ];
            })
            ->filter(fn (array $apartado) => $apartado['total'] > 0);
    }

    /** @return array<string, array{nombre: string, opciones: Collection<int|string, array{nombre: string, color: ?string}>}> */
    private function filtros(): array
    {
        $opcion = fn ($modelo) => [$modelo->id => ['nombre' => $modelo->nombre, 'color' => $modelo->color]];

        return [
            'categorias' => [
                'nombre' => 'Categoría',
                'opciones' => Categoria::porNombre()->mapWithKeys($opcion)
                    ->put(self::SIN_CATEGORIA, ['nombre' => 'Sin categoría', 'color' => null]),
            ],
            'tecnologias' => [
                'nombre' => 'Tecnología',
                'opciones' => Tecnologia::whereHas('proyectos')->orderBy('nombre')->get()->mapWithKeys($opcion),
            ],
            'grupos' => [
                'nombre' => 'Grupo',
                'opciones' => Grupo::orderBy('nombre')->get()->mapWithKeys($opcion),
            ],
        ];
    }

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        $apartados = $this->apartados();

        return [
            'apartados' => $apartados,
            'filtros' => $this->filtros(),
            'hayFiltros' => $this->hayFiltros(),
            'soloMios' => $this->soloMios(),
            'conPestanas' => ! Auth::user()->hasRole('admin'),
        ];
    }
}
