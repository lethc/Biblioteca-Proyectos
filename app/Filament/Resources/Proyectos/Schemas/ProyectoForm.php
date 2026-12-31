<?php

namespace App\Filament\Resources\Proyectos\Schemas;

use App\Enums\Estado;
use App\Models\Tecnologia;
use App\Models\User;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Wizard;
use Filament\Schemas\Components\Wizard\Step;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\HtmlString;

class ProyectoForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([

                Wizard::make([
                    Step::make('Proyecto')
                        ->schema([
                            Grid::make([
                                'lg' => 2,
                            ])
                                ->schema([

                                    Section::make('Información General')
                                        ->schema([

                                            TextInput::make('nombre')
                                                ->label('Nombre del proyecto')
                                                ->required()
                                                ->placeholder('Sistema de Gestión de Biblioteca'),

                                            Select::make('categoria_id')
                                                ->label('Categoría')
                                                ->relationship('categoria', 'nombre')
                                                ->placeholder('Sin categoría')
                                                ->searchable()
                                                ->preload(),

                                            Textarea::make('descripcion')
                                                ->label('Descripción corta')
                                                ->placeholder(
                                                    'Plataforma para administrar préstamos y devoluciones'
                                                ),

                                            RichEditor::make('objetivo')
                                                ->label('Objetivo del proyecto'),

                                            TextInput::make('repositorio_url')
                                                ->label('Repositorio principal')
                                                ->url()
                                                ->placeholder(
                                                    'https://github.com/devioz/biblioteca'
                                                ),

                                        ]),

                                    Grid::make(1)
                                        ->schema([
                                            Section::make('Equipo')
                                                ->hidden(
                                                    fn () => ! Auth::user()->hasRole('admin')
                                                )
                                                ->schema([

                                                    Grid::make(2)
                                                        ->schema([

                                                            Select::make('tipo')
                                                                ->label('Tipo de Proyecto')
                                                                ->options([
                                                                    'individual' => 'Individual',
                                                                    'grupal' => 'Grupal',
                                                                ])
                                                                ->default('individual')
                                                                ->live()
                                                                ->required(),

                                                            Grid::make(1)
                                                                ->schema([

                                                                    Select::make('user_id')
                                                                        ->label(
                                                                            fn ($get) => $get('tipo') === 'grupal'
                                                                                ? 'Responsable del proyecto'
                                                                                : 'Practicante asignado'
                                                                        )
                                                                        ->options(
                                                                            User::role('practicante')
                                                                                ->pluck('name', 'id')
                                                                        )
                                                                        ->required()
                                                                        ->searchable()
                                                                        ->preload(),

                                                                    Select::make('miembros')
                                                                        ->label('Miembros')
                                                                        ->relationship(
                                                                            name: 'miembros',
                                                                            titleAttribute: 'name',
                                                                            modifyQueryUsing: fn ($query) => $query->role('practicante')
                                                                        )
                                                                        ->multiple()
                                                                        ->searchable()
                                                                        ->preload()
                                                                        ->hidden(
                                                                            fn ($get) => $get('tipo') === 'individual'
                                                                        ),

                                                                ]),

                                                        ]),

                                                ]),

                                            Section::make('Organización')
                                                ->schema([
                                                    Select::make('estado')
                                                        ->label('Estado')
                                                        ->options(Estado::class)
                                                        ->selectablePlaceholder(false)
                                                        ->required()
                                                        ->default(Estado::Pendiente),

                                                    TextInput::make('gantt_url')
                                                        ->label('Gantt Externo')
                                                        ->url()
                                                        ->placeholder(
                                                            'https://app.clickup.com/t/123456'
                                                        ),

                                                    DatePicker::make('fecha_inicio')
                                                        ->label('Fecha de inicio'),

                                                    DatePicker::make('fecha_fin')
                                                        ->label('Fecha de finalización'),

                                                ])
                                                ->columns(2),

                                        ]),
                                ]),
                        ]),

                    Step::make('Arquitectura')
                        ->schema([
                            Grid::make([
                                'lg' => 2,
                            ])
                                ->schema([

                                    Section::make('Arquitectura y Datos')
                                        ->schema([

                                            TextInput::make('arquitectura_url')
                                                ->label('URL del diagrama')
                                                ->url()
                                                ->placeholder(
                                                    'https://app.diagrams.net/...'
                                                ),

                                            FileUpload::make('arquitectura_archivo')
                                                ->label('Archivo de arquitectura')
                                                ->directory('proyectos/arquitectura')
                                                ->disk('archivos')
                                                ->acceptedFileTypes([
                                                    'application/pdf',
                                                    '.drawio',
                                                    '.vsdx',
                                                ]),

                                            Textarea::make('arquitectura_descripcion')
                                                ->label('Descripción')
                                                ->placeholder(
                                                    'Frontend → API Laravel → PostgreSQL'
                                                )
                                                ->rows(4),

                                        ]),

                                    Section::make('Database')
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
                                                ->label('Responsable Database')
                                                ->options(
                                                    User::role('practicante')
                                                        ->pluck('name', 'id')
                                                )
                                                ->hidden(
                                                    fn ($get) => ! Auth::user()->hasRole('admin')
                                                        || $get('tipo') === 'individual'
                                                )
                                                ->searchable()
                                                ->preload(),

                                        ])
                                        ->columns(2),
                                ]),

                        ]),

                    Step::make('Desarrollo')
                        ->schema([
                            Grid::make([
                                'lg' => 2,
                            ])
                                ->schema([

                                    Section::make('Frontend')
                                        ->schema([

                                            TextInput::make('frontend_repo_url')
                                                ->label('Repositorio Frontend')
                                                ->url()
                                                ->placeholder('https://github.com/...'),

                                            TextInput::make('frontend_docs_url')
                                                ->label('Documentación Frontend')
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

                                            Select::make('frontend_responsable_id')
                                                ->label('Responsable Frontend')
                                                ->options(
                                                    User::role('practicante')
                                                        ->pluck('name', 'id')
                                                )
                                                ->hidden(
                                                    fn ($get) => ! Auth::user()->hasRole('admin')
                                                        || $get('tipo') === 'individual'
                                                )
                                                ->searchable()
                                                ->preload(),

                                        ])
                                        ->columns(2),

                                    Section::make('Backend')
                                        ->schema([

                                            TextInput::make('backend_repo_url')
                                                ->label('Repositorio Backend')
                                                ->url()
                                                ->placeholder('https://github.com/...'),

                                            TextInput::make('backend_docs_url')
                                                ->label('Documentación Backend')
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

                                            Select::make('backend_responsable_id')
                                                ->label('Responsable Backend')
                                                ->options(
                                                    User::role('practicante')
                                                        ->pluck('name', 'id')
                                                )
                                                ->hidden(
                                                    fn ($get) => ! Auth::user()->hasRole('admin')
                                                        || $get('tipo') === 'individual'
                                                )
                                                ->searchable()
                                                ->preload(),

                                        ])
                                        ->columns(2),

                                ]),

                        ]),

                    Step::make('Operaciones')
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
                                                ->label('Responsable Infraestructura')
                                                ->options(
                                                    User::role('practicante')
                                                        ->pluck('name', 'id')
                                                )
                                                ->hidden(
                                                    fn ($get) => ! Auth::user()->hasRole('admin')
                                                        || $get('tipo') === 'individual'
                                                )
                                                ->searchable()
                                                ->preload(),

                                        ]),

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

                    Step::make('Documentación')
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
                                                ->directory('proyectos/manuales'),

                                            FileUpload::make('manual_usuario')
                                                ->label('Manual usuario')
                                                ->disk('archivos')
                                                ->directory('proyectos/manuales'),
                                        ]),

                                    Section::make('Multimedia')
                                        ->schema([

                                            // FileUpload::make('imagen_promocional')
                                            //     ->label('Banner Promocional')
                                            //     ->image()
                                            //     ->disk('archivos')
                                            //     ->directory('proyectos/promocion'),

                                            TextInput::make('video_url')
                                                ->label('Video promocional')
                                                ->url()
                                                ->placeholder(
                                                    'https://youtube.com/watch?v=abc123'
                                                ),

                                            FileUpload::make('video_local')
                                                ->label('Archivo de Video')
                                                ->disk('archivos')
                                                ->directory('proyectos/videos'),

                                        ]),

                                ]),

                        ]),

                    Step::make('Galería')
                        ->schema([

                            FileUpload::make('imagenes_temporales')
                                ->label('Imágenes del proyecto')
                                ->multiple()
                                ->image()
                                ->reorderable()
                                ->panelLayout('grid')
                                ->maxFiles(20)
                                ->disk('archivos')
                                ->directory('proyectos/galeria')
                                ->helperText(
                                    'Las imágenes se guardarán automáticamente al crear el proyecto.'
                                ),

                        ]),

                ])
                    ->columnSpanFull()
                    ->submitAction(
                        new HtmlString(
                            '<button
                                type="submit"
                                class="fi-btn fi-btn-size-md fi-color-primary"
                            >
                                Crear Proyecto
                            </button>'
                        )
                    ),
            ]);
    }
}
