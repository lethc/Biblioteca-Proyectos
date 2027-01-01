<?php

namespace App\Models;

use App\Enums\Estado;
use App\Support\RichTextRenderer;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasAvatar;
use Filament\Panel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements FilamentUser, HasAvatar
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
        'telefono',
        'experiencia',
        'objetivos',
        'avatar',

    ];

    protected static function booted(): void
    {
        // Las cuentas que crea un administrador no necesitan aprobación.
        static::creating(function (User $user) {
            if (blank($user->aprobado_at) && Auth::user()?->hasRole('admin')) {
                $user->aprobado_at = now();
            }
        });

        // La foto anterior no se queda guardada para siempre.
        static::updated(function (User $user) {
            if ($user->wasChanged('avatar')) {
                self::borrarFoto($user->getOriginal('avatar'));
            }
        });

        static::deleted(fn (User $user) => self::borrarFoto($user->avatar));

        static::created(function ($user) {

            if (! $user->hasRole('admin')) {

                $user->assignRole('practicante');
            }
        });
    }

    private static function borrarFoto(?string $ruta): void
    {
        if (filled($ruta)) {
            Storage::disk('archivos')->delete($ruta);
        }
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['email_verified_at' => 'datetime',
            'aprobado_at' => 'datetime',
            'password' => 'hashed',
            'avatar' => 'string',
            'objetivos' => 'array',
        ];
    }

    /**
     * Una cuenta nueva no entra al panel hasta que un administrador la aprueba.
     */
    public function estaAprobado(): bool
    {
        return filled($this->aprobado_at) || $this->hasRole('admin');
    }

    /**
     * Ha tenido proyectos o tareas, así que si está por aprobar es porque se le retiró el acceso.
     */
    public function haTrabajado(): bool
    {
        return $this->proyectos()->exists()
            || $this->proyectosAsignados()->exists()
            || $this->tareas()->exists();
    }

    public function sePuedeRechazar(): bool
    {
        return ! $this->estaAprobado() && ! $this->haTrabajado();
    }

    /**
     * Le da acceso al panel y la deja en su grupo, si ya se sabe cuál es.
     */
    public function aprobar(int|string|null $grupo = null): void
    {
        $this->forceFill([
            'aprobado_at' => $this->aprobado_at ?? now(),
            'grupo_id' => $grupo,
        ])->save();
    }

    /**
     * Cuentas que esperan la aprobación de un administrador.
     */
    public function scopePendientes(Builder $query): void
    {
        $query->whereNull('aprobado_at')->withoutRole('admin');
    }

    /**
     * Practicantes con la cuenta aprobada: los que pueden formar parte de un equipo.
     */
    public function scopePracticantes(Builder $query): void
    {
        $query->role('practicante')->whereNotNull('aprobado_at');
    }

    /**
     * La gente de su grupo y la de los proyectos abiertos en los que participa.
     */
    public function scopeCompanerosDe(Builder $query, User $user): void
    {
        $proyectos = Proyecto::abiertos()->dondeParticipa($user)->pluck('user_id', 'id');

        $query->where(fn (Builder $query) => $query
            ->whereIn('users.id', $proyectos->values())
            ->orWhereHas('proyectosAsignados', fn (Builder $query) => $query->whereKey($proyectos->keys()))
            ->when($user->grupo_id, fn (Builder $query, int $grupo) => $query->orWhere('grupo_id', $grupo)));
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->estaAprobado();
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
            ? route('archivos.ver', $this->avatar)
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

    public function tareas(): HasMany
    {
        return $this->hasMany(RoadmapItem::class, 'responsable_id');
    }

    /**
     * Días previstos y reales de las tareas terminadas que tienen los dos datos:
     * mezclar las que no los tienen falsearía la comparación.
     *
     * @return array{tareas: int, previsto: int, real: int}
     */
    public function tiempos(): array
    {
        $comparables = $this->tareas
            ->filter(fn (RoadmapItem $tarea) => $tarea->estado === Estado::Completado
                && $tarea->diasPrevistos()
                && $tarea->diasReales());

        return [
            'tareas' => $comparables->count(),
            'previsto' => $comparables->sum(fn (RoadmapItem $tarea) => $tarea->diasPrevistos()),
            'real' => $comparables->sum(fn (RoadmapItem $tarea) => $tarea->diasReales()),
        ];
    }

    /**
     * Los proyectos se borran con la cuenta de su responsable.
     */
    public function avisoAlEliminar(): string
    {
        $proyectos = $this->proyectos()->pluck('nombre');

        return $proyectos->isEmpty()
            ? 'Se borrarán su perfil y su acceso. No se puede deshacer.'
            : 'También se borrarán sus proyectos, con su documentación y sus tareas: '
                .$proyectos->join(', ', ' y ')
                .'. Para conservarlos, cambia antes su responsable. No se puede deshacer.';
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

    public function totalProyectos(): int
    {
        return $this->relationLoaded('proyectos') && $this->relationLoaded('proyectosAsignados')
            ? $this->proyectosParticipando()->count()
            : Proyecto::dondeParticipa($this)->count();
    }

    public function proyectosComoResponsable(): int
    {
        return $this->proyectos()->count();
    }

    public function proyectosComoMiembro(): int
    {
        return $this->proyectosAsignados()
            ->whereNotIn(
                'proyectos.id',
                $this->proyectos()->select('id')
            )
            ->count();
    }

    public function porcentajePerfil(): int
    {
        return collect($this->camposPerfil())->sum(fn (array $campo) => $campo[1] ? $campo[0] : 0);
    }

    /**
     * Lo que falta para llegar al 100 %.
     *
     * @return array<int, string>
     */
    public function camposPerfilPendientes(): array
    {
        return collect($this->camposPerfil())->reject(fn (array $campo) => $campo[1])->keys()->all();
    }

    /**
     * Cuánto cuenta cada dato del perfil y si ya está.
     *
     * @return array<string, array{int, bool}>
     */
    private function camposPerfil(): array
    {
        return [
            'Biografía' => [15, ! RichTextRenderer::isEmpty($this->bio)],
            'Experiencia' => [15, ! RichTextRenderer::isEmpty($this->experiencia)],
            'Objetivos' => [10, filled($this->objetivos)],
            'Tecnologías' => [20, $this->relationLoaded('tecnologias') ? $this->tecnologias->isNotEmpty() : $this->tecnologias()->exists()],
            'GitHub' => [15, filled($this->github_url)],
            'WhatsApp' => [10, filled($this->telefono)],
            'Un proyecto' => [15, $this->totalProyectos() > 0],
        ];
    }
}
