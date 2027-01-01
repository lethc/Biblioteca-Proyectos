<?php

namespace App\Filament\Pages;

use App\Models\Tecnologia;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Concerns\HasUnsavedDataChangesAlert;
use Filament\Pages\Page;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;

class MiPerfil extends Page implements HasForms
{
    use HasUnsavedDataChangesAlert;
    use InteractsWithForms;

    /** Lo que se edita por separado, con sus campos. */
    private const APARTADOS = [
        'foto' => ['avatar'],
        'contacto' => ['telefono', 'github_url'],
        'bio' => ['bio'],
        'tecnologias' => ['tecnologias'],
        'experiencia' => ['experiencia'],
    ];

    private const MAXIMO_OBJETIVOS = 20;

    protected string $view = 'filament.pages.mi-perfil';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedUserCircle;

    protected static ?string $navigationLabel = 'Mi perfil';

    protected static string|\UnitEnum|null $navigationGroup = 'General';

    protected static ?string $title = 'Mi perfil';

    public ?array $data = [];

    /** El apartado abierto para editar. */
    #[Locked]
    public ?string $editando = null;

    public string $objetivo = '';

    #[Locked]
    public ?int $objetivoEditando = null;

    public string $textoEditando = '';

    public static function shouldRegisterNavigation(): bool
    {
        return ! Auth::user()?->hasRole('admin');
    }

    /** El título de la página es el nombre de la persona. */
    public function getHeading(): string
    {
        return '';
    }

    public function mount(): void
    {
        $this->form->fill();
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                $this->apartado('foto', [
                    FileUpload::make('avatar')
                        ->hiddenLabel()
                        ->label('Foto')
                        ->helperText('JPG, PNG o WebP de hasta 2 MB. Sin foto se ven tus iniciales.')
                        ->avatar()
                        ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                        ->maxSize(2048)
                        ->imageEditor()
                        ->circleCropper()
                        ->disk('archivos')
                        ->directory('avatares')
                        ->preventFilePathTampering(allowFilePathUsing: fn (string $file): bool => $file === Auth::user()->avatar),
                ]),
                $this->apartado('contacto', [
                    TextInput::make('telefono')
                        ->label('WhatsApp')
                        ->tel()
                        ->placeholder('+51987654321'),

                    TextInput::make('github_url')
                        ->label('GitHub')
                        ->url()
                        ->placeholder('https://github.com/usuario'),
                ])->columns(['sm' => 2]),
                $this->apartado('bio', [
                    $this->editor('bio', 'Biografía', 'Qué estudias y qué te interesa. Es lo primero que se lee de ti en Compañeros.'),
                ]),
                $this->apartado('tecnologias', [
                    Select::make('tecnologias')
                        ->hiddenLabel()
                        ->label('Tecnologías')
                        ->multiple()
                        ->preload()
                        ->allowHtml()
                        ->searchable()
                        ->options(
                            Tecnologia::all()
                                ->mapWithKeys(function ($tecnologia) {

                                    return [
                                        $tecnologia->id => '
                                            <div class="flex items-center gap-2">
                                                <img
                                                    src="'.e($tecnologia->icon_url).'"
                                                    class="h-4 w-4"
                                                >
                                                <span>'.e($tecnologia->nombre).'</span>
                                            </div>
                                        ',
                                    ];

                                })
                        )
                        ->createOptionForm([

                            TextInput::make('nombre')
                                ->required()
                                ->maxLength(255),

                        ])
                        ->createOptionUsing(function (array $data) {
                            $nombre = trim($data['nombre']);
                            $slug = str($nombre)
                                ->lower()
                                ->replace(' ', '-')
                                ->value();
                            $tecnologia = Tecnologia::firstOrCreate(
                                ['slug' => $slug],
                                [
                                    'nombre' => $nombre,
                                ]
                            );

                            return $tecnologia->id;
                        }),
                ]),
                $this->apartado('experiencia', [
                    $this->editor('experiencia', 'Experiencia', 'Dónde has trabajado y qué has hecho, también en clase.'),
                ]),
            ])
            ->columns(1);
    }

    /** @param  array<int, Component>  $campos */
    private function apartado(string $nombre, array $campos): Group
    {
        return Group::make($campos)->visible(fn (): bool => $this->editando === $nombre);
    }

    private function editor(string $campo, string $nombre, string $ejemplo): RichEditor
    {
        return RichEditor::make($campo)
            ->hiddenLabel()
            ->label($nombre)
            ->placeholder($ejemplo)
            ->toolbarButtons(['bold', 'italic', 'h2', 'bulletList', 'orderedList', 'link']);
    }

    public function editar(string $apartado): void
    {
        abort_unless(isset(self::APARTADOS[$apartado]), 404);

        if ($apartado === $this->editando) {
            return;
        }

        if ($this->editando && $this->hayCambios()) {
            Notification::make()
                ->title('Tienes cambios sin guardar')
                ->body('Guárdalos o cancélalos antes de editar otro apartado.')
                ->warning()
                ->send();

            return;
        }

        $this->abrir($apartado);
    }

    public function cancelar(): void
    {
        $this->abrir(null);
    }

    public function save(): void
    {
        if (! $this->editando) {
            return;
        }

        $user = Auth::user();
        $validados = $this->form->getState();

        if ($this->editando === 'tecnologias') {
            $user->tecnologias()->sync($validados['tecnologias'] ?? []);
        } else {
            $user->update(collect(self::APARTADOS[$this->editando])
                ->mapWithKeys(fn (string $campo): array => [
                    $campo => in_array($campo, ['bio', 'experiencia']) ? $this->textoDelEditor($campo) : ($validados[$campo] ?? null),
                ])
                ->all());
        }

        if ($this->editando === 'foto') {
            // La foto también sale en el menú de arriba.
            $this->dispatch('refresh-topbar');
        }

        $this->abrir(null);

        Notification::make()
            ->title('Perfil actualizado')
            ->success()
            ->send();
    }

    public function marcarObjetivo(int $indice): void
    {
        $this->cambiarObjetivos(function (array $objetivos) use ($indice): array {
            if (isset($objetivos[$indice])) {
                $objetivos[$indice]['cumplido'] = ! ($objetivos[$indice]['cumplido'] ?? false);
            }

            return $objetivos;
        });
    }

    public function crearObjetivo(): void
    {
        $this->objetivo = trim($this->objetivo);
        $this->validate(['objetivo' => ['required', 'max:255']], attributes: ['objetivo' => 'objetivo']);

        if (count(Auth::user()->objetivos ?? []) >= self::MAXIMO_OBJETIVOS) {
            $this->addError('objetivo', 'Ya tienes '.self::MAXIMO_OBJETIVOS.' objetivos. Quita alguno para añadir otro.');

            return;
        }

        $this->cambiarObjetivos(fn (array $objetivos): array => [...$objetivos, ['texto' => $this->objetivo, 'cumplido' => false]]);
        $this->objetivo = '';
    }

    public function editarObjetivo(int $indice): void
    {
        $objetivo = Auth::user()->objetivos[$indice] ?? null;

        $this->resetErrorBag('textoEditando');
        $this->objetivoEditando = $objetivo ? $indice : null;
        $this->textoEditando = $objetivo['texto'] ?? '';
    }

    public function guardarObjetivo(): void
    {
        // Al pulsar Intro el campo se cierra y, al perder el foco, vuelve a llamar.
        if ($this->objetivoEditando === null) {
            return;
        }

        $this->textoEditando = trim($this->textoEditando);
        $this->validate(['textoEditando' => ['required', 'max:255']], attributes: ['textoEditando' => 'objetivo']);

        $this->cambiarObjetivos(function (array $objetivos): array {
            if (isset($objetivos[$this->objetivoEditando])) {
                $objetivos[$this->objetivoEditando]['texto'] = $this->textoEditando;
            }

            return $objetivos;
        });
        $this->cancelarObjetivo();
    }

    public function cancelarObjetivo(): void
    {
        $this->reset('objetivoEditando', 'textoEditando');
        $this->resetErrorBag('textoEditando');
    }

    public function quitarObjetivo(int $indice): void
    {
        $this->cambiarObjetivos(function (array $objetivos) use ($indice): array {
            unset($objetivos[$indice]);

            return $objetivos;
        });
        // Los que van detrás cambian de sitio.
        $this->cancelarObjetivo();
    }

    /** Cada cambio en los objetivos se guarda al momento. */
    private function cambiarObjetivos(callable $cambio): void
    {
        $user = Auth::user();
        $user->update(['objetivos' => array_values($cambio($user->objetivos ?? []))]);
    }

    private function abrir(?string $apartado): void
    {
        $user = Auth::user();
        $this->editando = $apartado;
        $this->resetErrorBag();

        $this->form->fill(collect(self::APARTADOS[$apartado] ?? [])
            ->mapWithKeys(fn (string $campo): array => [
                $campo => $campo === 'tecnologias' ? $user->tecnologias()->pluck('tecnologias.id')->all() : $user->{$campo},
            ])
            ->all());
        $this->rememberData();
    }

    /** La misma cuenta que hace el navegador para avisar al salir. */
    private function hayCambios(): bool
    {
        $antes = $this->savedDataHash;
        $this->rememberData();
        $ahora = $this->savedDataHash;
        $this->savedDataHash = $antes;

        return $antes !== $ahora;
    }

    /**
     * Se guarda el documento del editor, no su HTML: así vuelve a abrirse igual.
     */
    private function textoDelEditor(string $campo): ?string
    {
        $documento = $this->data[$campo] ?? null;

        return is_array($documento) ? json_encode($documento) : $documento;
    }

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        $user = Auth::user()->load('grupo', 'tecnologias');
        $falta = collect($user->camposPerfilPendientes())
            ->map(fn (string $campo) => in_array($campo, ['GitHub', 'WhatsApp']) ? $campo : Str::lower($campo));

        return [
            'record' => $user,
            'aviso' => 'Así te ven '.($user->grupo ? 'tu grupo, ' : '').'la gente de tus proyectos y el administrador. '
                .($falta->isEmpty() ? 'Tu perfil está completo.' : 'Te falta: '.$falta->join(', ', ' y ').'.'),
        ];
    }
}
