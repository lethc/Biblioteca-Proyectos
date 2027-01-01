<?php

namespace App\Models;

use App\Enums\Estado;
use App\Support\Fecha;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class Proyecto extends Model
{
    protected $table = 'proyectos';

    protected $fillable = [

        'user_id',
        'categoria_id',

        'nombre',
        'descripcion',
        'objetivo',

        'estado',
        'fecha_inicio',
        'fecha_fin',

        'repositorio_url',

        // Arquitectura
        'arquitectura_url',
        'arquitectura_archivo',
        'arquitectura_descripcion',

        // Frontend
        'frontend_repo_url',
        'frontend_docs_url',
        'frontend_responsable_id',

        // Backend
        'backend_repo_url',
        'backend_docs_url',
        'backend_responsable_id',

        // Database
        'database_modelo_url',
        'database_docs_url',
        'database_responsable_id',

        // Infraestructura
        'infra_repo_url',
        'infra_docs_url',
        'infra_responsable_id',

        // Documentación General
        'wiki_url',
        'manual_tecnico',
        'manual_usuario',

        // Despliegue
        'deploy_produccion',
        'deploy_desarrollo',
        'deploy_qa',

        // Promoción
        'imagen_promocional',
        'video_url',
        'video_local',

        // Gantt
        'gantt_url',

    ];

    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'estado' => Estado::class,
            'fecha_inicio' => 'date',
            'fecha_fin' => 'date',
        ];
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function categoria(): BelongsTo
    {
        return $this->belongsTo(Categoria::class);
    }

    public function frontendResponsable(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'frontend_responsable_id'
        );
    }

    public function backendResponsable(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'backend_responsable_id'
        );
    }

    public function databaseResponsable(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'database_responsable_id'
        );
    }

    public function infraestructuraResponsable(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'infra_responsable_id'
        );
    }

    public function miembros(): BelongsToMany
    {
        return $this->belongsToMany(
            User::class,
            'proyecto_user'
        );
    }

    public function scopeAbiertos(Builder $query): void
    {
        $query->whereIn('estado', Estado::abiertos());
    }

    /**
     * Proyectos donde alguien es responsable o miembro.
     */
    public function scopeDondeParticipa(Builder $query, User $user): void
    {
        $query->where(fn (Builder $query) => $query
            ->where('user_id', $user->id)
            ->orWhereHas('miembros', fn (Builder $query) => $query->whereKey($user->id)));
    }

    /**
     * Proyectos donde el responsable o algún miembro es de esos grupos.
     *
     * @param  array<int, int|string>  $grupos
     */
    public function scopeDeGrupo(Builder $query, array $grupos): void
    {
        $deEllos = fn (Builder $query) => $query->whereIn('grupo_id', $grupos);

        $query->where(fn (Builder $query) => $query
            ->whereHas('usuario', $deEllos)
            ->orWhereHas('miembros', $deEllos));
    }

    /**
     * Cada palabra tiene que salir en el nombre, la descripción o el equipo.
     */
    public function scopeBuscar(Builder $query, string $texto): void
    {
        foreach (Str::of($texto)->squish()->explode(' ')->filter() as $palabra) {
            $seLlama = fn (Builder $query) => $query->whereLike('name', "%{$palabra}%");

            $query->where(fn (Builder $query) => $query
                ->whereLike('nombre', "%{$palabra}%")
                ->orWhereLike('descripcion', "%{$palabra}%")
                ->orWhereHas('usuario', $seLlama)
                ->orWhereHas('miembros', $seLlama));
        }
    }

    public function participa(User $user): bool
    {
        return $this->user_id === $user->id
            || $this->miembros()->whereKey($user->id)->exists();
    }

    /**
     * El responsable y los miembros, por orden alfabético.
     *
     * @return Collection<int, User>
     */
    public function equipo(): Collection
    {
        return collect([$this->usuario])
            ->concat($this->miembros)
            ->filter()
            ->unique('id')
            ->sortBy('name')
            ->values();
    }

    /**
     * Cuántas tareas hay en cada estado y el avance medio.
     * Las canceladas no cuentan para el total ni para el avance.
     *
     * @return array{total: int, avance: int, atrasadas: int, estados: array<string, int>}
     */
    public function resumenTareas(): array
    {
        $tareas = $this->relationLoaded('roadmapItems')
            ? $this->roadmapItems
            : $this->roadmapItems()->get(['estado', 'progreso', 'fecha_fin']);
        $vigentes = $tareas->reject(fn (RoadmapItem $tarea) => $tarea->estado === Estado::Cancelado);

        return [
            'total' => $vigentes->count(),
            'avance' => (int) round($vigentes->avg('progreso') ?? 0),
            'atrasadas' => $tareas->filter->estaAtrasada()->count(),
            'estados' => collect(Estado::cases())
                ->mapWithKeys(fn (Estado $estado) => [
                    $estado->value => $tareas->where('estado', $estado)->count(),
                ])
                ->all(),
        ];
    }

    /**
     * Cuánto falta para la entrega, si el proyecto sigue abierto.
     */
    public function avisoEntrega(): ?string
    {
        if (! $this->fecha_fin || ! in_array($this->estado, Estado::abiertos(), true)) {
            return null;
        }

        $dias = (int) Carbon::parse(RoadmapItem::hoy())->diffInDays($this->fecha_fin->toDateString(), false);

        return match (true) {
            $dias < 0 => trans_choice('{1} Venció ayer|[2,*] Venció hace :count días', -$dias),
            $dias === 0 => 'Es hoy',
            $dias === 1 => 'Es mañana',
            default => "Quedan {$dias} días",
        };
    }

    /**
     * Qué parte del plazo ha pasado ya, si el proyecto sigue abierto y tiene las dos fechas.
     */
    public function plazoGastado(): ?int
    {
        if (! $this->fecha_inicio || ! $this->fecha_fin || ! in_array($this->estado, Estado::abiertos(), true)) {
            return null;
        }

        $total = $this->fecha_inicio->diffInDays($this->fecha_fin, false);
        $pasados = $this->fecha_inicio->diffInDays(RoadmapItem::hoy(), false);

        return $total > 0 && $pasados >= 0 ? (int) min(100, round($pasados / $total * 100)) : null;
    }

    /**
     * Lo hecho se queda claramente corto para el plazo que ha pasado.
     * Con unos puntos de margen: las tareas no avanzan un poco cada día.
     */
    public function vaPorDetras(): bool
    {
        $resumen = $this->resumenTareas();

        return $resumen['total'] > 0 && $this->plazoGastado() > $resumen['avance'] + 10;
    }

    /**
     * Cómo va y cuándo se entrega, para las listas: «2 tareas atrasadas», «Entrega en 5 días».
     *
     * @return array{texto: string, color: string, entrega: ?string}
     */
    public function enLista(): array
    {
        if (! in_array($this->estado, Estado::abiertos(), true)) {
            return [
                'texto' => $this->estado->getLabel(),
                'color' => 'gray',
                'entrega' => $this->estado === Estado::Completado && $this->fecha_fin
                    ? 'Entrega: '.Fecha::corta($this->fecha_fin)
                    : null,
            ];
        }

        $atrasadas = $this->resumenTareas()['atrasadas'];
        $situacion = $this->situacion();
        $dias = $this->fecha_fin ? (int) Carbon::parse(RoadmapItem::hoy())->diffInDays($this->fecha_fin->toDateString(), false) : null;

        return [
            'texto' => $atrasadas ? trans_choice('{1} 1 tarea atrasada|[2,*] :count tareas atrasadas', $atrasadas) : $situacion['texto'],
            'color' => $situacion['color'],
            'entrega' => match (true) {
                $this->estado === Estado::Pausado => $atrasadas ? 'En pausa' : null,
                $dias === null => null,
                $dias < 0 => 'Era para el '.Fecha::corta($this->fecha_fin),
                $dias === 0 => 'Entrega hoy',
                $dias === 1 => 'Entrega mañana',
                $dias <= 7 => "Entrega en {$dias} días",
                default => 'Entrega el '.Fecha::corta($this->fecha_fin),
            },
        ];
    }

    public function sinEmpezar(): bool
    {
        return $this->estado === Estado::Pendiente && $this->resumenTareas()['avance'] === 0;
    }

    /**
     * Cómo va un proyecto abierto, en dos o tres palabras, de lo más grave a lo menos.
     *
     * @return array{texto: string, color: string, detalle: ?string}
     */
    public function situacion(): array
    {
        $resumen = $this->resumenTareas();
        $pausado = $this->estado === Estado::Pausado;
        $vencido = $this->fecha_fin?->toDateString() < RoadmapItem::hoy() ? $this->avisoEntrega() : null;

        [$texto, $color] = match (true) {
            $resumen['atrasadas'] > 0 => [trans_choice('{1} 1 atrasada|[2,*] :count atrasadas', $resumen['atrasadas']), 'danger'],
            $vencido !== null => [$vencido, 'danger'],
            $pausado => ['En pausa', 'gray'],
            $this->sinEmpezar() => [
                $this->fecha_inicio?->toDateString() > RoadmapItem::hoy() ? 'Empieza el '.Fecha::corta($this->fecha_inicio) : 'Sin empezar',
                'gray',
            ],
            $resumen['total'] === 0 => ['Sin tareas', 'gray'],
            $this->vaPorDetras() => ['Va por detrás', 'warning'],
            $this->plazoGastado() !== null => ['Va a tiempo', 'success'],
            default => [$this->estado->getLabel(), 'gray'],
        };

        return [
            'texto' => $texto,
            'color' => $color,
            'detalle' => match (true) {
                $color !== 'danger' => null,
                $pausado => 'En pausa',
                $this->vaPorDetras() => 'Va por detrás',
                default => null,
            },
        ];
    }

    /**
     * Las tecnologías de todas las áreas. Una misma puede repetirse en varias.
     */
    public function tecnologias(): BelongsToMany
    {
        return $this->belongsToMany(
            Tecnologia::class,
            'proyecto_tecnologia_area'
        );
    }

    /* relaciones de tecnologia */
    public function frontendTecnologias(): BelongsToMany
    {
        return $this->belongsToMany(
            Tecnologia::class,
            'proyecto_tecnologia_area'
        )->wherePivot('area', 'frontend');
    }

    public function backendTecnologias(): BelongsToMany
    {
        return $this->belongsToMany(
            Tecnologia::class,
            'proyecto_tecnologia_area'
        )->wherePivot('area', 'backend');
    }

    public function databaseTecnologias(): BelongsToMany
    {
        return $this->belongsToMany(
            Tecnologia::class,
            'proyecto_tecnologia_area'
        )->wherePivot('area', 'database');
    }

    public function infraestructuraTecnologias(): BelongsToMany
    {
        return $this->belongsToMany(
            Tecnologia::class,
            'proyecto_tecnologia_area'
        )->wherePivot('area', 'infraestructura');
    }

    public function roadmapItems(): HasMany
    {
        return $this->hasMany(RoadmapItem::class);
    }

    /**
     * La documentación, con el README siempre primero.
     */
    public function paginas(): HasMany
    {
        return $this->hasMany(Pagina::class)
            ->orderByDesc('es_readme')
            ->orderBy('orden')
            ->orderBy('id');
    }

    public function readme(): HasOne
    {
        return $this->hasOne(Pagina::class)->where('es_readme', true);
    }

    /**
     * Un README para empezar, con lo que ya se sabe del proyecto.
     */
    public function plantillaReadme(): string
    {
        $objetivo = html_entity_decode(strip_tags(
            preg_replace('#</(p|li|h\d)>#i', "\n\n", $this->objetivo ?? ''),
        ));

        $lista = fn (Collection $nombres, string $vacia) => $nombres->isEmpty()
            ? $vacia
            : $nombres->map(fn (string $nombre) => "- {$nombre}")->implode("\n");

        return implode("\n\n", [
            "# {$this->nombre}",
            trim($this->descripcion ?? '') ?: 'Qué hace el proyecto y para quién.',
            '## Objetivos',
            trim($objetivo) ?: '- ',
            '## Tecnologías',
            $lista($this->tecnologias()->orderBy('nombre')->pluck('nombre')->unique(), '- '),
            '## Cómo ejecutarlo',
            '1. ',
            '## Equipo',
            $lista($this->equipo()->pluck('name'), '- '),
        ])."\n";
    }

    public function imagenes(): HasMany
    {
        return $this->hasMany(ProyectoImagen::class)
            ->orderBy('orden');
    }

    /**
     * Las iniciales de sus dos primeras palabras con peso: «Agenda de citas» es AC.
     */
    public function iniciales(): string
    {
        return Str::of($this->nombre)
            ->explode(' ')
            ->reject(fn (string $palabra) => in_array(mb_strtolower($palabra), ['', 'a', 'al', 'de', 'del', 'e', 'el', 'en', 'la', 'las', 'los', 'para', 'por', 'y']))
            ->take(2)
            ->map(fn (string $palabra) => mb_strtoupper(mb_substr($palabra, 0, 1)))
            ->implode('');
    }

    /**
     * Frontend, backend, base de datos e infraestructura, sin las áreas de las que no se sabe nada.
     * Quien crea el proyecto responde de todas, así que su nombre solo cuenta si es otra persona.
     *
     * @return array<string, array{tecnologias: Collection<int, Tecnologia>, responsable: ?User, enlaces: array<string, string>}>
     */
    public function areasConDatos(): array
    {
        $areas = [
            'Frontend' => [$this->frontendTecnologias, $this->frontendResponsable, [
                'Repositorio' => $this->frontend_repo_url,
                'Documentación' => $this->frontend_docs_url,
            ]],
            'Backend' => [$this->backendTecnologias, $this->backendResponsable, [
                'Repositorio' => $this->backend_repo_url,
                'Documentación' => $this->backend_docs_url,
            ]],
            'Base de datos' => [$this->databaseTecnologias, $this->databaseResponsable, [
                'Modelo entidad-relación' => $this->database_modelo_url,
                'Documentación' => $this->database_docs_url,
            ]],
            'Infraestructura' => [$this->infraestructuraTecnologias, $this->infraestructuraResponsable, [
                'Repositorio' => $this->infra_repo_url,
                'Documentación' => $this->infra_docs_url,
            ]],
        ];

        return collect($areas)
            ->map(fn (array $area) => [
                'tecnologias' => $area[0],
                'responsable' => $this->isGrupal() ? $area[1] : null,
                'enlaces' => array_filter($area[2]),
            ])
            ->filter(fn (array $area) => $area['tecnologias']->isNotEmpty()
                || $area['enlaces']
                || ($area['responsable'] && $area['responsable']->id !== $this->user_id))
            ->all();
    }

    /**
     * Es grupal si tiene miembros, además del responsable.
     */
    public function isGrupal(): bool
    {
        return $this->miembros->isNotEmpty();
    }

    public function isIndividual(): bool
    {
        return ! $this->isGrupal();
    }

    /**
     * El responsable ya es parte del equipo: si además fuera miembro, contaría dos veces.
     */
    public function quitarResponsableDeMiembros(): void
    {
        $this->miembros()->detach($this->user_id);
        $this->unsetRelation('miembros');
    }

    protected $attributes = [
        'estado' => 'pendiente',
    ];

    public function hasContent(?string $value): bool
    {
        return filled(
            trim(
                strip_tags($value ?? '')
            )
        );
    }

    public function hasUrl(?string $value): bool
    {
        return filled(
            trim($value ?? '')
        );
    }

    public function getTieneObjetivoAttribute(): bool
    {
        return $this->hasContent($this->objetivo);
    }

    public function getTieneArquitecturaAttribute(): bool
    {
        return $this->hasContent($this->arquitectura_descripcion);
    }

    public function getTieneDescripcionAttribute(): bool
    {
        return $this->hasContent($this->descripcion);
    }

    /**
     * El identificador del video, si el enlace es de YouTube.
     */
    public function getYoutubeIdAttribute(): ?string
    {
        preg_match('~(?:youtube\.com/(?:watch\?(?:[^#]*&)?v=|shorts/|embed/|live/)|youtu\.be/)([\w-]+)~', $this->video_url ?? '', $partes);

        return $partes[1] ?? null;
    }
}
