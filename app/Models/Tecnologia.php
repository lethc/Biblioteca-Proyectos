<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Tecnologia extends Model
{
    protected $table = 'tecnologias';

    protected $fillable = [
        'nombre',
        'slug',
        'color',
    ];

    public function proyectos(): BelongsToMany
    {
        return $this->belongsToMany(Proyecto::class, 'proyecto_tecnologia_area');
    }

    public function usuarios(): BelongsToMany
    {
        return $this->belongsToMany(User::class);
    }

    public function getSimpleIconsSlugAttribute(): string
    {
        return match (strtolower($this->nombre)) {
            'node.js' => 'nodejs',
            'c#' => 'csharp',
            'c++' => 'cplusplus',
            'github actions' => 'githubactions',
            'github' => 'github',
            'visual studio code' => 'visualstudiocode',
            'visual studio code' => 'vscode',
            'tailwind css' => 'tailwindcss',
            default => $this->slug
                ?: str($this->nombre)
                    ->lower()
                    ->replace(' ', '-')
                    ->value(),
        };
    }

    public function getIconUrlAttribute(): string
    {
        $slug = $this->simple_icons_slug;

        return "https://cdn.jsdelivr.net/gh/devicons/devicon/icons/{$slug}/{$slug}-original.svg";
    }

    public function getFallbackIconAttribute(): string
    {
        return '⚙️';
    }
}
