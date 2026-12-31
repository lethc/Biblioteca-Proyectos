<?php

use App\Filament\Resources\Proyectos\Pages\CreateProyecto;
use App\Filament\Resources\Proyectos\Pages\EditProyecto;
use App\Models\Proyecto;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Livewire\Livewire;

test('las tecnologías de la base de datos no se llaman de backend', function () {
    Filament::setCurrentPanel('admin');
    $this->actingAs(User::factory()->create());
    $proyecto = Proyecto::create(['user_id' => auth()->id(), 'nombre' => 'Agenda']);
    $bien = fn (Select $campo) => $campo->getLabel() === 'Tecnologías de la base de datos';

    Livewire::test(CreateProyecto::class)->assertFormFieldExists('database_tecnologias', $bien);
    Livewire::test(EditProyecto::class, ['record' => $proyecto->id])->assertFormFieldExists('database_tecnologias', $bien);
});
