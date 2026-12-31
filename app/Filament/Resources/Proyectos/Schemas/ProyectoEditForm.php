<?php

namespace App\Filament\Resources\Proyectos\Schemas;

use App\Enums\Estado;
use App\Models\Proyecto;
use App\Models\Tecnologia;
use App\Models\User;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\HtmlString;

class ProyectoEditForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([

                Tabs::make('Proyecto')

                    ->tabs([

                        Tab::make('Proyecto')
                            ->schema([

                                Grid::make([
                                    'lg' => 2,
                                ])
                                    ->schema([

                                        Section::make('Información General')

                                            ->schema([

                                                TextInput::make('nombre')
                                                    ->required()
                                                    ->placeholder('Sistema de Gestión de Biblioteca'),

                                                Select::make('categoria_id')
                                                    ->label('Categoría')
                                                    ->relationship('categoria', 'nombre')
                                                    ->placeholder('Sin categoría')
                                                    ->searchable()
                                                    ->preload(),

                                                Textarea::make('descripcion')
                                                    ->placeholder(
                                                        'Plataforma para administrar préstamos y devoluciones'
                                                    ),

                                                RichEditor::make('objetivo')
                                                    ->placeholder(
                                                        'Plataforma para administrar préstamos y devoluciones'
                                                    ),

                                                TextInput::make('repositorio_url')
                                                    ->url()
                                                    ->placeholder(
                                                        'https://github.com/devioz/biblioteca'
                                                    ),

                                            ]),

                                        Grid::make(1)

                                            ->schema([

                                                Section::make('Equipo')

                                                    ->hidden(
                                                        fn ($get, Proyecto $record) => $get('tipo') === 'individual'
                                                            || ! Auth::user()->can('gestionarEquipo', $record)
                                                    )
                                                    ->schema([
                                                        Grid::make(2)
                                                            ->schema([

                                                                Select::make('tipo')
                                                                    ->options([
                                                                        'individual' => 'Individual',
                                                                        'grupal' => 'Grupal',
                                                                    ])
                                                                    ->required()
                                                                    ->live()
                                                                    ->disabled(),

                                                                Grid::make(1)
                                                                    ->schema([

                                                                        Select::make('user_id')

                                                                            ->label('Responsable')

                                                                            ->options(
                                                                                User::role('practicante')
                                                                                    ->pluck('name', 'id')
                                                                            )

                                                                            ->searchable()
                                                                            ->preload(),

                                                                        Select::make('miembros')
                                                                            ->relationship(
                                                                                name: 'miembros',
                                                                                titleAttribute: 'name',
                                                                                modifyQueryUsing: fn ($query) => $query->role('practicante')
                                                                            )

                                                                            ->multiple()

                                                                            ->searchable()
                                                                            ->preload(),

                                                                    ]),

                                                            ]),

                                                    ]),
                                                Section::make('Organización')

                                                    ->schema([

                                                        Select::make('estado')

                                                            ->options(Estado::class)
                                                            ->selectablePlaceholder(false)
                                                            ->required(),

                                                        DatePicker::make('fecha_inicio'),

                                                        DatePicker::make('fecha_fin'),

                                                    ])

                                                    ->columns(2),

                                            ]),

                                    ]),

                            ]),

                        Tab::make('Arquitectura')

                            ->schema([

                                Grid::make([
                                    'lg' => 2,
                                ])

                                    ->schema([

                                        Section::make('Arquitectura')

                                            ->schema([

                                                TextInput::make('arquitectura_url')
                                                    ->label('URL del diagrama')
                                                    ->url()
                                                    ->placeholder(
                                                        'https://app.diagrams.net/...'
                                                    ),

                                                FileUpload::make('arquitectura_archivo')

                                                    ->label('Documento de arquitectura')

                                                    ->disk('archivos')

                                                    ->directory('proyectos/arquitectura')

                                                    ->downloadable()

                                                    ->openable(),

                                                RichEditor::make('arquitectura_descripcion')

                                                    ->label('Descripción técnica')

                                                    ->columnSpanFull()
                                                    ->placeholder(
                                                        'Frontend → API Laravel → PostgreSQL'
                                                    ),

                                            ]),

                                    ]),

                            ]),

                        Tab::make('Desarrollo')

                            ->schema([

                                Grid::make([
                                    'lg' => 2,
                                ])

                                    ->schema([

                                        Section::make('Frontend')

                                            ->schema([

                                                Select::make('frontend_responsable_id')

                                                    ->label('Responsable')

                                                    ->options(
                                                        User::role('practicante')
                                                            ->pluck('name', 'id')
                                                    )
                                                    ->hidden(
                                                        fn ($get) => $get('tipo') === 'individual'
                                                    )
                                                    ->searchable()
                                                    ->preload(),

                                                TextInput::make('frontend_repo_url')

                                                    ->label('Repositorio')
                                                    ->url()
                                                    ->placeholder('https://github.com/...'),

                                                TextInput::make('frontend_docs_url')

                                                    ->label('Documentación')
                                                    ->url()
                                                    ->placeholder('https://wiki.devioz.com/...'),

                                                Select::make('frontend_tecnologias')
                                                    ->label('Tecnologías Frontend')
                                                    ->options(
                                                        Tecnologia::orderBy('nombre')
                                                            ->pluck('nombre', 'id')
                                                    )
                                                    ->multiple()
                                                    ->searchable()
                                                    ->preload(),
                                            ]),

                                        Section::make('Backend')

                                            ->schema([

                                                Select::make('backend_responsable_id')

                                                    ->label('Responsable')
                                                    ->options(
                                                        User::role('practicante')
                                                            ->pluck('name', 'id')
                                                    )
                                                    ->hidden(
                                                        fn ($get) => $get('tipo') === 'individual'
                                                    )
                                                    ->searchable()
                                                    ->preload(),

                                                TextInput::make('backend_repo_url')

                                                    ->label('Repositorio')
                                                    ->url()
                                                    ->placeholder('https://github.com/...'),

                                                TextInput::make('backend_docs_url')

                                                    ->label('Documentación')
                                                    ->url()
                                                    ->placeholder('https://wiki.devioz.com/...'),

                                                Select::make('backend_tecnologias')
                                                    ->label('Tecnologías Backend')
                                                    ->options(
                                                        Tecnologia::orderBy('nombre')
                                                            ->pluck('nombre', 'id')
                                                    )
                                                    ->multiple()
                                                    ->searchable()
                                                    ->preload(),

                                            ]),

                                    ]),

                            ]),

                        Tab::make('Database')

                            ->schema([

                                Grid::make([
                                    'lg' => 2,
                                ])
                                    ->schema([

                                        Section::make('Base de Datos')
                                            ->schema([
                                                TextInput::make('database_modelo_url')
                                                    ->label('Modelo Entidad Relación')
                                                    ->url()
                                                    ->placeholder('https://dbdiagram.io/d/biblioteca'),

                                                TextInput::make('database_docs_url')
                                                    ->label('Documentación Base de Datos')
                                                    ->url()
                                                    ->placeholder(
                                                        'https://confluence.devioz.com/database/biblioteca'
                                                    ),

                                                Select::make('database_tecnologias')
                                                    ->label('Tecnologías Backend')
                                                    ->options(
                                                        Tecnologia::orderBy('nombre')
                                                            ->pluck('nombre', 'id')
                                                    )
                                                    ->multiple()
                                                    ->searchable()
                                                    ->preload(),

                                                Select::make('database_responsable_id')

                                                    ->label('Responsable')
                                                    ->options(
                                                        User::role('practicante')
                                                            ->pluck('name', 'id')
                                                    )
                                                    ->hidden(
                                                        fn ($get) => $get('tipo') === 'individual'
                                                    )
                                                    ->searchable()
                                                    ->preload(),

                                            ]),
                                    ]),

                            ]),

                        Tab::make('Infraestructura')

                            ->schema([

                                Grid::make([
                                    'lg' => 2,
                                ])

                                    ->schema([

                                        Section::make('Infraestructura')

                                            ->schema([

                                                TextInput::make('infra_repo_url')
                                                    ->label('Repositorio Infraestructura')
                                                    ->url()
                                                    ->placeholder(
                                                        'https://github.com/devioz/biblioteca-infra'
                                                    ),

                                                TextInput::make('infra_docs_url')
                                                    ->label('Documentación Infraestructura')
                                                    ->url()
                                                    ->placeholder(
                                                        'https://wiki.devioz.com/devops/biblioteca'
                                                    ),

                                                Select::make('infraestructura_tecnologias')
                                                    ->label('Tecnologías Infraestructura')
                                                    ->options(
                                                        Tecnologia::orderBy('nombre')
                                                            ->pluck('nombre', 'id')
                                                    )
                                                    ->multiple()
                                                    ->searchable()
                                                    ->preload(),

                                                Select::make('infra_responsable_id')

                                                    ->label('Responsable')
                                                    ->options(
                                                        User::role('practicante')
                                                            ->pluck('name', 'id')
                                                    )
                                                    ->hidden(
                                                        fn ($get) => $get('tipo') === 'individual'
                                                    )
                                                    ->searchable()
                                                    ->preload(),
                                            ]),

                                    ]),

                            ]),

                        Tab::make('Despliegue')

                            ->schema([

                                Grid::make([
                                    'lg' => 2,
                                ])

                                    ->schema([
                                        Section::make('Despliegue')
                                            ->schema([
                                                TextInput::make('deploy_produccion')
                                                    ->label('URL Producción')
                                                    ->url()
                                                    ->placeholder(
                                                        'https://biblioteca.devioz.com'
                                                    ),

                                                TextInput::make('deploy_desarrollo')
                                                    ->label('URL Desarrollo')
                                                    ->url()
                                                    ->placeholder(
                                                        'https://dev-biblioteca.devioz.com'
                                                    ),

                                                TextInput::make('deploy_qa')
                                                    ->label('URL QA')
                                                    ->url()
                                                    ->placeholder(
                                                        'https://qa-biblioteca.devioz.com'
                                                    ),
                                            ]),

                                    ]),

                            ]),

                        Tab::make('Documentación')

                            ->schema([

                                Grid::make([
                                    'lg' => 2,
                                ])

                                    ->schema([
                                        Section::make('Documentación')
                                            ->schema([
                                                TextInput::make('wiki_url')
                                                    ->label('Wiki del proyecto')
                                                    ->url()
                                                    ->placeholder(
                                                        'https://wiki.devioz.com/biblioteca'
                                                    ),

                                                FileUpload::make('manual_tecnico')
                                                    ->label('Manual técnico')
                                                    ->disk('archivos')
                                                    ->directory('proyectos/manuales')
                                                    ->downloadable()
                                                    ->openable(),

                                                FileUpload::make('manual_usuario')
                                                    ->label('Manual usuario')
                                                    ->disk('archivos')
                                                    ->directory('proyectos/manuales')
                                                    ->downloadable()
                                                    ->openable(),
                                            ]),

                                        Section::make('Multimedia')
                                            ->schema([
                                                TextInput::make('video_url')
                                                    ->label('Video YouTube')
                                                    ->url()
                                                    ->placeholder(
                                                        'https://youtube.com/watch?v=abc123'
                                                    ),

                                                FileUpload::make('video_local')
                                                    ->label('Video local')
                                                    ->disk('archivos')
                                                    ->directory('proyectos/videos')
                                                    ->downloadable()
                                                    ->openable(),
                                            ]),

                                    ]),

                            ]),

                        Tab::make('Galería')

                            ->schema([
                                Section::make('Banner principal')
                                    ->description(
                                        'La primera imagen de la lista será utilizada como banner principal.'
                                    )
                                    ->schema([
                                        Placeholder::make('banner_preview')
                                            ->label('Vista previa')
                                            ->content(function ($record) {

                                                $imagen = $record
                                                    ->imagenes()
                                                    ->orderBy('orden')
                                                    ->first();

                                                if (! $imagen) {
                                                    return new HtmlString(
                                                        '<span class="text-gray-500">No hay imágenes cargadas.</span>'
                                                    );
                                                }

                                                return new HtmlString(
                                                    '
                                                    <img
                                                        src="'.e(route('archivos.ver', $imagen->ruta)).'"
                                                        style="
                                                            max-height:220px;
                                                            width:100%;
                                                            object-fit:cover;
                                                            border-radius:12px;
                                                        "
                                                    >
                                                    '
                                                );
                                            }),

                                        Placeholder::make('banner_info')
                                            ->label('Información')
                                            ->content(
                                                '⭐ Arrastra cualquier imagen a la primera posición para convertirla en banner principal.'
                                            ),
                                    ]),

                                Repeater::make('imagenes')
                                    ->relationship()
                                    ->orderColumn('orden')
                                    ->grid(4)
                                    ->label('Imágenes del proyecto')
                                    ->schema([
                                        FileUpload::make('ruta')
                                            ->image()
                                            ->imageEditor()
                                            ->disk('archivos')
                                            ->directory('proyectos/imagenes')
                                            ->required(),
                                    ])
                                    ->reorderable()
                                    // ->collapsible()
                                    // ->itemLabel(fn (array $state): ?string => 'Imagen #'.(($state['orden'] ?? 0) + 1)
                                    // )
                                    ->addActionLabel('📷 Agregar imagen'),

                            ]),

                        Tab::make('Gantt')
                            ->schema([

                                Section::make('Planificación')

                                    ->schema([

                                        TextInput::make('gantt_url')
                                            ->label('Gantt Externo')
                                            ->url()
                                            ->placeholder(
                                                'https://app.clickup.com/...'
                                            )
                                            ->helperText(
                                                'Enlace a ClickUp, Notion, Jira, Trello, GanttProject o cualquier herramienta externa.'
                                            ),

                                        Placeholder::make('gantt_preview')
                                            ->label('Acceso rápido')
                                            ->content(function ($record) {

                                                if (! $record?->gantt_url) {
                                                    return 'No se ha configurado un Gantt externo.';
                                                }

                                                return new HtmlString(
                                                    '
                                                        <a
                                                            href="'.e($record->gantt_url).'"
                                                            target="_blank"
                                                            style="
                                                                display:inline-block;
                                                                padding:12px 20px;
                                                                background:#0891b2;
                                                                color:white;
                                                                border-radius:10px;
                                                                text-decoration:none;
                                                                font-weight:600;
                                                            "
                                                        >
                                                            📊 Abrir Gantt
                                                        </a>
                                                    '
                                                );
                                            }),

                                    ]),
                                // Section::make('Roadmap Interno')
                                //     ->description(
                                //         'Gestiona tareas, responsables, progreso y fechas desde la vista avanzada.'
                                //     )
                                //     ->schema([
                                //         Placeholder::make('roadmap_manager')
                                //             ->hiddenLabel()
                                //             ->content(function ($record) {
                                //                 return new HtmlString(
                                //                     '
                                //                     <a
                                //                         href="/admin/proyectos/'.$record->id.'/roadmap"
                                //                         style="
                                //                             display:inline-flex;
                                //                             align-items:center;
                                //                             gap:10px;
                                //                             padding:12px 20px;
                                //                             background:#0891b2;
                                //                             color:white;
                                //                             border-radius:10px;
                                //                             text-decoration:none;
                                //                             font-weight:600;
                                //                         "
                                //                     >
                                //                         🗂 Administrar Roadmap
                                //                     </a>
                                //                     '
                                //                 );
                                //             }),
                                //     ]),
                            ]),
                    ])
                    ->columnSpanFull(),
            ]);
    }
}
