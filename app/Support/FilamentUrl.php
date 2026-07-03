<?php

namespace App\Support;

class FilamentUrl
{
    public static function withReturn(string $route, array $parameters = []): string
    {
        return route($route, array_merge(
            $parameters,
            [
                'from' => request()->fullUrl(),
            ]
        ));
    }
}
