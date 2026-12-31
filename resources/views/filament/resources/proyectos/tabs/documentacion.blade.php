@if ($tab === 'documentacion')
    {{-- DOCUMENTACIÓN --}}
    <x-filament::section>

        <x-slot name="heading">
            📚 Documentación
        </x-slot>

        <div class="grid gap-6 md:grid-cols-3">

            {{-- Wiki --}}
            <div class="rounded-xl border border-gray-800">

                <div class="border-b border-gray-800 p-4 font-semibold ">
                    Wiki
                </div>

                <div class="p-6">

                    @if ($this->record->wiki_url)
                        <a href="{{ $this->record->wiki_url }}" target="_blank"
                            class="text-primary-400 hover:underline">
                            Abrir Wiki →
                        </a>
                    @else
                        <div
                            class="
                        rounded-lg
                        border-2
                        border-dashed
                        border-gray-700
                        p-6
                        text-center
                        text-gray-500
                    ">
                            📖

                            <div class="mt-2">
                                Wiki no registrada
                            </div>

                        </div>
                    @endif

                </div>

            </div>
            <div class="rounded-xl border border-gray-800">

                <div class="border-b border-gray-800 p-4 font-semibold">
                    Manual Técnico
                </div>

                <div class="p-6">

                    @if ($this->record->manual_tecnico)
                        <a href="{{ route('archivos.ver', $this->record->manual_tecnico) }}" target="_blank"
                            class="text-primary-400 hover:underline">
                            Descargar →
                        </a>
                    @else
                        <div
                            class="
                        rounded-lg
                        border-2
                        border-dashed
                        border-gray-700
                        p-6
                        text-center
                        text-gray-500
                    ">
                            🛠️

                            <div class="mt-2">
                                Manual técnico no disponible
                            </div>

                        </div>
                    @endif

                </div>

            </div>
            <div class="rounded-xl border border-gray-800">

                <div class="border-b border-gray-800 p-4 font-semibold">
                    Manual Usuario
                </div>

                <div class="p-6">

                    @if ($this->record->manual_usuario)
                        <a href="{{ route('archivos.ver', $this->record->manual_usuario) }}" target="_blank"
                            class="text-primary-400 hover:underline">
                            Descargar →
                        </a>
                    @else
                        <div
                            class="
                        rounded-lg
                        border-2
                        border-dashed
                        border-gray-700
                        p-6
                        text-center
                        text-gray-500
                    ">
                            👤

                            <div class="mt-2">
                                Manual de usuario no disponible
                            </div>

                        </div>
                    @endif

                </div>

            </div>
        </div>

    </x-filament::section>

@endif
