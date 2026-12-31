<?php

namespace App\Filament\Resources\Proyectos\Schemas;

use App\Models\Proyecto;
use App\Models\Tecnologia;
use App\Models\User;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;

/**
 * Editar un proyecto, con las mismas pestañas que su ficha: así «Editar» abre la que se estaba viendo.
 */
class ProyectoEditForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Tabs::make('Proyecto')
                ->tabs([
                    self::pestana('resumen', 'Resumen', self::resumen()),
                    self::pestana('tecnica', 'Ficha técnica', self::tecnica()),
                    self::pestana('documentacion', 'Documentación', self::documentacion()),
                    self::pestana('multimedia', 'Imágenes y video', self::multimedia()),
                ])
                ->persistTabInQueryString()
                ->columnSpanFull(),
        ]);
    }

    private static function pestana(string $clave, string $nombre, array $campos): Tab
    {
        return Tab::make($nombre)
            ->key($clave, isInheritable: false)
            ->schema($campos);
    }

    private static function resumen(): array
    {
        return [
            Grid::make(['lg' => 2])->schema([

                Section::make('El proyecto')->schema([
                    TextInput::make('nombre')
                        ->label('Nombre')
                        ->required()
                        ->placeholder('Sistema de gestión de biblioteca'),

                    Textarea::make('descripcion')
                        ->label('Descripción corta')
                        ->placeholder('Plataforma para administrar préstamos y devoluciones'),

                    Select::make('categoria_id')
                        ->label('Categoría')
                        ->relationship('categoria', 'nombre')
                        ->placeholder('Sin categoría')
                        ->searchable()
                        ->preload(),

                    RichEditor::make('objetivo')
                        ->label('Objetivo')
                        ->placeholder('Qué problema resuelve y para quién'),

                    self::enlace('repositorio_url', 'Repositorio principal', 'https://github.com/devioz/biblioteca'),
                ]),

                Grid::make(1)->schema([
                    Section::make('Equipo')
                        ->visible(fn (Proyecto $record) => Auth::user()->can('gestionarEquipo', $record))
                        ->schema([
                            Select::make('user_id')
                                ->label('Responsable')
                                // Quien lo es ahora sigue en la lista, aunque sea un administrador.
                                ->options(fn (Proyecto $record) => User::practicantes()
                                    ->orWhere('id', $record->user_id)
                                    ->pluck('name', 'id'))
                                ->searchable()
                                ->required(),

                            ProyectoForm::miembros()->live(),
                        ]),

                    Section::make('Planificación')
                        ->columns(2)
                        ->schema(ProyectoForm::planificacion()),
                ]),

            ]),
        ];
    }

    private static function tecnica(): array
    {
        return [
            Section::make('Arquitectura')
                ->columns(['lg' => 2])
                ->schema([
                    RichEditor::make('arquitectura_descripcion')
                        ->label('Descripción')
                        ->placeholder('Frontend → API Laravel → PostgreSQL')
                        ->columnSpanFull(),

                    self::enlace('arquitectura_url', 'Enlace al diagrama', 'https://app.diagrams.net/...'),

                    self::archivo('arquitectura_archivo', 'Documento', 'proyectos/arquitectura'),
                ]),

            Grid::make(['lg' => 2])->schema([
                self::area('Frontend', 'frontend_tecnologias', 'frontend_responsable_id', [
                    self::enlace('frontend_repo_url', 'Repositorio', 'https://github.com/...'),
                    self::enlace('frontend_docs_url', 'Documentación', 'https://wiki.devioz.com/...'),
                ]),
                self::area('Backend', 'backend_tecnologias', 'backend_responsable_id', [
                    self::enlace('backend_repo_url', 'Repositorio', 'https://github.com/...'),
                    self::enlace('backend_docs_url', 'Documentación', 'https://wiki.devioz.com/...'),
                ]),
                self::area('Base de datos', 'database_tecnologias', 'database_responsable_id', [
                    self::enlace('database_modelo_url', 'Modelo entidad-relación', 'https://dbdiagram.io/d/biblioteca'),
                    self::enlace('database_docs_url', 'Documentación', 'https://wiki.devioz.com/...'),
                ]),
                self::area('Infraestructura', 'infraestructura_tecnologias', 'infra_responsable_id', [
                    self::enlace('infra_repo_url', 'Repositorio', 'https://github.com/...'),
                    self::enlace('infra_docs_url', 'Documentación', 'https://wiki.devioz.com/...'),
                ]),
            ]),

            Section::make('Despliegue')
                ->columns(['lg' => 3])
                ->schema([
                    self::enlace('deploy_produccion', 'Producción', 'https://biblioteca.devioz.com'),
                    self::enlace('deploy_desarrollo', 'Desarrollo', 'https://dev-biblioteca.devioz.com'),
                    self::enlace('deploy_qa', 'Pruebas (QA)', 'https://qa-biblioteca.devioz.com'),
                ]),
        ];
    }

    private static function documentacion(): array
    {
        return [
            Section::make('Enlaces y manuales')
                ->description('El README y las páginas se escriben desde la ficha del proyecto, en «Documentación».')
                ->columns(['lg' => 2])
                ->schema([
                    self::enlace('wiki_url', 'Wiki', 'https://wiki.devioz.com/biblioteca'),

                    self::enlace('gantt_url', 'Gantt externo', 'https://app.clickup.com/...')
                        ->helperText('Solo si el plan se lleva en otra herramienta, como ClickUp o Jira.'),

                    self::archivo('manual_tecnico', 'Manual técnico', 'proyectos/manuales'),

                    self::archivo('manual_usuario', 'Manual de usuario', 'proyectos/manuales'),
                ]),
        ];
    }

    private static function multimedia(): array
    {
        return [
            Section::make('Imágenes')
                ->description('La primera es la principal. Arrástralas para cambiar el orden.')
                ->schema([
                    Repeater::make('imagenes')
                        ->hiddenLabel()
                        ->relationship()
                        ->orderColumn('orden')
                        ->grid(['sm' => 2, 'lg' => 4])
                        ->defaultItems(0)
                        ->schema([
                            FileUpload::make('ruta')
                                ->label('Imagen')
                                ->image()
                                ->imageEditor()
                                ->disk('archivos')
                                ->directory('proyectos/imagenes')
                                ->required(),
                        ])
                        ->reorderable()
                        ->addActionLabel('Añadir imagen'),
                ]),

            Section::make('Video')
                ->columns(['lg' => 2])
                ->schema([
                    self::enlace('video_url', 'Enlace de YouTube', 'https://youtube.com/watch?v=abc123'),

                    self::archivo('video_local', 'Archivo de video', 'proyectos/videos'),
                ]),
        ];
    }

    private static function area(string $nombre, string $tecnologias, string $responsable, array $enlaces): Section
    {
        return Section::make($nombre)->schema([
            Select::make($tecnologias)
                ->label('Tecnologías')
                ->options(fn () => Tecnologia::orderBy('nombre')->pluck('nombre', 'id'))
                ->multiple()
                ->searchable()
                ->preload(),

            Select::make($responsable)
                ->label('Responsable')
                ->options(fn (Proyecto $record) => User::practicantes()
                    ->orWhere('id', $record->{$responsable})
                    ->pluck('name', 'id'))
                ->hidden(fn (Get $get, Proyecto $record) => blank($get('miembros')) && $record->isIndividual())
                ->searchable()
                ->preload(),

            ...$enlaces,
        ]);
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
            ->downloadable()
            ->openable();
    }
}
