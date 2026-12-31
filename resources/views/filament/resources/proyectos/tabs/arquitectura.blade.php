@if ($tab === 'arquitectura')
    {{-- ARQUITECTURA --}}
    <x-filament::section>

        <x-slot name="heading">
            Arquitectura
        </x-slot>

        {{-- DIAGRAMA --}}
        @if ($this->record->arquitectura_url)
            <a href="{{ $this->record->arquitectura_url }}" target="_blank"
                class="
            flex
            items-center
            justify-between

            rounded-xl
            border
            border-gray-200 dark:border-gray-800

            p-4

            hover:border-primary-500
            transition
        ">
                <span>
                    🏗️ Diagrama de arquitectura
                </span>

                <span class="text-primary-600 dark:text-primary-400">
                    Abrir →
                </span>

            </a>
        @endif

        {{-- DOCUMENTO --}}
        @if ($this->record->arquitectura_archivo)
            <div
                class="
                    mt-4

                    flex
                    items-center
                    justify-between

                    rounded-xl
                    border
                    border-gray-200 dark:border-gray-800

                    p-4
                ">
                <span>
                    📄 Documento de arquitectura
                </span>

                <a href="{{ route('archivos.ver', $this->record->arquitectura_archivo) }}" target="_blank"
                    class="text-primary-600 dark:text-primary-400">
                    Abrir →
                </a>

            </div>
        @endif

        {{-- DESCRIPCIÓN --}}
        @if ($this->record->tiene_arquitectura)
            <div
                class="
            mt-6

            prose
            dark:prose-invert
            max-w-none
        ">
                {!! str($this->record->arquitectura_descripcion)->sanitizeHtml() !!}
            </div>
        @else
            <div
                class="
                    mt-6

                    rounded-xl
                    border-2
                    border-dashed
                    border-gray-300 dark:border-gray-700

                    p-10

                    text-center
                    text-gray-500
                ">
                <div class="text-5xl mb-3">
                    🏗️
                </div>

                <div class="font-medium text-lg">
                    Arquitectura no documentada
                </div>

                <div class="text-sm mt-2">
                    No existe documentación de arquitectura registrada.
                </div>

            </div>
        @endif

    </x-filament::section>

@endif
