<?php

namespace App\Support;

use App\Enums\Estado;
use App\Enums\Plazo;
use App\Models\RoadmapItem;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * En qué está cada persona que alguien puede seguir: el administrador, a todas;
 * los demás, a su grupo. Primero quien va con retraso.
 *
 * @phpstan-type Persona array{user: ?User, grupo: string, tareas: Collection<int, RoadmapItem>, abiertas: int, atrasadas: int}
 */
class EquipoEnMarcha
{
    public const SIN_GRUPO = 'Sin grupo';

    private const SIN_ASIGNAR = 'Sin asignar';

    /** @var Collection<int, Persona> */
    private Collection $personas;

    public function __construct(private User $quienMira)
    {
        $tareas = RoadmapItem::query()
            ->visiblesPara($quienMira)
            ->with(['proyecto', 'cambiosEstado'])
            ->porUrgencia()
            ->get()
            ->groupBy('responsable_id');

        $this->personas = User::query()
            ->where(fn ($query) => $query
                ->whereKey($tareas->keys()->filter())
                ->orWhere(fn ($query) => $query
                    ->practicantes()
                    ->when(! $quienMira->hasRole('admin'), fn ($query) => $query->where(fn ($query) => $query
                        ->whereKey($quienMira->id)
                        ->when($quienMira->grupo_id, fn ($query, $grupo) => $query->orWhere('grupo_id', $grupo))))))
            ->with(['grupo', 'roles'])
            ->orderBy('name')
            ->get()
            // Con sus tareas ya puestas, el tiempo de cada una no vuelve a consultarlas.
            ->each(fn (User $user) => $user->setRelation('tareas', $tareas->get($user->id, collect())))
            ->map(fn (User $user) => $this->persona($user, $user->grupo?->nombre ?? self::SIN_GRUPO, $user->tareas))
            ->when($tareas->get(''), fn (Collection $personas, Collection $sueltas) => $personas
                ->push($this->persona(null, self::SIN_ASIGNAR, $sueltas)))
            ->sortBy([
                fn (array $a, array $b) => ($b['user']?->is($quienMira)) <=> ($a['user']?->is($quienMira)),
                fn (array $a, array $b) => $b['atrasadas'] <=> $a['atrasadas'],
                fn (array $a, array $b) => $b['abiertas'] <=> $a['abiertas'],
            ])
            ->values();
    }

    /**
     * @return Collection<int, Persona>
     */
    public function personas(): Collection
    {
        return $this->personas;
    }

    public function hayTareas(): bool
    {
        return $this->personas->contains(fn (array $persona) => $persona['tareas']->isNotEmpty());
    }

    /**
     * Los grupos con alguien dentro, para elegir uno.
     *
     * @return array<int, string>
     */
    public function grupos(): array
    {
        return $this->personas
            ->pluck('grupo')
            ->unique()
            ->sortBy(fn (string $grupo) => [self::alFinal($grupo), Str::ascii($grupo)])
            ->values()
            ->all();
    }

    /**
     * Las personas que cumplen lo pedido, por grupos, cada una solo con las tareas que interesan.
     *
     * @return Collection<string, Collection<int, Persona>>
     */
    public function buscar(string $quienes, string $grupo, string $tareas, string $texto): Collection
    {
        $texto = self::sinAcentos($texto);

        return $this->personas
            ->filter(fn (array $persona) => $grupo === '' || $persona['grupo'] === $grupo)
            ->filter(fn (array $persona) => self::entra($persona, $quienes))
            ->map(function (array $persona) use ($tareas, $texto): array {
                // Al buscar a alguien interesan todas sus tareas, no solo las que lo nombran.
                $esQuien = $texto === '' || str_contains(self::sinAcentos($persona['user']?->name ?? self::SIN_ASIGNAR), $texto);

                return [
                    ...$persona,
                    'esQuien' => $esQuien,
                    'tareas' => $persona['tareas']
                        ->filter(fn (RoadmapItem $tarea) => self::interesa($tarea, $tareas))
                        ->filter(fn (RoadmapItem $tarea) => $esQuien
                            || str_contains(self::sinAcentos("{$tarea->titulo} {$tarea->proyecto->nombre}"), $texto))
                        ->values(),
                ];
            })
            // Quien está libre solo sale cuando se mira el trabajo abierto.
            ->filter(fn (array $persona) => $persona['tareas']->isNotEmpty()
                || ($persona['esQuien'] && $persona['abiertas'] === 0 && ($tareas === 'abiertas' || $quienes === 'libres')))
            ->groupBy('grupo')
            ->sortBy(fn (Collection $personas, string $grupo) => [
                self::alFinal($grupo),
                -$personas->sum('atrasadas'),
                Str::ascii($grupo),
            ]);
    }

    /**
     * Cuántas personas hay en cada situación.
     *
     * @return array{todos: int, atrasos: int, libres: int}
     */
    public function cuentas(string $grupo): array
    {
        $personas = $this->personas->filter(fn (array $persona) => $grupo === '' || $persona['grupo'] === $grupo);

        return collect(['todos', 'atrasos', 'libres'])
            ->mapWithKeys(fn (string $quienes) => [
                $quienes => $personas->filter(fn (array $persona) => self::entra($persona, $quienes))->count(),
            ])
            ->all();
    }

    /** «3 tareas atrasadas, de Iván y Luis». */
    public function titular(): string
    {
        $tarde = $this->personas->filter(fn (array $persona) => $persona['atrasadas'] > 0);
        $atrasadas = $tarde->sum('atrasadas');
        $cuantas = trans_choice('{1} 1 tarea atrasada|[2,*] :count tareas atrasadas', $atrasadas);

        return match (true) {
            $atrasadas === 0 => 'Ninguna tarea atrasada',
            $tarde->containsOneItem() && $tarde->first()['user'] === null => "{$cuantas}, sin asignar",
            $tarde->containsOneItem() && $tarde->first()['user']->is($this->quienMira) => "Tienes {$cuantas}",
            default => "{$cuantas}, de ".self::nombres($tarde->pluck('user')),
        };
    }

    /** «Hay 9 abiertas. Elena y Pablo no tienen ninguna.» */
    public function resumen(): string
    {
        $abiertas = $this->personas->sum('abiertas');
        $libres = $this->personas->filter(fn (array $persona) => $persona['user'] && $persona['abiertas'] === 0);

        return implode(' ', array_filter([
            trans_choice('{0} No hay ninguna abierta.|{1} Hay 1 abierta.|[2,*] Hay :count abiertas.', $abiertas),
            $abiertas && $libres->isNotEmpty()
                ? self::nombres($libres->pluck('user')).($libres->containsOneItem() ? ' no tiene ninguna.' : ' no tienen ninguna.')
                : null,
        ]));
    }

    /**
     * «Elena y Pablo». Con más de tres ya no se leen los nombres.
     *
     * @param  Collection<int, ?User>  $personas
     */
    public static function nombres(Collection $personas): string
    {
        return $personas->count() > 3
            ? "{$personas->count()} personas"
            : $personas
                ->map(fn (?User $user) => $user ? Str::before($user->name, ' ') : 'nadie')
                ->join(', ', ' y ');
    }

    /**
     * @return Persona
     */
    private function persona(?User $user, string $grupo, Collection $tareas): array
    {
        return [
            'user' => $user,
            'grupo' => $grupo,
            'tareas' => $tareas,
            'abiertas' => $tareas->whereIn('estado', Estado::abiertos())->count(),
            'atrasadas' => $tareas->filter->estaAtrasada()->count(),
        ];
    }

    private static function entra(array $persona, string $quienes): bool
    {
        return match ($quienes) {
            'atrasos' => $persona['atrasadas'] > 0,
            'libres' => $persona['user'] !== null && $persona['abiertas'] === 0,
            default => true,
        };
    }

    /**
     * @param  string  $cuales  «todas», un estado, un plazo de entrega o, si no se reconoce, las abiertas.
     */
    private static function interesa(RoadmapItem $tarea, string $cuales): bool
    {
        if ($cuales === 'todas') {
            return true;
        }

        if ($estado = Estado::tryFrom($cuales)) {
            return $tarea->estado === $estado;
        }

        return in_array($tarea->estado, Estado::abiertos(), true)
            && (Plazo::tryFrom($cuales)?->incluye($tarea->fecha_fin) ?? true);
    }

    private static function alFinal(string $grupo): int
    {
        return match ($grupo) {
            self::SIN_ASIGNAR => 2,
            self::SIN_GRUPO => 1,
            default => 0,
        };
    }

    private static function sinAcentos(string $texto): string
    {
        return Str::lower(Str::ascii(trim($texto)));
    }
}
