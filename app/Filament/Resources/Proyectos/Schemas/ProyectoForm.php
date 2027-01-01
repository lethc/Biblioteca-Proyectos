<?php

namespace App\Filament\Resources\Proyectos\Schemas;

use App\Enums\Estado;
use App\Filament\Resources\Proyectos\ProyectoResource;
use App\Models\Categoria;
use App\Models\Proyecto;
use App\Models\RoadmapItem;
use App\Models\User;
use App\Support\Fecha;
use Carbon\CarbonImmutable;
use Closure;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

/**
 * Lo justo para empezar un proyecto. El resto de la ficha se completa al editarlo.
 */
class ProyectoForm
{
    /** Con más categorías que estas, una lista se lee mejor que los botones. */
    private const CATEGORIAS_A_LA_VISTA = 8;

    private const PLAZOS = [
        'dos-semanas' => '2 semanas',
        'un-mes' => '1 mes',
        'tres-meses' => '3 meses',
        'otro' => 'Otra fecha',
        'ninguno' => 'Aún no lo sé',
    ];

    public static function configure(Schema $schema): Schema
    {
        return $schema->columns(1)->inlineLabel()->components([
            TextInput::make('nombre')
                ->label('Nombre')
                ->placeholder('Sistema de gestión de biblioteca')
                ->autofocus()
                ->maxLength(255)
                ->required()
                ->live(debounce: 600)
                ->helperText(fn (?string $state) => self::avisoDeRepetido($state))
                ->extraFieldWrapperAttributes(['class' => 'nombre-del-proyecto']),

            Textarea::make('descripcion')
                ->label('Descripción corta')
                ->helperText('Es lo que se lee en la galería.')
                ->placeholder('Plataforma para administrar préstamos y devoluciones')
                ->rows(2),

            self::categoria(),

            Select::make('user_id')
                ->label('Responsable')
                ->options(fn () => User::practicantes()->orderBy('name')->pluck('name', 'id'))
                ->searchable()
                ->required()
                ->live()
                // Sus compañeros de grupo son otros.
                ->afterStateUpdated(fn (Set $set) => $set('companeros', []))
                ->visible(fn () => Auth::user()->hasRole('admin')),

            ToggleButtons::make('companeros')
                ->label('¿Con quién?')
                ->helperText(fn () => Auth::user()->hasRole('admin')
                    ? 'Son las personas de su grupo. Si no marcas a nadie, trabaja por su cuenta.'
                    : 'Son las personas de tu grupo. Si no marcas a nadie, el proyecto es solo tuyo.')
                ->options(fn (Get $get) => self::companeros($get)->mapWithKeys(fn (User $persona) => [
                    $persona->id => new HtmlString(Blade::render(
                        '<x-foto-persona :user="$persona" class="foto" />{{ $persona->name }}', ['persona' => $persona],
                    )),
                ]))
                ->multiple()
                ->inline()
                ->visible(fn (Get $get) => self::companeros($get)->isNotEmpty()),

            self::miembros(salvo: fn (Get $get) => self::companeros($get)->modelKeys())
                ->label(fn (Get $get) => self::companeros($get)->isEmpty() ? '¿Con quién?' : 'Otras personas')
                ->helperText(fn (Get $get) => self::companeros($get)->isEmpty()
                    ? 'Pueden editar el proyecto y sus tareas. Déjalo vacío si trabaja una sola persona.'
                    : 'También pueden editar el proyecto y sus tareas.')
                ->visibleJs(fn (Get $get) => self::companeros($get)->isEmpty() ? 'true' : 'abiertos.miembros'),

            View::make('filament.resources.proyectos.edicion.anadir')
                ->viewData(['campos' => ['miembros' => 'Otra persona']])
                ->visible(fn (Get $get) => self::companeros($get)->isNotEmpty()),

            ToggleButtons::make('plazo')
                ->label('¿Para cuándo?')
                ->helperText(function (?string $state) {
                    [$inicio, $entrega] = self::fechasDelPlazo($state);

                    return $entrega ? 'Del '.Fecha::larga($inicio).' al '.Fecha::larga($entrega).'.' : null;
                })
                ->options(self::PLAZOS)
                ->default('ninguno')
                ->required()
                ->markAsRequired(false)
                ->inline()
                ->live(),

            DatePicker::make('fecha_inicio')
                ->label('Inicio')
                ->default(fn () => RoadmapItem::hoy())
                ->visible(fn (Get $get) => $get('plazo') === 'otro'),

            DatePicker::make('fecha_fin')
                ->label('Entrega')
                ->afterOrEqual('fecha_inicio')
                ->required()
                ->visible(fn (Get $get) => $get('plazo') === 'otro'),
        ]);
    }

    /**
     * Desde hoy hasta la entrega. Sin plazo, o con una fecha a mano, no hay nada que calcular.
     *
     * @return array{?CarbonImmutable, ?CarbonImmutable}
     */
    public static function fechasDelPlazo(?string $plazo): array
    {
        $hoy = CarbonImmutable::parse(RoadmapItem::hoy());

        $entrega = match ($plazo) {
            'dos-semanas' => $hoy->addWeeks(2),
            'un-mes' => $hoy->addMonthNoOverflow(),
            'tres-meses' => $hoy->addMonthsNoOverflow(3),
            default => null,
        };

        return [$entrega ? $hoy : null, $entrega];
    }

    private static function categoria(): Select|ToggleButtons
    {
        $categorias = Categoria::orderBy('nombre')->pluck('nombre', 'id');

        $campo = $categorias->count() > self::CATEGORIAS_A_LA_VISTA
            ? Select::make('categoria_id')->placeholder('Sin categoría')->searchable()
            : ToggleButtons::make('categoria_id')->inline();

        return $campo
            ->label('Categoría')
            ->options($categorias)
            ->hidden($categorias->isEmpty());
    }

    /**
     * Las personas del grupo de quien lleva el proyecto.
     *
     * @return Collection<int, User>
     */
    private static function companeros(Get $get): Collection
    {
        $responsable = Auth::user()->hasRole('admin') ? User::find($get('user_id')) : Auth::user();

        return $responsable?->grupo_id
            ? User::practicantes()
                ->where('grupo_id', $responsable->grupo_id)
                ->whereKeyNot($responsable->id)
                ->orderBy('name')
                ->get()
            : new Collection;
    }

    /** Dos proyectos pueden llamarse igual, pero casi siempre es que alguien ya lo había creado. */
    private static function avisoDeRepetido(?string $nombre): ?HtmlString
    {
        $clave = Str::slug($nombre ?? '');
        $id = $clave === '' ? null : Proyecto::pluck('nombre', 'id')->search(fn (string $otro) => Str::slug($otro) === $clave);

        if (! $id) {
            return null;
        }

        $proyecto = Proyecto::with('usuario')->find($id);

        return new HtmlString(Blade::render(
            '<span role="status">Ya existe «{{ $nombre }}»{{ $de }}. <a href="{{ $enlace }}" target="_blank">Ver ese proyecto</a></span>',
            [
                'nombre' => $proyecto->nombre,
                'de' => $proyecto->usuario ? ", de {$proyecto->usuario->name}" : '',
                'enlace' => ProyectoResource::getUrl('vista', ['record' => $proyecto]),
            ],
        ));
    }

    /** @param  ?Closure  $salvo  Personas que ya se pueden elegir en otro sitio. */
    public static function miembros(?Closure $salvo = null): Select
    {
        return Select::make('miembros')
            ->label('Miembros')
            ->helperText('Pueden editar el proyecto y sus tareas. Déjalo vacío si trabaja una sola persona.')
            ->relationship(
                name: 'miembros',
                titleAttribute: 'name',
                modifyQueryUsing: fn ($query, ?Proyecto $record, Select $component) => $query
                    ->where(fn ($query) => $query
                        ->practicantes()
                        // Quien ya es miembro sigue en la lista aunque haya perdido el acceso.
                        ->orWhereIn('users.id', $record?->miembros()->select('users.id') ?? []))
                    ->whereKeyNot(Auth::id())
                    ->whereNotIn('users.id', $salvo ? $component->evaluate($salvo) : [])
                    ->orderBy('name'),
            )
            ->multiple()
            ->searchable()
            ->preload();
    }

    public static function planificacion(): array
    {
        return [
            Select::make('estado')
                ->label('Estado')
                ->options(Estado::class)
                ->default(Estado::Pendiente)
                ->selectablePlaceholder(false)
                ->required()
                ->columnSpanFull(),

            DatePicker::make('fecha_inicio')
                ->label('Inicio'),

            DatePicker::make('fecha_fin')
                ->label('Entrega')
                ->afterOrEqual('fecha_inicio'),
        ];
    }
}
