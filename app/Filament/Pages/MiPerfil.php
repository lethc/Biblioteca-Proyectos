<?php

namespace App\Filament\Pages;

use App\Models\Tecnologia;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;

class MiPerfil extends Page implements HasForms
{
    use InteractsWithForms;

    protected string $view = 'filament.pages.mi-perfil';

    protected static string|\BackedEnum|null $navigationIcon =
        Heroicon::OutlinedUserCircle;

    protected static ?string $navigationLabel = 'Mi perfil';

    protected static string|\UnitEnum|null $navigationGroup =
        'General';

    protected static ?string $title = 'Mi perfil';

    public static function shouldRegisterNavigation(): bool
    {
        return ! Auth::user()?->hasRole('admin');
    }

    public ?array $data = [];

    public function getMaxContentWidth(): ?string
    {
        return '4xl';
    }

    public function mount(): void
    {
        $user = Auth::user();

        $this->form->fill([
            'avatar' => $user->avatar,
            'github_url' => $user->github_url,
            'bio' => $user->bio,
            'experiencia' => $user->experiencia,
            'telefono' => $user->telefono,
            'tecnologias' => $user->tecnologias
                ->pluck('id')
                ->toArray(),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make('Perfil profesional')
                    // ->headerActions([
                    //
                    //     Action::make('verPerfil')
                    //         ->label('Ver')
                    //         ->icon(Heroicon::OutlinedEye)
                    //         ->color('gray')
                    //         ->url(fn () => route(
                    //             'filament.admin.resources.practicantes.view',
                    //             Auth::id(),
                    //         )),
                    //     // ->openUrlInNewTab(),
                    //
                    // ])
                    ->footerActions([
                        Action::make('save')
                            ->label('Guardar perfil')
                            ->submit('save')
                            ->color('primary'),
                    ])
                    ->compact()
                    ->schema([

                        // FileUpload::make('avatar')
                        //     ->label('Foto de perfil')
                        //     ->disk('public')
                        //     ->directory('avatars')
                        //     ->visibility('public')
                        //     ->image()
                        //     ->avatar()
                        //     ->imageEditor()
                        //     ->storeFileNamesIn(false)
                        //     ->multiple(false)
                        //     ->dehydrated(true),

                        TextInput::make('github_url')
                            ->label('GitHub')
                            ->url()
                            ->placeholder('https://github.com/usuario'),

                        TextInput::make('telefono')
                            ->label('WhatsApp')
                            ->tel()
                            ->placeholder('+51987654321'),

                        RichEditor::make('bio')
                            ->label('Biografía')
                            ->columnSpanFull(),

                        RichEditor::make('experiencia')
                            ->label('Experiencia')
                            ->columnSpanFull(),

                        Select::make('tecnologias')
                            ->label('Tecnologías')
                            ->multiple()
                            ->preload()
                            ->allowHtml()
                            ->searchable()
                            // ->options(
                            //     Tecnologia::pluck('nombre', 'id')
                            // )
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
                                    ->required(),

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

                    ])

                    ->columnSpanFull(),

            ])

            ->columns(1);
    }

    public function save(): void
    {
        $user = Auth::user();
        $avatar = $this->data['avatar'] ?? null;
        if (is_array($avatar)) {
            $avatar = array_key_first($avatar);
        }
        $user->update([
            'avatar' => $avatar,
            'github_url' => $this->data['github_url'] ?? null,
            'telefono' => $this->data['telefono'] ?? null,
            'bio' => $this->data['bio'] ?? null,
            'experiencia' => $this->data['experiencia'] ?? null,
        ]);

        $user->tecnologias()->sync(
            $this->data['tecnologias'] ?? []
        );

        Notification::make()
            ->title('Perfil actualizado')
            ->success()
            ->send();
    }

    protected function getHeaderActions(): array
    {
        return [

            // Action::make('volver')
            //     ->label('Volver')
            //     ->icon('heroicon-o-arrow-left')
            //     ->color('gray')
            //     ->url(url()->previous()),

            Action::make('verPerfil')
                ->label('Ver perfil')
                ->icon('heroicon-o-eye')
                ->color('gray')
                ->url(route('filament.admin.pages.mi-perfil-vista')),
        ];
    }

    public static function getNavigationItemActiveRoutePattern(): string|array
    {
        return [
            static::getRouteName(),
            'filament.admin.pages.mi-perfil-vista',
        ];
    }
}
