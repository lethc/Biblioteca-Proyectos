<?php

namespace App\Filament\Resources\Proyectos\Schemas;

use App\Models\Proyecto;
use App\Models\Tecnologia;
use App\Models\User;
use Closure;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;

/**
 * Editar un proyecto en una sola hoja, con los mismos apartados que su ficha.
 * Lo que es opcional y está vacío se queda en un «+ Wiki» hasta que se pide: la página lleva
 * en «abiertos» qué campos se ven, y los que no se ven se guardan igual.
 */
class ProyectoEditForm
{
    /** Los enlaces de cada área, que se abren juntos. */
    private const AREAS = [
        'frontend' => ['frontend_repo_url', 'frontend_docs_url'],
        'backend' => ['backend_repo_url', 'backend_docs_url'],
        'database' => ['database_modelo_url', 'database_docs_url'],
        'infra' => ['infra_repo_url', 'infra_docs_url'],
    ];

    private const OPCIONALES = [
        'arquitectura_url', 'arquitectura_archivo', 'deploy_produccion', 'deploy_desarrollo', 'deploy_qa',
        'wiki_url', 'gantt_url', 'manual_tecnico', 'manual_usuario', 'video_url', 'video_local',
    ];

    public static function configure(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            self::apartado('resumen', 'Resumen', self::resumen()),
            self::apartado('equipo', fn (Proyecto $record) => self::tituloEquipo($record), self::equipo()),
            self::apartado('tecnica', 'Ficha técnica', self::tecnica()),
            self::apartado('documentacion', 'Documentación', self::documentacion()),
            self::apartado('multimedia', 'Imágenes y video', self::multimedia()),
        ]);
    }

    /**
     * Qué se ve al entrar: lo opcional que ya tiene algo.
     *
     * @return array<string, bool>
     */
    public static function abiertos(Proyecto $proyecto): array
    {
        $lleno = fn (string $campo) => filled($proyecto->{$campo});

        return [
            ...collect(self::OPCIONALES)->mapWithKeys(fn (string $campo) => [$campo => $lleno($campo)])->all(),
            ...collect(self::AREAS)->map(fn (array $enlaces) => collect($enlaces)->contains($lleno))->all(),
        ];
    }

    /** A los miembros no se les enseña el equipo, porque no lo pueden cambiar. */
    public static function tituloEquipo(Proyecto $proyecto): string
    {
        return Auth::user()->can('gestionarEquipo', $proyecto) ? 'Equipo y fechas' : 'Estado y fechas';
    }

    private static function apartado(string $clave, string|Closure $nombre, array $campos): Section
    {
        return Section::make($nombre)
            ->id($clave)
            ->contained(false)
            ->inlineLabel()
            ->schema($campos);
    }

    private static function resumen(): array
    {
        return [
            TextInput::make('nombre')
                ->label('Nombre')
                ->required()
                ->placeholder('Sistema de gestión de biblioteca'),

            Textarea::make('descripcion')
                ->label('Descripción corta')
                ->helperText('Es lo que se lee en la galería.')
                ->placeholder('Plataforma para administrar préstamos y devoluciones'),

            Select::make('categoria_id')
                ->label('Categoría')
                ->relationship('categoria', 'nombre')
                ->placeholder('Sin categoría')
                ->searchable()
                ->preload(),

            self::texto('objetivo', 'Objetivo', 'Qué problema resuelve y para quién'),

            self::enlace('repositorio_url', 'Repositorio', 'https://github.com/devioz/biblioteca'),
        ];
    }

    private static function equipo(): array
    {
        [$estado, $inicio, $entrega] = ProyectoForm::planificacion();
        $gestiona = fn (Proyecto $record) => Auth::user()->can('gestionarEquipo', $record);

        return [
            Select::make('user_id')
                ->label('Responsable')
                // Quien lo es ahora sigue en la lista, aunque sea un administrador.
                ->options(fn (Proyecto $record) => User::practicantes()
                    ->orWhere('id', $record->user_id)
                    ->pluck('name', 'id'))
                ->searchable()
                ->required()
                ->visible($gestiona),

            ProyectoForm::miembros()->live()->visible($gestiona),

            $estado,
            $inicio,
            $entrega,
        ];
    }

    private static function tecnica(): array
    {
        return [
            self::texto('arquitectura_descripcion', 'Arquitectura', 'Frontend → API Laravel → PostgreSQL'),

            ...self::opcionales(null, [
                self::enlace('arquitectura_url', 'Enlace al diagrama', 'https://app.diagrams.net/...'),
                self::archivo('arquitectura_archivo', 'Documento', 'proyectos/arquitectura'),
            ]),

            Group::make([
                self::cabeceraDeAreas(),
                self::area('frontend', 'Frontend', 'frontend_tecnologias', 'Repositorio', 'https://github.com/...'),
                self::area('backend', 'Backend', 'backend_tecnologias', 'Repositorio', 'https://github.com/...'),
                self::area('database', 'Base de datos', 'database_tecnologias', 'Modelo entidad-relación', 'https://dbdiagram.io/d/biblioteca'),
                self::area('infra', 'Infraestructura', 'infraestructura_tecnologias', 'Repositorio', 'https://github.com/...'),
            ])->extraAttributes(['class' => 'areas']),

            ...self::opcionales('Despliegue', [
                self::enlace('deploy_produccion', 'Producción', 'https://biblioteca.devioz.com'),
                self::enlace('deploy_desarrollo', 'Desarrollo', 'https://dev-biblioteca.devioz.com'),
                self::enlace('deploy_qa', 'Pruebas (QA)', 'https://qa-biblioteca.devioz.com'),
            ]),
        ];
    }

    private static function documentacion(): array
    {
        return [
            ...self::opcionales('Enlaces y manuales', [
                self::enlace('wiki_url', 'Wiki', 'https://wiki.devioz.com/biblioteca'),
                self::enlace('gantt_url', 'Gantt externo', 'https://app.clickup.com/...')
                    ->helperText('Solo si el plan se lleva en otra herramienta, como ClickUp o Jira.'),
                self::archivo('manual_tecnico', 'Manual técnico', 'proyectos/manuales'),
                self::archivo('manual_usuario', 'Manual de usuario', 'proyectos/manuales'),
            ]),

            View::make('filament.resources.proyectos.edicion.nota-documentacion'),
        ];
    }

    private static function multimedia(): array
    {
        return [
            self::archivo('imagenes', 'Imágenes', 'proyectos/imagenes')
                ->hiddenLabel()
                ->inlineLabel(false)
                ->helperText('La primera es la principal. Arrástralas para cambiar el orden.')
                ->image()
                ->imageEditor()
                ->multiple()
                ->reorderable()
                ->appendFiles()
                ->panelLayout('grid')
                ->itemPanelAspectRatio('0.66')
                ->downloadable(false)
                ->openable(false)
                ->extraAttributes(['class' => 'imagenes'])
                ->preventFilePathTampering(allowFilePathUsing: fn (string $file, Proyecto $record) => $record
                    ->imagenes()->where('ruta', $file)->exists()),

            ...self::opcionales('Video', [
                self::enlace('video_url', 'Video de YouTube', 'https://youtube.com/watch?v=abc123'),
                self::archivo('video_local', 'Archivo de video', 'proyectos/videos'),
            ]),
        ];
    }

    /**
     * Los campos que ya se usan y, debajo, un botón para pedir cada uno de los demás.
     *
     * @param  array<int, Field>  $campos
     * @return array<int, Component>
     */
    private static function opcionales(?string $rotulo, array $campos): array
    {
        return [
            ...array_map(fn (Field $campo) => $campo->visibleJs("abiertos.{$campo->getName()}"), $campos),

            View::make('filament.resources.proyectos.edicion.anadir')->viewData([
                'rotulo' => $rotulo,
                'campos' => collect($campos)->mapWithKeys(fn (Field $campo) => [$campo->getName() => $campo->getLabel()])->all(),
            ]),
        ];
    }

    private static function cabeceraDeAreas(): Grid
    {
        return Grid::make(['lg' => 12])
            ->extraAttributes(['class' => 'cabecera'])
            ->schema([
                Text::make('Área')->columnSpan(['lg' => 2]),
                Text::make('Tecnologías')->columnSpan(self::anchoDeTecnologias()),
                Text::make('Responsable')->columnSpan(['lg' => 3])->hidden(self::sinReparto()),
            ]);
    }

    private static function area(string $clave, string $nombre, string $tecnologias, string $principal, string $ejemplo): Grid
    {
        $responsable = "{$clave}_responsable_id";
        [$repositorio, $documentacion] = self::AREAS[$clave];

        return Grid::make(['lg' => 12])
            ->extraAttributes(['class' => 'area'])
            ->schema([
                Text::make($nombre)->columnSpan(['lg' => 2])->extraAttributes(['class' => 'nombre']),

                Select::make($tecnologias)
                    ->label("Tecnologías de {$nombre}")
                    ->hiddenLabel()
                    ->inlineLabel(false)
                    ->placeholder('Añadir tecnologías')
                    ->options(fn () => Tecnologia::orderBy('nombre')->pluck('nombre', 'id'))
                    ->multiple()
                    ->searchable()
                    ->preload()
                    ->columnSpan(self::anchoDeTecnologias()),

                Select::make($responsable)
                    ->label("Responsable de {$nombre}")
                    ->hiddenLabel()
                    ->inlineLabel(false)
                    ->placeholder('Sin responsable')
                    ->options(fn (Proyecto $record) => User::practicantes()
                        ->orWhere('id', $record->{$responsable})
                        ->pluck('name', 'id'))
                    ->hidden(self::sinReparto())
                    ->searchable()
                    ->preload()
                    ->columnSpan(['lg' => 3]),

                View::make('filament.resources.proyectos.edicion.anadir')
                    ->viewData(['rotulo' => null, 'campos' => [$clave => 'Enlaces'], 'foco' => $repositorio, 'de' => "de {$nombre}"])
                    ->columnSpan(['lg' => 2]),

                Grid::make(['sm' => 2])
                    ->schema([
                        self::enlace($repositorio, $principal, $ejemplo)->inlineLabel(false),
                        self::enlace($documentacion, 'Documentación', 'https://wiki.devioz.com/...')->inlineLabel(false),
                    ])
                    ->visibleJs("abiertos.{$clave}")
                    ->columnStart(['lg' => 3])
                    ->columnSpan(['lg' => 10]),
            ]);
    }

    /** Quien trabaja solo no tiene con quién repartirse las áreas. */
    private static function sinReparto(): Closure
    {
        return fn (Get $get, Proyecto $record) => blank($get('miembros')) && $record->isIndividual();
    }

    private static function anchoDeTecnologias(): Closure
    {
        return fn (Get $get, Proyecto $record) => ['lg' => self::sinReparto()($get, $record) ? 8 : 5];
    }

    private static function texto(string $campo, string $nombre, string $ejemplo): RichEditor
    {
        return RichEditor::make($campo)
            ->label($nombre)
            ->placeholder($ejemplo)
            ->toolbarButtons(['bold', 'italic', 'h2', 'bulletList', 'orderedList', 'link']);
    }

    private static function enlace(string $campo, string $nombre, string $ejemplo): TextInput
    {
        return TextInput::make($campo)
            ->label($nombre)
            ->url()
            ->placeholder($ejemplo);
    }

    private static function archivo(string $campo, string $nombre, string $carpeta): FileUpload
    {
        return FileUpload::make($campo)
            ->label($nombre)
            ->disk('archivos')
            ->directory($carpeta)
            ->preventFilePathTampering()
            ->downloadable()
            ->openable();
    }
}
