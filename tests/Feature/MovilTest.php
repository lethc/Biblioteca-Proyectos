<?php

use App\Filament\Resources\Proyectos\Pages\ListProyectos;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Models\User;
use Filament\Facades\Filament;
use Livewire\Livewire;

test('en el móvil las listas se ven como tarjetas', function (string $lista) {
    Filament::setCurrentPanel('admin');
    $this->actingAs(User::factory()->create()->syncRoles('admin'));

    expect(Livewire::test($lista)->instance()->getTable()->isStackedOnMobile())->toBeTrue();
})->with([[ListProyectos::class], [ListUsers::class]]);
