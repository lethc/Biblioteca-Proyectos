@props([
    'columnas',
    // La relación de cada columna con sus tarjetas: «usuarios» o «proyectos».
    'relacion',
    'sueltas',
    'sinColumna',
    // Los textos y enlaces que cambian de una página a otra.
    'buscar',
    'varias',
    'vacia',
    'bandejaVacia',
    'sacar',
    'abrir',
    'url',
    // La vista con las opciones del menú de cada columna.
    'menu',
])

@php($hayQueBuscar = fn ($tarjeta) => \Illuminate\Support\Str::lower(\Illuminate\Support\Str::ascii($tarjeta->nombre ?? $tarjeta->name)))

{{-- Las tarjetas son casillas: con el teclado o en el móvil se eligen y se pulsa el destino, sin arrastrar. --}}
<div class="tablero" x-data="{
    buscar: '',
    elegidas: [],
    arrastradas: [],
    moviendo: [],
    sobre: null,
    get termino() { return this.buscar.trim().normalize('NFD').replace(/\p{M}/gu, '').toLowerCase() },
    get unica() { return this.elegidas.length === 1 ? this.tarjeta(this.elegidas[0])?.dataset : null },
    get hayResultados() { return [...this.$root.querySelectorAll('[data-tarjeta]')].some((tarjeta) => tarjeta.dataset.buscar.includes(this.termino)) },
    tarjeta(id) { return this.$root.querySelector(`[data-tarjeta='${id}']`) },
    yaEstan(ids, columna) { return ids.every((id) => this.tarjeta(id)?.closest('[data-columna]').dataset.columna === columna) },
    coger(evento, id) {
        const ids = this.elegidas.includes(id) ? [...this.elegidas] : [id]
        const imagen = this.tarjeta(id).cloneNode(true)
        imagen.removeAttribute('data-tarjeta')
        imagen.setAttribute('x-ignore', '')
        imagen.classList.add('en-vuelo')
        imagen.style.width = this.tarjeta(id).offsetWidth + 'px'
        if (ids.length > 1) imagen.dataset.cuantas = ids.length
        document.body.append(imagen)
        evento.dataTransfer.setDragImage(imagen, 32, 24)
        evento.dataTransfer.effectAllowed = 'move'
        evento.dataTransfer.setData('text/plain', this.tarjeta(id).dataset.nombre)
        // El navegador necesita la tarjeta intacta hasta que empieza a moverse.
        setTimeout(() => { imagen.remove(); this.arrastradas = ids })
    },
    encima(evento) {
        if (! this.arrastradas.length) return
        this.sobre = evento.target.closest('[data-columna]')?.dataset.columna ?? null
        if (this.sobre !== null) evento.preventDefault()
    },
    soltar(evento) {
        if (! this.arrastradas.length || this.sobre === null) return
        evento.preventDefault()
        this.mover(this.arrastradas, this.sobre)
    },
    async mover(ids, columna) {
        ids = [...ids]
        if (this.moviendo.length || this.yaEstan(ids, columna)) return
        this.moviendo = ids
        try {
            await this.$wire.moverVarias(ids, columna === '' ? null : Number(columna))
            this.elegidas = this.elegidas.filter((id) => ! ids.includes(id))
        } finally {
            this.moviendo = []
        }
    },
}"
    x-on:dragenter="encima($event)" x-on:dragover="encima($event)" x-on:drop="soltar($event)" x-on:dragend="arrastradas = []; sobre = null" x-on:keydown.escape="elegidas = []">
    <div class="arriba">
        <x-filament::input.wrapper prefix-icon="heroicon-m-magnifying-glass" inline-prefix>
            <x-filament::input inline-prefix type="search" x-model="buscar" :placeholder="$buscar" :aria-label="$buscar" />
        </x-filament::input.wrapper>
        <p class="suave">
            <span class="con-raton">Arrastra una tarjeta, o elige varias y muévelas juntas.</span>
            <span class="con-dedo">Toca las tarjetas que quieras mover y elige su destino.</span>
        </p>
    </div>

    <p class="suave" role="status"><span x-cloak x-show="termino && ! hayResultados">Nada coincide con la búsqueda.</span></p>

    <div class="columnas">
        <section @class(['bandeja', 'vacia' => $sueltas->isEmpty()]) wire:key="bandeja" data-columna="" x-bind:class="{ 'destino': sobre === '' }">
            <header>
                <h2>{{ $sinColumna }}</h2>
                @if ($sueltas->isNotEmpty())
                    <span class="suave">{{ $sueltas->count() }}</span>
                @endif
            </header>
            @if ($sueltas->isEmpty())
                <p class="suave">{{ $bandejaVacia }}</p>
            @else
                <ul>
                    @foreach ($sueltas as $tarjeta)
                        @include('components.tablero.tarjeta')
                    @endforeach
                </ul>
            @endif
            <p class="suave con-raton sacar">{{ $sacar }}</p>
        </section>

        <div class="rejilla">
            @foreach ($columnas as $columna)
                <section wire:key="columna-{{ $columna->id }}" data-columna="{{ $columna->id }}" x-bind:class="{ 'destino': sobre === '{{ $columna->id }}' }">
                    <header>
                        <h2><x-muestra-de-color :color="$columna->color" />{{ $columna->nombre }}</h2>
                        <span class="suave">{{ $columna->{$relacion}->count() }}</span>
                        <x-filament::dropdown placement="bottom-end" teleport>
                            <x-slot name="trigger">
                                <x-filament::icon-button icon="heroicon-m-ellipsis-horizontal" color="gray" size="sm" label="Opciones de {{ $columna->nombre }}" />
                            </x-slot>
                            <x-filament::dropdown.list>
                                @include($menu)
                            </x-filament::dropdown.list>
                        </x-filament::dropdown>
                    </header>
                    @if ($columna->{$relacion}->isEmpty())
                        <p class="suave">{{ $vacia }}</p>
                    @else
                        <ul>
                            @foreach ($columna->{$relacion} as $tarjeta)
                                @include('components.tablero.tarjeta')
                            @endforeach
                        </ul>
                    @endif
                </section>
            @endforeach
        </div>
    </div>

    <div class="mover" role="region" aria-label="Mover lo elegido" x-cloak x-show="elegidas.length">
        <p><b x-text="unica ? unica.nombre : `${elegidas.length} {{ $varias }}`"></b> <span class="suave">Mover a</span></p>
        <div class="destinos">
            @foreach ($columnas as $columna)
                <x-filament::button size="sm" color="gray" wire:key="destino-{{ $columna->id }}" x-show="! yaEstan(elegidas, '{{ $columna->id }}')" x-on:click="mover(elegidas, '{{ $columna->id }}')">
                    <x-muestra-de-color :color="$columna->color" />{{ $columna->nombre }}
                </x-filament::button>
            @endforeach
            <x-filament::button size="sm" color="gray" wire:key="destino-ninguno" x-show="! yaEstan(elegidas, '')" x-on:click="mover(elegidas, '')">{{ $sinColumna }}</x-filament::button>
        </div>
        <div class="salir">
            <a x-show="unica" x-bind:href="unica?.url">{{ $abrir }}</a>
            <x-filament::icon-button icon="heroicon-m-x-mark" color="gray" label="No mover nada" x-on:click="elegidas = []" />
        </div>
    </div>
</div>
