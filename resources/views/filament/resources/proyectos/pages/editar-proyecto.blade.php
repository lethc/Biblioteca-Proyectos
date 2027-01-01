<x-filament-panels::page>
    <form id="form" wire:submit="save" class="hoja-de-proyecto editar-proyecto" x-data="{
        abiertos: @js($abiertos),
        guardado: {},
        activo: 'resumen',

        init() {
            this.recordar()
            this.$wire.$watch('savedDataHash', () => this.recordar())

            const pedido = new URLSearchParams(location.search).get('tab')
            if (pedido && pedido !== 'resumen') {
                // Los editores de texto cambian de alto al cargar.
                this.$nextTick(() => this.ir(pedido, 'instant'))
                setTimeout(() => scrollY === this.ultimo && this.ir(pedido, 'instant'), 600)
            }
            this.situar()

            // En el móvil el índice es una fila: que se vea siempre el apartado en el que se está.
            this.$watch('activo', () => this.$nextTick(() => {
                const fila = this.$refs.indice, enlace = fila.querySelector('[aria-current]')
                enlace && fila.scrollTo({ left: enlace.offsetLeft - 16, behavior: 'smooth' })
            }))
        },

        ir(clave, modo = null) {
            document.getElementById(clave)?.scrollIntoView(modo ? { behavior: modo } : {})
            this.ultimo = scrollY
        },

        situar() {
            const apartados = [...this.$root.querySelectorAll('.fi-sc-section[id]')]
            const alFinal = innerHeight + scrollY >= document.documentElement.scrollHeight - 4
            this.activo = (alFinal ? apartados.at(-1) : apartados.findLast((e) => e.getBoundingClientRect().top < 180) ?? apartados[0])?.id
        },

        abrir(campo, foco) {
            this.abiertos[campo] = true
            this.$nextTick(() => document.getElementById('form.' + foco)?.focus())
        },

        {{-- Un campo vacío puede llegar como null, '' o una lista sin nada, y los archivos cambian de clave. --}}
        huella(valor) {
            const limpio = valor && typeof valor === 'object' ? Object.values(valor) : valor
            return limpio === null || limpio === undefined || limpio === '' || limpio.length === 0
                ? '' : JSON.stringify(limpio, (_, v) => typeof v === 'number' ? String(v) : v)
        },

        recordar() {
            this.guardado = Object.fromEntries(Object.entries(this.$wire.data).map(([campo, valor]) => [campo, this.huella(valor)]))
        },

        get cambios() {
            return Object.entries(this.$wire.data).filter(([campo, valor]) => this.huella(valor) !== (this.guardado[campo] ?? '')).length
        },
    }" x-on:scroll.window.throttle.100ms="situar()">

        <nav aria-label="Apartados" x-ref="indice">
            @foreach ($apartados as $clave => [$nombre, $estado])
                <a href="#{{ $clave }}" x-on:click.prevent="ir('{{ $clave }}')" x-bind:aria-current="activo === '{{ $clave }}' ? 'true' : null">
                    <span class="nombre">{{ $nombre }}</span>
                    <span class="suave">{{ $estado }}</span>
                </a>
            @endforeach
        </nav>

        <div class="hoja">
            {{ $this->form }}

            @if ($this->deleteAction->isVisible())
                <div class="borrar">{{ $this->deleteAction }}</div>
            @endif
        </div>

        <div class="barra-de-guardar">
            <p role="status" ><span x-text="cambios === 0 ? 'Sin cambios' : cambios === 1 ? '1 cambio' : cambios + ' cambios'">Sin cambios</span><span class="max-sm:sr-only" x-show="cambios" x-cloak> sin guardar</span></p>
            <div x-show="cambios" x-cloak>{{ $this->descartarAction }}</div>
            <x-filament::button type="submit" form="form" :key-bindings="['mod+s']">Guardar cambios</x-filament::button>
        </div>
    </form>
</x-filament-panels::page>
