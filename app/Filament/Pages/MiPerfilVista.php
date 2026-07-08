<?php

namespace App\Filament\Pages;

use Filament\Actions\Action;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;

class MiPerfilVista extends Page
{
    protected string $view = 'filament.pages.mi-perfil-vista';

    protected static ?string $title = 'Vista previa';

    protected static ?string $navigationLabel = 'Vista previa';

    public static function shouldRegisterNavigation(): bool
    {
        return false;
    }

    public $record;

    public function mount(): void
    {
        $this->record = Auth::user();
    }

    protected function getHeaderActions(): array
    {
        return [

            Action::make('volver')
                ->label('Volver')
                ->icon('heroicon-o-arrow-left')
                ->color('gray')
                ->url(route('filament.admin.pages.mi-perfil')),

        ];
    }

    public function getHeading(): string
    {
        return 'Vista previa del perfil';
    }

    public static function getNavigationParentItem(): ?string
    {
        return MiPerfil::getNavigationLabel();
    }
}
