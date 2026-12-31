<?php

namespace Database\Seeders;

use App\Enums\Estado;
use App\Models\Categoria;
use App\Models\Grupo;
use App\Models\Pagina;
use App\Models\Proyecto;
use App\Models\ProyectoTecnologiaArea;
use App\Models\RoadmapItem;
use App\Models\Tecnologia;
use App\Models\User;
use Closure;
use Filament\Forms\Components\RichEditor\RichContentRenderer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Personas y proyectos inventados, para probar la aplicación en local.
 * Se usa con «php artisan datos:prueba» y se quita con «--borrar».
 *
 * Los días son relativos a hoy: -10 es hace diez días.
 */
class DatosDePruebaSeeder extends Seeder
{
    /** La misma para todas las cuentas de prueba. */
    public const CONTRASENA = 'prueba-devioz';

    private const DOMINIO = '@prueba.test';

    private const MARCA = 'Grupo de prueba.';

    private const IMAGENES = 'proyectos/imagenes/prueba';

    /** nombre => slug del icono */
    private const TECNOLOGIAS = [
        'Laravel' => 'laravel',
        'PHP' => 'php',
        'Livewire' => 'livewire',
        'Tailwind CSS' => 'tailwindcss',
        'React' => 'react',
        'Flutter' => 'flutter',
        'Firebase' => 'firebase',
        'Python' => 'python',
        'MySQL' => 'mysql',
        'PostgreSQL' => 'postgresql',
        'SQLite' => 'sqlite',
        'Docker' => 'docker',
        'Git' => 'git',
    ];

    /** @var array<string, User> */
    private array $personas = [];

    /** El día real, aunque los datos se creen en el pasado. */
    private string $hoy = '';

    /**
     * Las cuentas de prueba: el dominio .test no existe en internet, así que no puede ser de nadie.
     *
     * @return Builder<User>
     */
    public function usuarios(): Builder
    {
        return User::query()->where('email', 'like', '%'.self::DOMINIO);
    }

    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('Los datos de prueba no se pueden crear en producción.');
        }

        $sesion = Auth::user();

        try {
            DB::transaction(function () {
                $this->borrar();
                Auth::forgetUser();
                $this->crearPersonas();
                $this->crearProyectos();
            });
        } finally {
            Carbon::setTestNow();
            $sesion ? Auth::setUser($sesion) : Auth::forgetUser();
        }
    }

    /**
     * Quita solo lo que se creó aquí, y lo que las cuentas de prueba tengan a su cargo.
     */
    public function borrar(): void
    {
        DB::transaction(function () {
            $this->usuarios()->get()->each->delete();
            Grupo::where('descripcion', self::MARCA)->whereDoesntHave('usuarios')->delete();

            // Las que ya usa alguien más se quedan.
            Tecnologia::whereIn('slug', self::TECNOLOGIAS)
                ->whereDoesntHave('proyectos')
                ->whereDoesntHave('usuarios')
                ->delete();
        });

        Storage::disk('archivos')->deleteDirectory(self::IMAGENES);
    }

    private function crearPersonas(): void
    {
        $grupos = collect([
            'web' => ['Desarrollo web', '#0EA5E9'],
            'movil' => ['Aplicaciones móviles', '#A855F7'],
            'datos' => ['Datos y pruebas', '#F59E0B'],
        ])->map(fn (array $grupo) => Grupo::create([
            'nombre' => $grupo[0], 'color' => $grupo[1], 'descripcion' => self::MARCA,
        ]));

        // clave => [nombre, grupo, tecnologías, objetivos [texto => cumplido], biografía]
        foreach ([
            'carla' => ['Carla Vega', null, [], [], null],
            'ana' => ['Ana Torres', 'web', ['Laravel', 'PHP', 'Tailwind CSS'], [
                'Publicar una aplicación con usuarios reales' => false,
                'Escribir pruebas automáticas' => true,
            ], 'Estudia ingeniería de software. Le interesa el <strong>desarrollo web</strong>.'],
            'luis' => ['Luis Rojas', 'web', ['Laravel', 'MySQL'], [
                'Diseñar una base de datos desde cero' => true,
            ], 'Practicante de desarrollo web, centrado en la parte del servidor.'],
            'marta' => ['Marta Díaz', 'web', ['React', 'Tailwind CSS'], [
                'Mejorar la accesibilidad de un proyecto' => false,
            ], 'Diseña y programa interfaces.'],
            'diego' => ['Diego Salas', 'movil', ['Flutter', 'Firebase'], [
                'Publicar una aplicación en Google Play' => false,
            ], 'Desarrolla aplicaciones para Android.'],
            'rosa' => ['Rosa Medina', 'movil', ['Flutter'], [], null],
            'ivan' => ['Iván Paredes', 'datos', ['Python', 'PostgreSQL'], [
                'Comparar bases de datos con datos reales' => false,
            ], 'Analiza datos y prueba el rendimiento de las aplicaciones.'],
            'elena' => ['Elena Quispe', 'datos', ['Python', 'Git'], [], 'Prepara guías y revisa la calidad de los proyectos.'],
            // Sin grupo ni proyectos: para ver las pantallas vacías.
            'pablo' => ['Pablo León', null, [], [], null],
            // Sin aprobar.
            'sara' => ['Sara Núñez', null, [], [], null],
            'oscar' => ['Óscar Campos', null, [], [], null],
        ] as $clave => [$nombre, $grupo, $tecnologias, $objetivos, $bio]) {
            $this->viajar(in_array($clave, ['sara', 'oscar'], true) ? -1 : -90);

            $usuario = new User([
                'name' => $nombre,
                'email' => $clave.self::DOMINIO,
                'password' => self::CONTRASENA,
                'grupo_id' => $grupo ? $grupos[$grupo]->id : null,
                'bio' => $bio ? self::textoDelEditor("<p>{$bio}</p>") : null,
                'experiencia' => $bio
                    ? self::textoDelEditor('<ul><li><p>Proyectos de clase</p></li><li><p>Prácticas en Devioz</p></li></ul>')
                    : null,
                'objetivos' => collect($objetivos)
                    ->map(fn (bool $cumplido, string $texto) => compact('texto', 'cumplido'))
                    ->values()->all(),
            ]);
            $usuario->forceFill([
                'email_verified_at' => now(),
                'aprobado_at' => in_array($clave, ['sara', 'oscar'], true) ? null : now(),
            ])->save();

            $usuario->tecnologias()->sync(array_map($this->tecnologia(...), $tecnologias));
            $this->personas[$clave] = $usuario;
        }

        $this->personas['carla']->syncRoles('admin');
        // Números que no existen: ningún móvil de Perú empieza por cero.
        $this->personas['ana']->update(['telefono' => '+51000000001']);
        $this->personas['diego']->update(['telefono' => '+51000000002']);
    }

    private function crearProyectos(): void
    {
        $biblioteca = $this->proyecto('ana', ['luis', 'marta'], [
            'nombre' => 'Biblioteca digital',
            'descripcion' => 'Préstamos y devoluciones de los libros de una biblioteca.',
            'objetivo' => '<ul><li><p>Saber en todo momento quién tiene cada libro.</p></li><li><p>Avisar antes de que venza un préstamo.</p></li></ul>',
            'estado' => Estado::EnProgreso,
            'arquitectura_descripcion' => '<p>Una sola aplicación Laravel, con las pantallas en Livewire.</p>',
            'repositorio_url' => 'https://example.com/biblioteca-digital',
            'deploy_qa' => 'https://qa.example.com',
            'frontend_responsable_id' => $this->personas['marta']->id,
            'backend_responsable_id' => $this->personas['ana']->id,
            'database_responsable_id' => $this->personas['luis']->id,
        ], 'Prácticas', [-30, 21], [
            'frontend' => ['Livewire', 'Tailwind CSS'], 'backend' => ['Laravel', 'PHP'], 'database' => ['SQLite'],
        ]);
        $this->tarea($biblioteca, 'Diseño de pantallas', 'marta', [-30, -25], 'alta', [[-30, 'en_progreso', 20], [-26, 'completado', 100]], ['Boceto' => true, 'Versión para móvil' => true]);
        $this->tarea($biblioteca, 'Base de datos', 'luis', [-26, -21], 'alta', [[-26, 'en_progreso', 30], [-21, 'completado', 100]]);
        $this->tarea($biblioteca, 'Registro de préstamos', 'ana', [-20, -11], 'alta', [[-20, 'en_progreso', 25], [-12, 'en_progreso', 80], [-8, 'completado', 100]]);
        $this->tarea($biblioteca, 'Búsqueda de libros', 'luis', [-9, 3], 'media', [[-8, 'en_progreso', 60]], ['Por título' => true, 'Por autor' => true, 'Por categoría' => false]);
        $this->tarea($biblioteca, 'Avisos de vencimiento', 'ana', [-4, 6], 'media', [[-3, 'en_progreso', 35]]);
        $this->tarea($biblioteca, 'Pruebas con usuarios', 'marta', [8, 14], 'baja');
        $this->pagina($biblioteca, 'ana', -28);
        $this->pagina($biblioteca, 'luis', -25, 'Instalación', <<<'MD'
            ## Requisitos

            - [x] PHP 8.3
            - [x] Composer
            - [ ] Node 22

            ## Pasos

            ```bash
            composer install
            npm install
            npm run build
            ```
            MD);
        $pagina = $this->pagina($biblioteca, 'ana', -20, 'Decisiones', "## Base de datos\n\nSe usará MySQL.");
        $this->hacer('luis', -15, fn () => $pagina->update(['contenido' => <<<'MD'
            ## Base de datos

            Al final se usa SQLite: hay un solo servidor y pocas escrituras a la vez.

            | Opción | A favor | En contra |
            |---|---|---|
            | SQLite | No hay que instalar nada | Un solo servidor |
            | MySQL | Admite varios servidores | Más mantenimiento |
            MD]));

        // Con tareas atrasadas y una persona de otro grupo.
        $inventario = $this->proyecto('luis', ['ana', 'ivan'], [
            'nombre' => 'Control de inventario',
            'descripcion' => 'Entradas, salidas y avisos de existencias de un almacén.',
            'objetivo' => '<p>Reemplazar las hojas de cálculo del almacén.</p>',
            'estado' => Estado::EnProgreso,
        ], 'Cliente', [-24, 5], [
            'frontend' => ['React'], 'backend' => ['Laravel'], 'database' => ['MySQL'], 'infraestructura' => ['Docker'],
        ]);
        $this->tarea($inventario, 'Reunión con el cliente', 'luis', [-24, -23], 'alta', [[-24, 'en_progreso', 50], [-23, 'completado', 100]]);
        $this->tarea($inventario, 'Entradas y salidas', 'luis', [-22, -6], 'alta', [[-21, 'en_progreso', 70]]);
        $this->tarea($inventario, 'Importar los datos antiguos', 'ivan', [-12, -3], 'alta', [[-10, 'en_progreso', 45]], ['Limpiar repetidos' => true, 'Revisar unidades' => false]);
        $this->tarea($inventario, 'Avisos de existencias bajas', 'ana', [-2, 4], 'media');
        $this->tarea($inventario, 'Lector de códigos de barras', 'ivan', [-8, -4], 'baja', [[-7, 'cancelado', 0]]);
        $this->pagina($inventario, 'luis', -22);

        // Con una tarea en pausa: esos días no cuentan como trabajo.
        $asistencia = $this->proyecto('diego', ['rosa'], [
            'nombre' => 'App de asistencia',
            'descripcion' => 'Registro de entrada y salida desde el móvil.',
            'objetivo' => '<p>Que cada practicante marque su asistencia en menos de cinco segundos.</p>',
            'estado' => Estado::EnProgreso,
        ], 'Producto interno', [-18, 16], ['frontend' => ['Flutter'], 'backend' => ['Firebase']]);
        $this->tarea($asistencia, 'Pantalla de entrada', 'rosa', [-18, -13], 'alta', [[-18, 'en_progreso', 40], [-14, 'completado', 100]]);
        $this->tarea($asistencia, 'Lectura del código QR', 'diego', [-14, -5], 'alta', [[-14, 'en_progreso', 30], [-11, 'pausado', 30], [-6, 'en_progreso', 60], [-2, 'completado', 100]]);
        $this->tarea($asistencia, 'Funcionar sin conexión', 'diego', [-3, 5], 'media', [[-2, 'en_progreso', 15]]);
        $this->tarea($asistencia, 'Informe mensual', 'rosa', [-6, 2], 'media', [[-6, 'en_progreso', 20], [-3, 'pausado', 20]]);
        $this->pagina($asistencia, 'diego', -17);

        $citas = $this->proyecto('marta', ['luis'], [
            'nombre' => 'Agenda de citas',
            'descripcion' => 'Reservas en línea con recordatorio por correo.',
            'objetivo' => '<p>Reducir las citas perdidas.</p>',
            'estado' => Estado::Completado,
            'deploy_produccion' => 'https://citas.example.com',
        ], 'Cliente', [-75, -40], ['frontend' => ['React', 'Tailwind CSS'], 'backend' => ['Laravel'], 'database' => ['MySQL']]);
        $this->tarea($citas, 'Calendario', 'marta', [-75, -66], 'alta', [[-75, 'en_progreso', 50], [-63, 'completado', 100]]);
        $this->tarea($citas, 'Recordatorios por correo', 'luis', [-65, -58], 'media', [[-65, 'en_progreso', 50], [-59, 'completado', 100]]);
        $this->tarea($citas, 'Publicación', 'marta', [-50, -46], 'alta', [[-48, 'en_progreso', 50], [-41, 'completado', 100]]);
        $this->pagina($citas, 'marta', -72);

        $comparativa = $this->proyecto('ivan', [], [
            'nombre' => 'Comparativa de bases de datos',
            'descripcion' => 'Qué base de datos conviene según el tamaño del proyecto.',
            'estado' => Estado::Pausado,
        ], 'Investigación', [-35, 30], ['backend' => ['Python'], 'database' => ['PostgreSQL', 'MySQL', 'SQLite']]);
        $this->tarea($comparativa, 'Preparar los datos', 'ivan', [-35, -30], 'media', [[-35, 'en_progreso', 50], [-29, 'completado', 100]]);
        $this->tarea($comparativa, 'Medir las consultas', 'ivan', [-28, -15], 'media', [[-28, 'en_progreso', 40], [-20, 'pausado', 40]]);

        $guia = $this->proyecto('elena', [], [
            'nombre' => 'Guía de Git para practicantes',
            'descripcion' => 'Lo necesario para trabajar en equipo con Git desde el primer día.',
            'estado' => Estado::Completado,
        ], 'Formación', [-50, -38], ['infraestructura' => ['Git']]);
        $this->tarea($guia, 'Escribir la guía', 'elena', [-50, -44], 'media', [[-50, 'en_progreso', 50], [-45, 'completado', 100]]);
        $this->tarea($guia, 'Revisarla con el equipo', 'elena', [-43, -40], 'baja', [[-43, 'en_progreso', 50], [-39, 'completado', 100]]);
        $this->pagina($guia, 'elena', -46);
        $this->pagina($guia, 'elena', -46, 'Primeros pasos', "## Clonar un proyecto\n\n```bash\ngit clone DIRECCION\n```\n\n> Pide la dirección al responsable del proyecto.");
        $this->pagina($guia, 'elena', -45, 'Ramas', "Crea una rama para cada tarea:\n\n```bash\ngit switch -c buscar-libros\n```");

        // Recién creado: sin README ni tareas.
        $this->proyecto('rosa', ['diego'], [
            'nombre' => 'Chat de soporte',
            'descripcion' => 'Conversaciones entre los clientes y el equipo de Devioz.',
            'estado' => Estado::Pendiente,
        ], 'Producto interno', [7, 60], []);

        $placas = $this->proyecto('elena', ['ivan'], [
            'nombre' => 'Lectura de matrículas',
            'descripcion' => 'Prueba para leer matrículas con la cámara.',
            'estado' => Estado::Cancelado,
        ], 'Investigación', [-60, -52], ['backend' => ['Python']]);
        $this->tarea($placas, 'Reunir fotos de ejemplo', 'ivan', [-60, -52], 'media', [[-60, 'en_progreso', 25], [-56, 'cancelado', 25]]);

        $this->galeria($biblioteca);
    }

    /**
     * @param  array<int, string>  $equipo
     * @param  array<string, mixed>  $datos
     * @param  array{int, int}  $dias
     * @param  array<string, array<int, string>>  $tecnologias
     */
    private function proyecto(string $responsable, array $equipo, array $datos, string $categoria, array $dias, array $tecnologias): Proyecto
    {
        return $this->hacer($responsable, min($dias[0], -1), function () use ($responsable, $equipo, $datos, $categoria, $dias, $tecnologias) {
            $proyecto = Proyecto::create([
                ...$datos,
                'user_id' => $this->personas[$responsable]->id,
                'tipo' => $equipo ? 'grupal' : 'individual',
                'categoria_id' => Categoria::where('nombre', $categoria)->value('id'),
                'fecha_inicio' => $this->dia($dias[0]),
                'fecha_fin' => $this->dia($dias[1]),
            ]);

            $proyecto->miembros()->attach(array_map(fn (string $clave) => $this->personas[$clave]->id, $equipo));

            foreach ($tecnologias as $area => $nombres) {
                foreach ($nombres as $nombre) {
                    ProyectoTecnologiaArea::create([
                        'proyecto_id' => $proyecto->id,
                        'tecnologia_id' => $this->tecnologia($nombre),
                        'area' => $area,
                    ]);
                }
            }

            return $proyecto;
        });
    }

    /**
     * Repite los cambios de estado en su día, como si los hubiera hecho la persona:
     * así el historial y los días reales salen del mismo código que en el uso normal.
     *
     * @param  array{int, int}  $previsto
     * @param  array<int, array{int, string, int}>  $cambios  [día, estado, progreso]
     * @param  array<string, bool>  $subtareas
     */
    private function tarea(Proyecto $proyecto, string $titulo, string $responsable, array $previsto, string $prioridad, array $cambios = [], array $subtareas = []): void
    {
        $alta = min($previsto[0], $cambios[0][0] ?? 0, -1);

        $tarea = $this->hacer($responsable, $alta, fn () => $proyecto->roadmapItems()->create([
            'titulo' => $titulo,
            'responsable_id' => $this->personas[$responsable]->id,
            'prioridad' => $prioridad,
            'fecha_inicio' => $this->dia($previsto[0]),
            'fecha_fin' => $this->dia($previsto[1]),
        ]));

        foreach ($cambios as [$dia, $estado, $progreso]) {
            $this->hacer($responsable, $dia, fn () => $tarea->update(['estado' => $estado, 'progreso' => $progreso]));
        }

        foreach (array_keys($subtareas) as $orden => $subtarea) {
            $tarea->checklistItems()->create([
                'titulo' => $subtarea, 'completado' => $subtareas[$subtarea], 'orden' => $orden + 1,
            ]);
        }
    }

    /**
     * Sin título, crea el README con los datos del proyecto.
     */
    private function pagina(Proyecto $proyecto, string $autor, int $dia, ?string $titulo = null, ?string $contenido = null): Pagina
    {
        return $this->hacer($autor, $dia, fn () => $proyecto->paginas()->create([
            'es_readme' => $titulo === null,
            'titulo' => $titulo ?? 'README',
            'contenido' => $contenido ?? str_replace("1. \n", "1. Instala las dependencias.\n2. Arranca el servidor.\n", $proyecto->plantillaReadme()),
        ]));
    }

    /**
     * Usa las capturas del repositorio, para no guardar otras imágenes.
     */
    private function galeria(Proyecto $proyecto): void
    {
        foreach (['documentacion', 'gantt', 'seguimiento'] as $orden => $nombre) {
            $captura = base_path("docs/capturas/{$nombre}.jpg");

            if (is_file($captura)) {
                $ruta = self::IMAGENES."/{$nombre}.jpg";
                Storage::disk('archivos')->put($ruta, file_get_contents($captura));
                $proyecto->imagenes()->create(['ruta' => $ruta, 'orden' => $orden + 1]);
            }
        }
    }

    /** Los textos del perfil se guardan como el JSON del editor, no como HTML. */
    public static function textoDelEditor(string $html): string
    {
        return json_encode(RichContentRenderer::make($html)->toArray(), JSON_UNESCAPED_UNICODE);
    }

    private function tecnologia(string $nombre): int
    {
        return Tecnologia::firstOrCreate(['slug' => self::TECNOLOGIAS[$nombre]], ['nombre' => $nombre])->id;
    }

    private function dia(int $dias): string
    {
        return Carbon::parse($this->hoy)->addDays($dias)->toDateString();
    }

    private function viajar(int $dias): void
    {
        Carbon::setTestNow();
        $this->hoy = RoadmapItem::hoy();
        Carbon::setTestNow(Carbon::parse($this->dia($dias).' 10:00', config('app.zona_horaria'))->utc());
    }

    /**
     * @template T
     *
     * @param  Closure(): T  $accion
     * @return T
     */
    private function hacer(string $persona, int $dias, Closure $accion): mixed
    {
        Auth::setUser($this->personas[$persona]);
        $this->viajar($dias);

        return $accion();
    }
}
