<?php

namespace App\Filament\Resources\Grupos\Schemas;

use App\Models\Grupo;
use App\Models\User;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class GrupoForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('El grupo')
                ->columns(2)
                ->schema([
                    TextInput::make('nombre')
                        ->label('Nombre')
                        ->required()
                        ->maxLength(255),

                    ColorPicker::make('color')
                        ->label('Color')
                        ->default('#f59e0b'),

                    Textarea::make('descripcion')
                        ->label('Descripción')
                        ->rows(3)
                        ->columnSpanFull(),
                ]),

            Section::make('Miembros')->schema([self::miembros()]),
        ]);
    }

    /**
     * Cada persona está en un solo grupo: al elegirla aquí, deja el que tenía.
     */
    private static function miembros(): Select
    {
        return Select::make('miembros')
            ->hiddenLabel()
            ->label('Miembros')
            ->helperText('Si alguien ya está en otro grupo, pasa a este.')
            ->placeholder('Elige a los practicantes')
            ->multiple()
            ->searchable()
            ->preload()
            ->options(fn (?Grupo $record) => User::query()
                ->where(fn ($query) => $query
                    ->practicantes()
                    // Quien ya está en el grupo sigue en la lista aunque haya perdido el acceso.
                    ->when($record, fn ($query) => $query->orWhere('grupo_id', $record->id)))
                ->with('grupo')
                ->orderBy('name')
                ->get()
                ->mapWithKeys(fn (User $persona) => [
                    $persona->id => $persona->grupo && ! $persona->grupo->is($record)
                        ? "{$persona->name} (ahora en {$persona->grupo->nombre})"
                        : $persona->name,
                ]))
            ->loadStateFromRelationshipsUsing(fn (Select $component, ?Grupo $record) => $component
                ->state($record?->usuarios()->pluck('id')->map(strval(...))->all() ?? []))
            ->saveRelationshipsUsing(fn (Grupo $record, ?array $state) => $record->cambiarMiembros($state ?? []))
            ->dehydrated(false);
    }
}
