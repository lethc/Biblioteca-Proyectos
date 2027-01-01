<?php

namespace App\Filament\Resources\Users\Pages;

use App\Enums\Estado;
use App\Filament\Actions\AprobarCuentaAction;
use App\Filament\Actions\RechazarCuentaAction;
use App\Filament\Actions\VerTareaAction;
use App\Filament\Resources\Users\UserResource;
use App\Models\RoadmapItem;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Resources\Pages\Page;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Livewire\Attributes\Url;

/**
 * Las cuentas, por grupos: quién espera para entrar, en qué está cada uno y qué se puede hacer con ellas.
 */
class ListUsers extends Page
{
    protected static string $resource = UserResource::class;

    protected static ?string $title = 'Usuarios';

    protected string $view = 'filament.resources.users.pages.usuarios';

    #[Url(except: '')]
    public string $buscar = '';

    public function getBreadcrumbs(): array
    {
        return [];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('crear')
                ->label('Crear usuario')
                ->url(UserResource::getUrl('create')),
        ];
    }

    public function aprobarAction(): Action
    {
        return AprobarCuentaAction::make()->record($this->persona(...));
    }

    public function rechazarAction(): Action
    {
        return RechazarCuentaAction::make()
            // Sin findOrFail: se vuelve a buscar después de eliminarla.
            ->record(fn (array $arguments) => User::find($arguments['persona'] ?? null));
    }

    public function aprobarVariasAction(): Action
    {
        return AprobarCuentaAction::varias();
    }

    public function verTareaAction(): Action
    {
        return VerTareaAction::make('verTarea')
            ->record(fn (array $arguments) => RoadmapItem::findOrFail($arguments['tarea'] ?? null));
    }

    public function cambiarRolAction(): Action
    {
        return Action::make('cambiarRol')
            ->label('Cambiar rol')
            ->record($this->persona(...))
            ->authorize('update')
            ->hidden(fn (User $record) => $record->is(Auth::user()))
            ->modalHeading(fn (User $record) => "Cambiar el rol de {$record->name}")
            ->modalWidth('md')
            ->fillForm(fn (User $record) => ['rol' => $record->roles->first()?->name])
            ->schema([
                Select::make('rol')
                    ->label('Rol')
                    ->options([
                        'practicante' => 'Practicante',
                        'admin' => 'Administrador',
                    ])
                    ->helperText('Un administrador puede ver, editar y borrar todo.')
                    ->selectablePlaceholder(false)
                    ->required(),
            ])
            ->action(function (User $record, array $data) {
                $record->syncRoles($data['rol']);

                // Dejar de ser administrador no quita el acceso.
                $record->forceFill(['aprobado_at' => $record->aprobado_at ?? now()])->save();
            })
            ->after(fn () => $this->dispatch('refresh-sidebar'))
            ->successNotificationTitle('Rol actualizado');
    }

    public function retirarAccesoAction(): Action
    {
        return Action::make('retirarAcceso')
            ->label('Retirar acceso')
            ->color('danger')
            ->record($this->persona(...))
            ->authorize('update')
            ->visible(fn (User $record) => $record->estaAprobado() && ! $record->hasRole('admin'))
            ->requiresConfirmation()
            ->modalHeading(fn (User $record) => "Retirar el acceso a {$record->name}")
            ->modalDescription('No podrá entrar al panel hasta que lo apruebes otra vez. Sus proyectos se conservan.')
            ->action(fn (User $record) => $record->forceFill(['aprobado_at' => null])->save())
            ->after(fn () => $this->dispatch('refresh-sidebar'))
            ->successNotificationTitle('Acceso retirado');
    }

    private function persona(array $arguments): User
    {
        return User::findOrFail($arguments['persona'] ?? null);
    }

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        $personas = $this->personas();

        [$administradores, $resto] = $personas->partition(fn (User $persona) => $persona->hasRole('admin'));
        [$aprobadas, $pendientes] = $resto->partition(fn (User $persona) => $persona->estaAprobado());

        $porGrupo = $aprobadas
            ->groupBy(fn (User $persona) => $persona->grupo?->nombre ?? '')
            // Quien no tiene grupo, al final.
            ->sortKeysUsing(fn (string $a, string $b) => [$a === '', Str::lower(Str::ascii($a))] <=> [$b === '', Str::lower(Str::ascii($b))]);

        return [
            'pendientes' => $pendientes->sortBy('created_at'),
            'secciones' => $porGrupo
                ->mapWithKeys(fn ($gente, string $grupo) => [$grupo === '' ? 'Sin grupo' : $grupo => $gente])
                ->when($administradores->isNotEmpty(), fn ($secciones) => $secciones->put('Administradores', $administradores)),
        ];
    }

    /** @return Collection<int, User> */
    private function personas(): Collection
    {
        $buscado = self::simplificar($this->buscar);

        return User::with(['grupo', 'roles'])
            ->orderBy('name')
            ->get()
            // Aquí y no en la consulta, para que «ivan» encuentre a «Iván».
            ->filter(fn (User $persona) => $buscado === ''
                || str_contains(self::simplificar("{$persona->name} {$persona->email} {$persona->grupo?->nombre}"), $buscado))
            ->load([
                'tecnologias',
                'proyectos',
                'proyectosAsignados',
                'tareas' => fn ($query) => $query
                    ->whereIn('estado', [Estado::EnProgreso, Estado::Pendiente])
                    ->porUrgencia()
                    ->with('proyecto'),
            ]);
    }

    private static function simplificar(string $texto): string
    {
        return Str::lower(Str::ascii(Str::squish($texto)));
    }
}
