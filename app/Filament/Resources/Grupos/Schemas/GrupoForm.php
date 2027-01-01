<?php

namespace App\Filament\Resources\Grupos\Schemas;

use App\Models\Grupo;
use App\Models\User;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

class GrupoForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->columns(1)->inlineLabel()->components([
            TextInput::make('nombre')
                ->label('Nombre')
                ->placeholder('Desarrollo web')
                ->required()
                ->maxLength(255),

            Textarea::make('descripcion')
                ->label('Descripción')
                ->placeholder('A qué se dedica')
                ->rows(2),

            self::miembros(),

            ColorPicker::make('color')
                ->label('Color')
                ->helperText('Para reconocerlo de un vistazo en la lista.')
                ->hexColor()
                ->required()
                ->default(fn () => Grupo::colorLibre()),
        ]);
    }

    /**
     * Cada persona está en un solo grupo: al elegirla aquí, deja el que tenía.
     */
    private static function miembros(): Select
    {
        return self::personas(Select::make('miembros'), fn (?Grupo $record) => User::query()
            ->where(fn (Builder $query) => $query
                ->practicantes()
                // Quien ya está en el grupo sigue en la lista aunque haya perdido el acceso.
                ->when($record, fn (Builder $query) => $query->orWhere('grupo_id', $record->id))))
            ->label('Miembros')
            ->loadStateFromRelationshipsUsing(fn (Select $component, ?Grupo $record) => $component
                ->state($record?->usuarios()->pluck('id')->map(strval(...))->all() ?? []))
            ->saveRelationshipsUsing(fn (Grupo $record, ?array $state) => $record->cambiarMiembros($state ?? []))
            ->dehydrated(false);
    }

    /**
     * Para elegir a varias personas, diciendo de qué grupo saldría cada una.
     *
     * @param  callable(?Grupo): Builder<User>  $consulta
     */
    public static function personas(Select $campo, callable $consulta): Select
    {
        return $campo
            ->helperText('Si alguien ya está en otro grupo, pasa a este.')
            ->placeholder('Elige a los practicantes')
            ->multiple()
            ->searchable()
            ->preload()
            ->options(fn (?Grupo $record) => $consulta($record)
                ->with('grupo')
                ->orderBy('name')
                ->get()
                ->mapWithKeys(fn (User $persona) => [
                    $persona->id => $persona->grupo && ! $persona->grupo->is($record)
                        ? "{$persona->name} (ahora en {$persona->grupo->nombre})"
                        : $persona->name,
                ]));
    }
}
