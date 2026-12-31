<?php

namespace App\Filament\Actions;

use App\Enums\Estado;
use App\Models\RoadmapItem;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;

class CompletarTareaAction extends Action
{
    public static function getDefaultName(): ?string
    {
        return 'completar';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->label('Completar')
            ->icon('heroicon-o-check-circle')
            ->color('success')
            ->visible(fn (RoadmapItem $record) => in_array($record->estado, Estado::abiertos(), true)
                && ActualizarTareaAction::puede($record))
            ->requiresConfirmation()
            ->modalHeading(fn (RoadmapItem $record) => "Completar «{$record->titulo}»")
            ->modalDescription(function (RoadmapItem $record): string {
                $faltan = $record->checklistItems()->where('completado', false)->count();

                return $faltan
                    ? trans_choice('{1} Queda 1 subtarea sin marcar.|[2,*] Quedan :count subtareas sin marcar.', $faltan)
                    : 'Quedará como terminada hoy.';
            })
            ->modalSubmitActionLabel('Completar')
            ->schema(fn (RoadmapItem $record) => $record->inicio_real ? [] : [
                DatePicker::make('inicio_real')
                    ->label('¿Cuándo la empezaste?')
                    ->helperText('Déjalo vacío si no te acuerdas.')
                    ->maxDate(fn () => RoadmapItem::hoy()),
            ])
            ->action(fn (RoadmapItem $record, array $data) => $record->update([
                ...$data,
                'estado' => Estado::Completado,
            ]));
    }
}
