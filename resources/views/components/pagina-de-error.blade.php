@props(['codigo', 'titulo', 'accion' => null])

{{-- Sin sesión ni base de datos: estas páginas salen también cuando fallan. --}}
@php
    $origen = (string) request()->headers->get('referer');
    $anterior = str_starts_with($origen, url('/').'/') && $origen !== request()->fullUrl() ? $origen : null;
@endphp
<!DOCTYPE html>
<html lang="es" class="dark">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ $titulo }} - {{ config('app.name') }}</title>
        <meta name="robots" content="noindex">
        <meta name="theme-color" content="#011b1a">
        <link rel="icon" href="/favicon.ico" sizes="any">
        @fonts
        @vite('resources/css/app.css')
    </head>
    <body class="portada portada-de-error">
        <header>
            <img src="{{ asset('images/logo-devioz.webp') }}" alt="Devioz" width="670" height="200">
        </header>

        <main>
            <section class="presentacion">
                <h1>{{ $titulo }}</h1>
                <p>{{ $slot }}</p>

                <div class="salidas">
                    @if ($accion)
                        {{ $accion }}
                    @else
                        <a class="boton" href="{{ url('/admin') }}">Ir al inicio</a>
                    @endif

                    @if ($anterior)
                        <a class="enlace" href="{{ $anterior }}">Volver a la página anterior</a>
                    @endif
                </div>

                <p class="nota">Error {{ $codigo }}</p>
            </section>
        </main>
    </body>
</html>
