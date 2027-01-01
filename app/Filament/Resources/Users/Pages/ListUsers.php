<?php

namespace App\Filament\Resources\Users\Pages;

use App\Enums\Estado;
use App\Filament\Actions\AprobarCuentaAction;
use App\Filament\Actions\VerTareaAction;
use App\Filament\Concerns\ConIndice;
use App\Filament\Resources\Users\Schemas\UserForm;
use App\Filament\Resources\Users\UserResource;
use App\Models\Grupo;
use App\Models\RoadmapItem;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Livewire\Attributes\Url;

/**
 * Las cuentas, por grupos, y al lado la ficha de una: su grupo, su rol, su acceso y en qué está.
 */
class ListUsers extends Page
{
    use ConIndice;

    protected static string $resource = UserResource::class;

    protected static ?string $title = 'Usuarios';

    protected string $view = 'filament.resources.users.pages.usuarios';

    #[Url(except: '')]
    public string $buscar = '';

    protected static function enLaDireccion(): string
    {
        return 'usuario';
    }

    public function getBreadcrumbs(): array
    {
        return [];
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make('crear')
                ->model(User::class)
                ->schema(fn (Schema $schema) => UserForm::configure($schema))
                ->label('Crear usuario')
                ->modalHeading('Crear usuario')
                ->modalDescription('Podrá entrar desde ese momento. Su perfil lo completa cada uno.')
                ->modalWidth('xl')
                ->createAnother(false)
                ->successNotificationTitle('Usuario creado')
                ->after(fn (User $record) => $this->elegido = $record->id),
        ];
    }

    public function editarAction(): EditAction
    {
        return EditAction::make('editar')
            ->record($this->persona(...))
            ->schema(fn (Schema $schema) => UserForm::configure($schema))
            ->modalHeading(fn (User $record) => "Editar los datos de {$record->name}")
            ->modalDescription('La biografía, los objetivos y las tecnologías los escribe cada uno en su perfil.')
            ->modalWidth('xl');
    }

    public function borrarAction(): DeleteAction
    {
        return DeleteAction::make('borrar')
            // Sin findOrFail: se vuelve a buscar después de borrarla.
            ->record(fn (array $arguments) => User::find($arguments['persona'] ?? null))
            ->authorize('delete')
            ->modalHeading(fn (User $record) => "¿Borrar la cuenta de {$record->name}?")
            ->modalDescription(fn (User $record) => $record->avisoAlEliminar())
            ->modalSubmitActionLabel('Borrar')
            ->successNotificationTitle('Cuenta borrada')
            ->after(function () {
                $this->elegido = null;
                $this->dispatch('refresh-sidebar');
            });
    }

    public function aprobarAction(): Action
    {
        return AprobarCuentaAction::make()->record($this->persona(...));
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
            ->requiresConfirmation()
            ->modalHeading(fn (User $record, array $arguments) => self::rol($arguments) === 'admin'
                ? "¿Dar a {$record->name} el rol de administrador?"
                : "¿Dejar a {$record->name} como practicante?")
            ->modalDescription(fn (array $arguments) => self::rol($arguments) === 'admin'
                ? 'Podrá ver, editar y borrar todo.'
                : 'Dejará de gestionar usuarios, grupos y categorías. Podrá seguir entrando.')
            ->action(function (User $record, array $arguments) {
                $record->syncRoles(self::rol($arguments));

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

    /** @param array<string, mixed> $arguments */
    private static function rol(array $arguments): string
    {
        $rol = $arguments['rol'] ?? null;
        abort_unless(in_array($rol, ['admin', 'practicante'], true), 404);

        return $rol;
    }

    /** Sin grupo de destino, la persona se queda sin ninguno. */
    public function mover(int $persona, ?int $grupo = null): void
    {
        $destino = $grupo === null ? null : Grupo::findOrFail($grupo);
        $persona = User::findOrFail($persona);
        abort_unless($persona->estaAprobado(), 404);
        Gate::authorize('update', $persona);

        $persona->update(['grupo_id' => $destino?->id]);

        Notification::make()
            ->title($destino ? "{$persona->name} está ahora en {$destino->nombre}" : "{$persona->name} se ha quedado sin grupo")
            ->success()
            ->send();
    }

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        $personas = $this->personas();

        [$administradores, $resto] = $personas->partition(fn (User $persona) => $persona->hasRole('admin'));
        [$aprobadas, $pendientes] = $resto->partition(fn (User $persona) => $persona->estaAprobado());
        $pendientes = $pendientes->sortBy('created_at');

        $secciones = $aprobadas
            ->groupBy(fn (User $persona) => $persona->grupo?->nombre ?? '')
            // Quien no tiene grupo, al final.
            ->sortKeysUsing(fn (string $a, string $b) => [$a === '', Str::lower(Str::ascii($a))] <=> [$b === '', Str::lower(Str::ascii($b))])
            ->mapWithKeys(fn ($gente, string $grupo) => [$grupo === '' ? 'Sin grupo' : $grupo => $gente])
            ->when($administradores->isNotEmpty(), fn ($secciones) => $secciones->put('Administradores', $administradores));

        // Al buscar, se enseña la ficha del primero que coincide.
        $eleccion = $this->eleccion($pendientes->concat($secciones->flatten())->modelKeys());

        return [
            ...$eleccion,
            'pendientes' => $pendientes,
            'secciones' => $secciones,
            'grupos' => Grupo::orderBy('nombre')->pluck('nombre', 'id'),
            'persona' => $personas->find($eleccion['clave'])?->load([
                'tecnologias',
                'proyectos',
                'proyectosAsignados',
                'tareas' => fn ($query) => $query
                    ->whereIn('estado', [Estado::EnProgreso, Estado::Pendiente])
                    ->porUrgencia()
                    ->with('proyecto'),
            ]),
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
                || str_contains(self::simplificar("{$persona->name} {$persona->email} {$persona->grupo?->nombre}"), $buscado));
    }

    private static function simplificar(string $texto): string
    {
        return Str::lower(Str::ascii(Str::squish($texto)));
    }
}
