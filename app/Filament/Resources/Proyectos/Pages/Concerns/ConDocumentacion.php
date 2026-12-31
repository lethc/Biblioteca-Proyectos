<?php

namespace App\Filament\Resources\Proyectos\Pages\Concerns;

use App\Models\Pagina;
use App\Models\PaginaVersion;
use Filament\Actions\Action;
use Filament\Forms\Components\MarkdownEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Url;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

/**
 * El README y las páginas de un proyecto, en su ficha: todos las leen y su equipo las edita.
 */
trait ConDocumentacion
{
    /** La página abierta; sin ella se muestra el README. */
    #[Url]
    public ?int $pagina = null;

    /** Una versión anterior, si se está mirando el historial. */
    #[Url]
    public ?int $version = null;

    /** La última versión que había al abrir el editor. */
    public ?int $versionAlAbrir = null;

    /**
     * Las páginas y los apartados se abren sin salir de la ficha.
     */
    public function abrirPagina(?int $pagina = null, ?int $version = null): void
    {
        $this->unmountAction();
        $this->mostrar($pagina, $version);
    }

    private function mostrar(?int $pagina = null, ?int $version = null): void
    {
        $this->pagina = $pagina;
        $this->version = $version;

        // Desde el final de una página larga, la siguiente se abriría por la mitad.
        $this->js("const texto = document.getElementById('texto-documentacion'); if (texto?.getBoundingClientRect().top < 0) texto.scrollIntoView()");
    }

    public function paginaActual(): ?Pagina
    {
        return $this->pagina
            ? $this->record->paginas()->findOrFail($this->pagina)
            : $this->record->readme()->first();
    }

    public function versionActual(): ?PaginaVersion
    {
        return $this->version
            ? $this->paginaActual()?->versiones()->findOrFail($this->version)
            : null;
    }

    /**
     * El texto de la página abierta. Si el README empieza con el nombre del
     * proyecto, se quita: ya es el título de la ficha.
     */
    protected function textoDePagina(): ?string
    {
        $pagina = $this->paginaActual();
        $texto = ($this->versionActual() ?? $pagina)?->contenido;

        return $pagina?->es_readme
            ? preg_replace('/\A\s*#[ \t]+'.preg_quote($this->record->nombre, '/').'[ \t]*(\R|\z)/iu', '', (string) $texto)
            : $texto;
    }

    public function puedeEditarDocumentacion(): bool
    {
        return Auth::user()->can('update', $this->record);
    }

    public function urlDe(?Pagina $pagina = null, ?PaginaVersion $version = null): string
    {
        return static::getUrl(array_filter([
            'record' => $this->record,
            'tab' => 'documentacion',
            'pagina' => $pagina?->es_readme ? null : $pagina?->id,
            'version' => $version?->id,
        ]));
    }

    public function nuevaPaginaAction(): Action
    {
        return Action::make('nuevaPagina')
            ->label('Nueva página')
            ->icon('heroicon-m-plus')
            ->link()
            ->color('gray')
            ->authorize(fn () => $this->puedeEditarDocumentacion())
            ->schema(fn () => $this->camposDePagina())
            ->slideOver()
            ->modalWidth('5xl')
            ->modalSubmitActionLabel('Crear página')
            ->action(function (array $data): void {
                $pagina = $this->record->paginas()->create($data);

                $this->avisar('Página creada');
                $this->mostrar($pagina->id);
            });
    }

    public function recuperarAction(): Action
    {
        return Action::make('recuperar')
            ->label('Recuperar una página')
            ->icon('heroicon-m-arrow-uturn-left')
            ->link()
            ->color('gray')
            ->authorize(fn () => $this->puedeEditarDocumentacion())
            ->visible(fn () => $this->record->paginas()->onlyTrashed()->exists())
            ->schema([
                Select::make('pagina')
                    ->label('Página eliminada')
                    ->options(fn () => $this->record->paginas()->onlyTrashed()->pluck('titulo', 'id'))
                    ->required(),
            ])
            ->modalWidth('md')
            ->modalSubmitActionLabel('Recuperar')
            ->action(function (array $data): void {
                $pagina = $this->record->paginas()->onlyTrashed()->findOrFail($data['pagina']);
                $pagina->restore();

                $this->avisar('Página recuperada');
                $this->mostrar($pagina->id);
            });
    }

    public function editarPaginaAction(): Action
    {
        return Action::make('editarPagina')
            ->label(fn () => $this->paginaActual() ? 'Editar página' : 'Escribir el README')
            ->icon('heroicon-o-pencil-square')
            ->authorize(fn () => $this->puedeEditarDocumentacion())
            ->modalHeading(fn () => 'Editar «'.($this->paginaActual()->titulo ?? 'README').'»')
            ->schema(fn () => $this->camposDePagina(conTitulo: $this->paginaActual()?->es_readme === false))
            ->fillForm(function (): array {
                $pagina = $this->paginaActual();
                $this->versionAlAbrir = $pagina?->ultimaVersion?->id;

                return [
                    'titulo' => $pagina?->titulo,
                    'contenido' => $pagina ? $pagina->contenido : $this->record->plantillaReadme(),
                ];
            })
            ->slideOver()
            ->modalWidth('5xl')
            ->modalSubmitActionLabel('Guardar')
            ->action(function (array $data, Action $action): void {
                $pagina = $this->paginaActual();
                $ultima = $pagina?->ultimaVersion;

                if ($ultima?->id !== $this->versionAlAbrir) {
                    $this->versionAlAbrir = $ultima?->id;

                    Notification::make()
                        ->title('Alguien ha guardado esta página mientras la editabas')
                        ->body('Tu texto sigue aquí. Si vuelves a guardar, reemplazará el suyo, que quedará en el historial.')
                        ->warning()
                        ->persistent()
                        ->send();

                    $action->halt();
                }

                $pagina
                    ? $pagina->update($data)
                    : $this->record->paginas()->create([...$data, 'titulo' => 'README', 'es_readme' => true]);

                $this->avisar('Página guardada');
            });
    }

    public function historialAction(): Action
    {
        return Action::make('historial')
            ->label('Historial')
            ->icon('heroicon-o-clock')
            ->color('gray')
            ->slideOver()
            ->modalWidth('md')
            ->modalHeading('Historial de cambios')
            ->modalContent(fn () => view('filament.resources.proyectos.partials.historial-pagina', [
                'pagina' => $this->paginaActual(),
                'versiones' => $this->paginaActual()->versiones()->with('usuario')->get(),
            ]))
            ->modalSubmitAction(false)
            ->modalCancelActionLabel('Cerrar');
    }

    public function restaurarAction(): Action
    {
        return Action::make('restaurar')
            ->label('Recuperar esta versión')
            ->icon('heroicon-o-arrow-uturn-left')
            ->authorize(fn () => $this->puedeEditarDocumentacion())
            ->requiresConfirmation()
            ->modalDescription('Pasará a ser la versión actual. La que hay ahora seguirá en el historial.')
            ->modalSubmitActionLabel('Recuperar')
            ->action(function (): void {
                $pagina = $this->paginaActual();
                $pagina->update($this->versionActual()->only(['titulo', 'contenido']));

                $this->avisar('Versión recuperada');
                $this->mostrar($pagina->es_readme ? null : $pagina->id);
            });
    }

    public function subirAction(): Action
    {
        return $this->moverAction('subir', 'Subir en la lista', 'heroicon-o-arrow-up', -1);
    }

    public function bajarAction(): Action
    {
        return $this->moverAction('bajar', 'Bajar en la lista', 'heroicon-o-arrow-down', 1);
    }

    public function eliminarAction(): Action
    {
        return Action::make('eliminar')
            ->label('Eliminar')
            ->icon('heroicon-o-trash')
            ->color('danger')
            ->authorize(fn () => $this->puedeEditarDocumentacion() && $this->paginaActual()?->es_readme === false)
            ->requiresConfirmation()
            ->modalHeading(fn () => "¿Eliminar «{$this->paginaActual()->titulo}»?")
            ->modalDescription('Podrás devolverla a su sitio con «Recuperar una página».')
            ->modalSubmitActionLabel('Eliminar')
            ->action(function (): void {
                $this->paginaActual()->delete();

                $this->avisar('Página eliminada');
                $this->mostrar();
            });
    }

    private function moverAction(string $nombre, string $etiqueta, string $icono, int $direccion): Action
    {
        return Action::make($nombre)
            ->label($etiqueta)
            ->icon($icono)
            ->color('gray')
            ->authorize(fn () => $this->puedeEditarDocumentacion() && $this->paginaActual()?->es_readme === false)
            ->action(fn () => $this->paginaActual()->mover($direccion));
    }

    /**
     * @return array<int, TextInput|MarkdownEditor>
     */
    private function camposDePagina(bool $conTitulo = true): array
    {
        return [
            ...($conTitulo ? [
                TextInput::make('titulo')
                    ->label('Título')
                    ->required()
                    ->maxLength(255),
            ] : []),

            MarkdownEditor::make('contenido')
                ->label('Contenido')
                ->helperText('Se escribe en Markdown. Las imágenes se pueden arrastrar o pegar.')
                ->minHeight('24rem')
                ->maxLength(200000)
                // Aquí Ctrl+K pone un enlace: que no llegue al atajo del buscador.
                ->extraAttributes(['x-on:keydown.ctrl.k.stop' => '', 'x-on:keydown.meta.k.stop' => ''])
                // Las imágenes se entregan solo a quien ha iniciado sesión, como el resto de archivos.
                ->saveUploadedFileAttachmentUsing(fn (TemporaryUploadedFile $file) => $file->store(
                    'proyectos/documentacion/'.$this->record->id,
                    'archivos',
                ))
                ->getFileAttachmentUrlUsing(fn (string $file) => route('archivos.ver', $file, absolute: false)),
        ];
    }

    private function avisar(string $titulo): void
    {
        Notification::make()->title($titulo)->success()->send();
    }
}
