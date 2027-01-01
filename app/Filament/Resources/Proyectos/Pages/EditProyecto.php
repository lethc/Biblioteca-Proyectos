<?php

namespace App\Filament\Resources\Proyectos\Pages;

use App\Filament\Resources\Proyectos\ProyectoResource;
use App\Filament\Resources\Proyectos\Schemas\ProyectoEditForm;
use App\Models\ProyectoTecnologiaArea;
use App\Support\IndiceDeProyecto;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Schemas\Schema;

class EditProyecto extends EditRecord
{
    /** El campo del formulario y el área que le toca en la base de datos. */
    private const TECNOLOGIAS = [
        'frontend_tecnologias' => 'frontend',
        'backend_tecnologias' => 'backend',
        'database_tecnologias' => 'database',
        'infraestructura_tecnologias' => 'infraestructura',
    ];

    protected static string $resource = ProyectoResource::class;

    protected string $view = 'filament.resources.proyectos.pages.editar-proyecto';

    /** @var array<int, string> */
    private array $imagenes = [];

    protected function mutateFormDataBeforeFill(array $data): array
    {
        foreach (array_keys(self::TECNOLOGIAS) as $campo) {
            $relacion = str($campo)->camel()->toString();
            $data[$campo] = $this->record->{$relacion}()->pluck('tecnologias.id')->all();
        }

        $data['imagenes'] = $this->record->imagenes()->pluck('ruta')->all();

        return $data;
    }

    public function form(Schema $schema): Schema
    {
        return ProyectoEditForm::configure($schema);
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $this->imagenes = array_values($data['imagenes'] ?? []);

        unset($data['imagenes']);

        return $data;
    }

    protected function afterSave(): void
    {
        $this->record->quitarResponsableDeMiembros();

        ProyectoTecnologiaArea::where('proyecto_id', $this->record->id)->delete();

        foreach (self::TECNOLOGIAS as $campo => $area) {
            foreach ($this->data[$campo] ?? [] as $tecnologia) {
                ProyectoTecnologiaArea::create([
                    'proyecto_id' => $this->record->id,
                    'tecnologia_id' => $tecnologia,
                    'area' => $area,
                ]);
            }
        }

        $this->record->imagenes()->whereNotIn('ruta', $this->imagenes)->delete();

        foreach ($this->imagenes as $orden => $ruta) {
            $this->record->imagenes()->updateOrCreate(['ruta' => $ruta], ['orden' => $orden + 1]);
        }
    }

    protected function getViewData(): array
    {
        return [
            'apartados' => (new IndiceDeProyecto($this->record))->apartados(),
            'abiertos' => ProyectoEditForm::abiertos($this->record),
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('vista')
                ->label('Ver el proyecto')
                ->link()
                ->url(fn () => ProyectoResource::getUrl('vista', ['record' => $this->record])),
        ];
    }

    public function descartarAction(): Action
    {
        return Action::make('descartar')
            ->label('Descartar')
            ->color('gray')
            ->requiresConfirmation()
            ->modalHeading('¿Descartar los cambios?')
            ->modalDescription('El proyecto se queda como estaba la última vez que se guardó.')
            ->modalSubmitActionLabel('Descartar')
            ->action(fn () => $this->redirect(ProyectoResource::getUrl('edit', ['record' => $this->record])));
    }

    public function deleteAction(): DeleteAction
    {
        return DeleteAction::make()
            ->label('Borrar el proyecto')
            ->link();
    }
}
