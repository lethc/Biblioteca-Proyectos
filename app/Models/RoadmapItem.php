<?php

namespace App\Models;

use App\Enums\Estado;
use App\Enums\Plazo;
use App\Support\Fecha;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;

class RoadmapItem extends Model
{
    protected $table = 'roadmap_items';

    protected $fillable = [
        'proyecto_id',
        'responsable_id',
        'titulo',
        'descripcion',
        'estado',
        'progreso',
        'fecha_inicio',
        'fecha_fin',
        'inicio_real',
        'fin_real',
        'prioridad',
    ];

    protected $attributes = [
        'estado' => 'pendiente',
        'progreso' => 0,
        'prioridad' => 'media',
    ];

    protected function casts(): array
    {
        return [
            'estado' => Estado::class,
            'progreso' => 'integer',
            'fecha_inicio' => 'date',
            'fecha_fin' => 'date',
            'inicio_real' => 'date',
            'fin_real' => 'date',
        ];
    }

    public function proyecto(): BelongsTo
    {
        return $this->belongsTo(Proyecto::class);
    }

    public function responsable(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'responsable_id'
        );
    }

    public function checklistItems(): HasMany
    {
        return $this->hasMany(ChecklistItem::class)
            ->orderBy('orden');
    }

    public function cambiosEstado(): HasMany
    {
        return $this->hasMany(CambioEstado::class)
            ->orderBy('id');
    }

    /**
     * El editor guarda «<p></p>» cuando no se escribe nada.
     */
    public function tieneDescripcion(): bool
    {
        return filled(trim(strip_tags($this->descripcion ?? '')));
    }

    /**
     * Qué parte de las subtareas está hecha. Sin subtareas, el progreso se pone a mano.
     */
    public function progresoSubtareas(): ?int
    {
        $hechas = $this->checklistItems()->pluck('completado');

        return $hechas->isEmpty()
            ? null
            : intdiv($hechas->filter()->count() * 100, $hechas->count());
    }

    /**
     * Pone el progreso al día tras cambiar las subtareas: con la última hecha, la tarea se completa.
     * Una tarea terminada solo se reabre si aparece trabajo por hacer.
     */
    public function contarSubtareas(bool $hayTrabajoNuevo = false): void
    {
        $progreso = $this->progresoSubtareas();

        if ($progreso === null || ($this->estado === Estado::Completado && ! $hayTrabajoNuevo)) {
            return;
        }

        if ($this->estado === Estado::Completado) {
            $this->estado = Estado::EnProgreso;
        }

        $this->progreso = $progreso;
        $this->save();
    }

    /**
     * El administrador ve todas las tareas; los demás, las suyas y las de su grupo.
     */
    public function scopeVisiblesPara(Builder $query, User $user): void
    {
        if ($user->hasRole('admin')) {
            return;
        }

        $query->where(fn (Builder $query) => $query
            ->where('responsable_id', $user->id)
            ->when($user->grupo_id, fn (Builder $query, int $grupo) => $query
                ->orWhereRelation('responsable', 'grupo_id', $grupo)));
    }

    public function scopeAbiertas(Builder $query): void
    {
        $query->whereIn('estado', Estado::abiertos());
    }

    public function scopeAtrasadas(Builder $query): void
    {
        $query->abiertas()->whereDate('fecha_fin', '<', self::hoy());
    }

    public function scopeConPlazo(Builder $query, Plazo $plazo): void
    {
        if ($plazo === Plazo::Atrasada) {
            $query->atrasadas();

            return;
        }

        [$desde, $hasta] = $plazo->limites();

        $query
            ->when($desde, fn (Builder $query) => $query->whereDate('fecha_fin', '>=', $desde))
            ->when($hasta, fn (Builder $query) => $query->whereDate('fecha_fin', '<=', $hasta))
            ->when(! $desde && ! $hasta, fn (Builder $query) => $query->whereNull('fecha_fin'));
    }

    /**
     * Primero las abiertas, de la que antes se entrega a la que no tiene fecha; al final, las cerradas.
     */
    public function scopePorUrgencia(Builder $query): void
    {
        $abiertos = array_column(Estado::abiertos(), 'value');
        $huecos = implode(', ', array_fill(0, count($abiertos), '?'));

        $query->orderByRaw("case when estado in ({$huecos}) then 0 else 1 end", $abiertos)
            ->orderByRaw('fecha_fin is null')
            ->orderBy('fecha_fin')
            ->orderBy('id');
    }

    public function estaAtrasada(): bool
    {
        return in_array($this->estado, Estado::abiertos(), true)
            && $this->fecha_fin !== null
            && $this->fecha_fin->toDateString() < self::hoy();
    }

    /**
     * Cuántos días faltan para la entrega; en negativo, los que han pasado.
     */
    public function diasHastaEntrega(): ?int
    {
        return $this->fecha_fin
            ? (int) Carbon::parse(self::hoy())->diffInDays($this->fecha_fin->toDateString(), false)
            : null;
    }

    /**
     * Lo que conviene saber de la entrega de una tarea abierta.
     */
    public function avisoEntrega(): ?string
    {
        if ($this->fecha_fin === null || ! in_array($this->estado, Estado::abiertos(), true)) {
            return null;
        }

        return match ($this->diasHastaEntrega()) {
            0 => 'Es hoy',
            1 => 'Es mañana',
            default => $this->estaAtrasada() ? 'Atrasada' : null,
        };
    }

    /**
     * La entrega dicha con palabras: «venció hace 3 días», «vence mañana», «vence el 7 ene».
     */
    public function textoEntrega(): string
    {
        if ($this->fecha_fin === null) {
            return 'sin fecha';
        }

        if (! in_array($this->estado, Estado::abiertos(), true)) {
            return 'para el '.Fecha::corta($this->fecha_fin);
        }

        $dias = $this->diasHastaEntrega();

        return match (true) {
            $dias < 0 => trans_choice('{1} venció ayer|[2,*] venció hace :count días', -$dias),
            $dias === 0 => 'vence hoy',
            $dias === 1 => 'vence mañana',
            default => 'vence el '.Fecha::corta($this->fecha_fin),
        };
    }

    /**
     * Días previstos, contando el primero y el último.
     */
    public function diasPrevistos(): ?int
    {
        return $this->fecha_inicio && $this->fecha_fin
            ? self::dias($this->fecha_inicio, $this->fecha_fin)
            : null;
    }

    /**
     * Días de trabajo hasta que se terminó, o hasta hoy si sigue abierta.
     * No cuentan los días en pausa ni los que estuvo cerrada antes de reabrirse.
     */
    public function diasReales(): ?int
    {
        $fin = $this->finDeLaCuenta();

        return $fin ? max(1, self::dias($this->inicio_real, $fin) - $this->diasParados()) : null;
    }

    private function finDeLaCuenta(): ?CarbonInterface
    {
        return match (true) {
            ! $this->inicio_real, $this->estado === Estado::Cancelado => null,
            $this->estado === Estado::Completado => $this->fin_real,
            default => Carbon::parse(self::hoy()),
        };
    }

    /**
     * Los días enteros que la tarea estuvo parada: el día en que se pausa
     * y el día en que se retoma cuentan como trabajados.
     */
    public function diasParados(): int
    {
        $inicio = $this->inicio_real;
        $fin = $this->finDeLaCuenta();

        if (! $fin) {
            return 0;
        }

        $cambios = $this->cambiosEstado->values();

        return $cambios->map(function (CambioEstado $cambio, int $i) use ($cambios, $inicio, $fin) {
            if (in_array($cambio->estado, [Estado::Pendiente, Estado::EnProgreso], true)) {
                return 0;
            }

            $siguiente = $cambios->get($i + 1);

            return self::dias(
                $cambio->fecha->copy()->addDay()->max($inicio),
                $siguiente ? $siguiente->fecha->copy()->subDay()->min($fin) : $fin,
            );
        })->sum();
    }

    private static function dias(CarbonInterface $desde, CarbonInterface $hasta): int
    {
        return max(0, (int) round($desde->diffInDays($hasta, false)) + 1);
    }

    private function anotarCambio(): void
    {
        $this->cambiosEstado()->create([
            'user_id' => Auth::id(),
            'estado' => $this->estado,
            'fecha' => self::hoy(),
        ]);

        $this->unsetRelation('cambiosEstado');
    }

    /**
     * El día de hoy donde trabaja el equipo: el servidor va en UTC
     * y por la tarde ya estaría en el día siguiente.
     */
    public static function hoy(): string
    {
        return now(config('app.zona_horaria'))->toDateString();
    }

    protected static function booted(): void
    {
        static::creating(function (RoadmapItem $item) {

            $proyecto = $item->proyecto;

            if (
                $proyecto &&
                $proyecto->isIndividual() &&
                empty($item->responsable_id)
            ) {
                $item->responsable_id =
                    $proyecto->user_id;
            }
        });

        static::saving(fn (RoadmapItem $item) => $item->ajustarSeguimiento());

        static::created(fn (RoadmapItem $item) => $item->anotarCambio());

        static::updated(function (RoadmapItem $item) {
            if ($item->wasChanged('estado')) {
                $item->anotarCambio();
            }
        });
    }

    /**
     * Mantiene de acuerdo el estado, el progreso y las fechas reales,
     * se cambien desde donde se cambien.
     */
    protected function ajustarSeguimiento(): void
    {
        if ($this->exists && ! in_array($this->estado, [Estado::Pendiente, Estado::Completado], true)) {
            $this->progreso = $this->progresoSubtareas() ?? $this->progreso;
        }

        if ($this->isDirty('progreso')) {
            if ($this->progreso >= 100 && in_array($this->estado, [Estado::Pendiente, Estado::EnProgreso], true)) {
                $this->estado = Estado::Completado;
            } elseif ($this->progreso > 0 && $this->estado === Estado::Pendiente) {
                $this->estado = Estado::EnProgreso;
            }
        }

        // Solo al cambiar de estado: editar el título de una tarea antigua no le pone fechas.
        if ($this->isDirty('estado')) {
            if ($this->estado === Estado::EnProgreso) {
                $this->inicio_real ??= self::hoy();
            }

            if ($this->estado === Estado::Completado) {
                $this->fin_real ??= self::hoy();
            }
        }

        if ($this->estado === Estado::Pendiente) {
            $this->progreso = 0;
            $this->inicio_real = null;
        }

        if ($this->estado === Estado::Completado) {
            $this->progreso = 100;
        } else {
            $this->fin_real = null;
        }
    }
}
