<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportTesting\Testable;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

function something()
{
    // ..
}

/**
 * Las tareas que se ven en «Seguimiento», de arriba abajo.
 *
 * @return array<int, int>
 */
function tareasDe(Testable $pagina): array
{
    preg_match_all('/verTarea[^}]*tarea: (\d+)/', $pagina->html(), $encontradas);

    return array_map(intval(...), $encontradas[1]);
}

/**
 * Los proyectos que se ven en la lista, por orden alfabético.
 *
 * @return array<int, string>
 */
function proyectosDe(Testable $pagina): array
{
    return $pagina->viewData('apartados')->pluck('proyectos')->flatten()->pluck('nombre')->sort()->values()->all();
}
