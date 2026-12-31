<?php

namespace App\Filament\Resources\Proyectos\Schemas;

use App\Enums\Estado;
use App\Models\Proyecto;
use App\Models\User;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;

/**
 * Lo justo para empezar un proyecto. El resto de la ficha se completa al editarlo.
 */
class ProyectoForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('El proyecto')
                    ->schema([
                        TextInput::make('nombre')
                            ->label('Nombre')
                            ->placeholder('Sistema de gestión de biblioteca')
                            ->autofocus()
                            ->maxLength(255)
                            ->required(),

                        Textarea::make('descripcion')
                            ->label('Descripción corta')
                            ->placeholder('Plataforma para administrar préstamos y devoluciones')
                            ->rows(3),

                        Select::make('categoria_id')
                            ->label('Categoría')
                            ->relationship('categoria', 'nombre')
                            ->placeholder('Sin categoría')
                            ->searchable()
                            ->preload(),
                    ]),

                Grid::make(1)
                    ->schema([
                        Section::make('Equipo')
                            ->schema([
                                Select::make('user_id')
                                    ->label('Responsable')
                                    ->options(fn () => User::practicantes()->pluck('name', 'id'))
                                    ->searchable()
                                    ->required()
                                    ->visible(fn () => Auth::user()->hasRole('admin')),

                                self::miembros(),
                            ]),

                        Section::make('Planificación')
                            ->columns(2)
                            ->schema(self::planificacion()),
                    ]),
            ]);
    }

    public static function miembros(): Select
    {
        return Select::make('miembros')
            ->label('Miembros')
            ->helperText('Pueden editar el proyecto y sus tareas. Déjalo vacío si trabaja una sola persona.')
            ->relationship(
                name: 'miembros',
                titleAttribute: 'name',
                modifyQueryUsing: fn ($query, ?Proyecto $record) => $query
                    ->where(fn ($query) => $query
                        ->practicantes()
                        // Quien ya es miembro sigue en la lista aunque haya perdido el acceso.
                        ->orWhereIn('users.id', $record?->miembros()->select('users.id') ?? []))
                    ->whereKeyNot(Auth::id())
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
