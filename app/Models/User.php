<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable;

    protected $fillable = [

        'name',
        'email',
        'password',
        'grupo_id',

        'bio',
        'github_url',
        'experiencia',
        'avatar',

    ];

    protected static function booted(): void
    {
        static::created(function ($user) {

            if (! $user->hasRole('admin')) {

                $user->assignRole('practicante');
            }
        });
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['email_verified_at' => 'datetime',
            // 'password' => 'hashed',
            'avatar' => 'string',
        ];
    }

    /**
     * Get the user's initials
     */
    public function initials(): string
    {
        return Str::of($this->name)
            ->explode(' ')
            ->take(2)
            ->map(fn ($word) => Str::substr($word, 0, 1))
            ->implode('');
    }

    /**
     * Avatar para Filament
     */
    public function getFilamentAvatarUrl(): ?string
    {
        return $this->avatar
            ? asset('storage/'.$this->avatar)
            : null;
    }

    /**
     * Relación con grupo
     */
    public function grupo(): BelongsTo
    {
        return $this->belongsTo(Grupo::class);
    }

    /**
     * Relación con proyectos
     */
    public function proyectos(): HasMany
    {
        return $this->hasMany(Proyecto::class);
    }

    /**
     * Relación con tecnologías
     */
    public function tecnologias(): BelongsToMany
    {
        return $this->belongsToMany(Tecnologia::class);
    }

    public function proyectosAsignados(): BelongsToMany
    {
        return $this->belongsToMany(
            Proyecto::class,
            'proyecto_user'
        );
    }

    public function proyectosParticipando()
    {
        $responsable = $this->proyectos
            ->map(function ($proyecto) {

                $proyecto->rol_en_proyecto = 'Responsable';

                return $proyecto;
            });

        $miembro = $this->proyectosAsignados
            ->map(function ($proyecto) {

                $proyecto->rol_en_proyecto = 'Miembro';

                return $proyecto;
            });

        return $responsable
            ->merge($miembro)
            ->unique('id')
            ->values();
    }
}
