@php
    $entrada = auth()->check()
        ? ['texto' => 'Ir a mis proyectos', 'url' => route('dashboard')]
        : ['texto' => 'Entrar', 'url' => route('filament.admin.auth.login')];

    if (auth()->user()?->estaAprobado()) {
        $entrada['url'] = route('filament.admin.pages.dashboard');
    }

    // Días previstos y reales de cada tarea del ejemplo.
    $tareas = [
        ['Diseño de pantallas', 5, 4],
        ['Base de datos', 3, 3],
        ['Registro de préstamos', 8, 10],
        ['Pruebas con usuarios', 4, null],
    ];
@endphp
<!DOCTYPE html>
<html lang="es" class="dark">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ config('app.name') }}</title>
        <meta name="description" content="Documentación, tareas y avances de los proyectos de tu empresa. Acceso para el equipo y los practicantes.">
        <meta name="robots" content="noindex">
        <meta name="theme-color" content="#011b1a">
        <link rel="icon" href="/favicon.ico" sizes="any">
        <link rel="apple-touch-icon" href="/apple-touch-icon.png">
        @fonts
        @vite('resources/css/app.css')
    </head>
    <body class="portada">
        <header>
            <img src="{{ asset('images/logo-devioz.webp') }}" alt="Devioz" width="670" height="200">
            @guest
                <a class="enlace" href="{{ route('filament.admin.auth.register') }}">Crear cuenta</a>
            @endguest
        </header>

        <main>
            <section class="presentacion">
                <h1>Los proyectos de tu empresa, documentados</h1>
                <p>
                    Aquí el equipo y los practicantes guardan qué hace cada proyecto, cómo se ejecuta, quién lleva cada
                    tarea y cuánto tarda.
                </p>
                <a class="boton" href="{{ $entrada['url'] }}">{{ $entrada['texto'] }}</a>
                @guest
                    <p class="nota">Las cuentas nuevas las aprueba un administrador antes del primer acceso.</p>
                @endguest
            </section>

            <figure class="ficha">
                <figcaption>Así se ve un proyecto (ejemplo)</figcaption>
                <div class="hoja">
                    <h2>Biblioteca digital</h2>
                    <p>Registra los préstamos y las devoluciones de libros. Hecho con Laravel y SQLite.</p>

                    <table>
                        <thead>
                            <tr>
                                <th scope="col">Tarea</th>
                                <td></td>
                                <th scope="col">Previsto</th>
                                <th scope="col">Real</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($tareas as [$tarea, $previsto, $real])
                                <tr>
                                    <th scope="row">{{ $tarea }}</th>
                                    <td aria-hidden="true">
                                        <span class="barra" style="--dias: {{ $previsto }}"></span>
                                        <span @class(['barra real', 'tarde' => $real > $previsto]) style="--dias: {{ $real ?? 0 }}"></span>
                                    </td>
                                    <td>{{ $previsto }} días</td>
                                    <td>{{ $real ? "$real días" : 'Pendiente' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </figure>
        </main>
    </body>
</html>
