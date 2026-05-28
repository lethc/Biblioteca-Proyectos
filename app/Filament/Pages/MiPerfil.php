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
use Illuminate\Support\Facades\Auth;

class MiPerfil extends Page implements HasForms
{
    use InteractsWithForms;

    protected string $view = 'filament.pages.mi-perfil';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-user';

    protected static ?string $navigationLabel = 'Mi perfil';

    protected static ?string $title = 'Mi perfil';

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
                    ->footerActions([

                        Action::make('save')

                            ->label('Guardar perfil')

                            ->submit('save')

                            ->color('primary'), ])

                    ->compact()

                    ->schema([

                        FileUpload::make('avatar')
                            ->label('Foto de perfil')
                            ->image()
                            ->directory('avatars')
                            ->avatar()
                            ->imageEditor(),

                        TextInput::make('github_url')
                            ->label('GitHub')
                            ->url()
                            ->placeholder('https://github.com/usuario'),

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

                            ->searchable()

                            ->options(
                                Tecnologia::pluck('nombre', 'id')
                            )

                            ->createOptionForm([

                                TextInput::make('nombre')
                                    ->required(),

                            ])

                            ->createOptionUsing(function (array $data) {

                                return Tecnologia::create([
                                    'nombre' => $data['nombre'],
                                ])->id;

                            }),

                    ])

                    ->columnSpanFull(),

            ])

            ->columns(1);
    }

    public function save(): void
    {
        $user = Auth::user();

        $user->update([
            'avatar' => $this->data['avatar'] ?? null,
            'github_url' => $this->data['github_url'] ?? null,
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
}
