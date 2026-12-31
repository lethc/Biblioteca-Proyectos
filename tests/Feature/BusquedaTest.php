<?php

use App\Database\ConectorSqlite;
use App\Filament\Resources\Proyectos\Pages\ListProyectos;
use App\Models\Proyecto;
use App\Models\User;
use Filament\Facades\Filament;
use Livewire\Livewire;

test('se encuentra lo mismo con tildes o sin ellas', function (string $busqueda) {
    Filament::setCurrentPanel('admin');
    $this->actingAs($ana = User::factory()->create());
    $gestion = Proyecto::create(['user_id' => $ana->id, 'nombre' => 'Gestión de Ñandúes']);
    $otro = Proyecto::create(['user_id' => $ana->id, 'nombre' => 'Agenda']);

    Livewire::test(ListProyectos::class)
        ->searchTable($busqueda)
        ->assertCanSeeTableRecords([$gestion])
        ->assertCanNotSeeTableRecords([$otro]);

    expect(Filament::getGlobalSearchProvider()->getResults($busqueda)->getCategories()->flatten())->toHaveCount(1);
})->with(['gestion', 'GESTIÓN', 'gestión', 'nandues']);

test('LIKE sigue las reglas de SQLite', function (?string $patron, ?string $texto, ?string $escape, ?bool $resultado) {
    expect(ConectorSqlite::coincide($patron, $texto, $escape))->toBe($resultado);
})->with([
    ['%sion', 'Sesión', null, true],
    ['sesion', 'Sesión 2', null, false],
    ['s_sion', 'Sesión', null, true],
    ['a.c', 'abc', null, false],
    ['100\%', '100%', '\\', true],
    ['100\%', '1000', '\\', false],
    ['%b%', "a\nb", null, true],
    ['a', "a\n", null, false],
    [null, 'a', null, null],
    ['%', null, null, null],
]);
