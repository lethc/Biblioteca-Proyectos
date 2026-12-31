<?php

namespace App\Support;

use Filament\AvatarProviders\Contracts\AvatarProvider;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;

/**
 * Dibuja las iniciales de quien no tiene foto. Filament se las pide a una web externa.
 */
class AvatarDeIniciales implements AvatarProvider
{
    public function get(Model|Authenticatable $record): string
    {
        $iniciales = e(mb_strtoupper($record->initials()));

        return 'data:image/svg+xml;base64,'.base64_encode(<<<SVG
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64">
                <rect width="64" height="64" fill="#0f5f63"/>
                <text x="32" y="33" fill="#fff" font-family="sans-serif" font-size="26" font-weight="600" text-anchor="middle" dominant-baseline="central">{$iniciales}</text>
            </svg>
            SVG);
    }
}
