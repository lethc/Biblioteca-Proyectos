<?php

use App\Filament\Pages\Seguimiento;
use App\Filament\Resources\Practicantes\Pages\ListPracticantes;
use App\Filament\Resources\Proyectos\Pages\ListProyectos;
use App\Filament\Widgets\MisTareas;
use App\Models\Grupo;
use App\Models\User;
use Filament\Facades\Filament;
use Livewire\Livewire;

test('en el móvil las listas se ven como tarjetas', function (string $lista) {
    Filament::setCurrentPanel('admin');
    $this->actingAs(User::factory()->create(['grupo_id' => Grupo::create(['nombre' => 'Web'])->id]));

    expect(Livewire::test($lista)->instance()->getTable()->isStackedOnMobile())->toBeTrue();
})->with([[ListProyectos::class], [ListPracticantes::class], [Seguimiento::class], [MisTareas::class]]);
