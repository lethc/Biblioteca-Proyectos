<?php

// El resto de opciones son las de Livewire: aquí solo está lo que cambia.
return [

    'payload' => [
        'max_size' => 1024 * 1024,
        // Con los 10 niveles de serie, escribir en una lista del editor de texto daba un error 500.
        'max_nesting_depth' => 32,
        'max_calls' => 50,
        'max_components' => 200,
    ],

];
