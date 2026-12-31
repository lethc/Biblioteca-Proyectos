<?php

namespace App\Providers;

use App\Database\ConectorSqlite;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind('db.connector.sqlite', ConectorSqlite::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->protegerFormularios();

        // En el móvil, cada fila es una tarjeta: una tabla ancha obliga a desplazarse de lado.
        Table::configureUsing(fn (Table $table) => $table->stackedOnMobile());

        // Los formularios muestran los archivos con la misma dirección, que exige sesión.
        Storage::disk('archivos')->buildTemporaryUrlsUsing(
            fn (string $path): string => route('archivos.ver', $path),
        );
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }

    /**
     * Un clic fuera o la tecla Escape cerraban la ventana y se perdía lo escrito.
     * Si hay un formulario, solo se cierra con sus botones.
     */
    protected function protegerFormularios(): void
    {
        $seEscribe = fn (Action $action): bool => ! $action->isSchemaDisabled()
            && $action->getLivewire()->mountedActionHasSchema($action);

        Action::configureUsing(fn (Action $action) => $action
            ->closeModalByClickingAway(fn (Action $action) => ! $seEscribe($action))
            ->closeModalByEscaping(fn (Action $action) => ! $seEscribe($action))
            ->unsavedChangesAlert(fn (Action $action) => $seEscribe($action)));
    }
}
