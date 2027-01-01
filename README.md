# Biblioteca de proyectos Devioz

Aplicación interna para documentar los proyectos de Devioz. Cada proyecto reúne su ficha, su README, sus páginas de documentación, su equipo y sus tareas, con el tiempo previsto y el real.

![Portada](docs/capturas/portada.jpg)

## Qué se puede hacer

- **Documentar:** README y páginas en Markdown, con imágenes e historial de cambios.
- **Planificar:** hoja de ruta con tareas, subtareas y responsables, y un calendario que compara lo previsto con lo real.
- **Seguir el trabajo:** quién lleva cada tarea, por grupo o por persona, y cuánto tardó frente a lo previsto.
- **Buscar:** proyectos por nombre, persona, categoría, tecnología o grupo, y también dentro de la documentación.

![Galería de proyectos](docs/capturas/galeria.jpg)

| Documentación | Hoja de ruta |
|---|---|
| ![Documentación de un proyecto](docs/capturas/documentacion.jpg) | ![Hoja de ruta de un proyecto](docs/capturas/hoja-de-ruta.jpg) |

![Seguimiento de las tareas](docs/capturas/seguimiento.jpg)

Los datos de las capturas son de prueba.

## Quién puede hacer qué

| | Practicante | Responsable del proyecto | Administrador |
|---|---|---|---|
| Leer todos los proyectos | Sí | Sí | Sí |
| Crear proyectos | Sí | Sí | Sí |
| Editar un proyecto | Si es del equipo | Sí | Sí |
| Cambiar el equipo | No | Sí | Sí |
| Borrar proyectos | No | No | Sí |
| Aprobar cuentas, gestionar grupos y categorías | No | No | Sí |

Cualquiera puede registrarse, pero la cuenta no entra al panel hasta que un administrador la aprueba en **Usuarios → Por aprobar**.

## Instalación

Hace falta PHP 8.3 o posterior con SQLite, Composer y Node 22 o posterior.

```bash
git clone https://github.com/lethc/Biblioteca-Proyectos.git
cd Biblioteca-Proyectos
touch database/database.sqlite
composer setup
php artisan storage:link
```

`composer setup` instala las dependencias, crea el archivo `.env`, prepara la base de datos y compila los estilos. Después crea los roles y las categorías iniciales:

```bash
php artisan db:seed
```

### El primer administrador

1. Arranca la aplicación con `composer dev` y abre <http://localhost:8000>.
2. Crea tu cuenta con **Crear cuenta**.
3. Hazla administradora, con tu correo en lugar del de ejemplo:

```bash
php artisan tinker --execute='App\Models\User::firstWhere("email", "tu@correo.com")->syncRoles("admin");'
```

Los siguientes administradores se nombran desde el panel, en la ficha de cada persona, en **Usuarios**.

### Datos de prueba

Para probar la aplicación sin escribir nada, esta orden crea once cuentas, ocho proyectos con tareas en todos los estados y su documentación. Las fechas son relativas al día en que se ejecuta:

```bash
php artisan datos:prueba
```

| Cuenta | Para probar |
|---|---|
| `carla@prueba.test` | El administrador, con dos cuentas por aprobar |
| `ana@prueba.test` | Una practicante que lleva un proyecto y participa en otro |
| `pablo@prueba.test` | Un practicante sin grupo ni proyectos |
| `sara@prueba.test` | Una cuenta que espera aprobación |

La contraseña de todas está en [DatosDePruebaSeeder.php](database/seeders/DatosDePruebaSeeder.php). Para quitarlo todo, junto con los proyectos que lleven esas cuentas:

```bash
php artisan datos:prueba --borrar
```

En producción la orden no funciona.

## Desarrollo

| Orden | Para qué |
|---|---|
| `composer dev` | Arranca el servidor y recompila los estilos al guardar |
| `php artisan test` | Ejecuta las pruebas, en una base de datos aparte |
| `composer lint` | Corrige el formato del código |
| `npm run build` | Compila los estilos para publicar |

Está hecha con Laravel 13, Filament 5, Livewire 4 y Tailwind 4.

### Dónde está cada cosa

| Carpeta | Contenido |
|---|---|
| `app/Filament` | Las pantallas del panel |
| `app/Models` | Proyectos, tareas, páginas y usuarios |
| `app/Policies` | Los permisos |
| `resources/views/portada.blade.php` | La portada pública |
| `resources/views/pages` | Acceso y ajustes de la cuenta |
| `lang/es` | Los textos en español |

### Configuración

Se cambia en `.env`:

- `APP_ZONA_HORARIA`: decide qué día es «hoy» para las entregas. Por defecto, `America/Lima`.
- `MAIL_*`: con `MAIL_MAILER=log` los correos no se envían, solo quedan en `storage/logs`.

### Dónde se guardan los datos

- La base de datos, en `database/database.sqlite`.
- Los archivos de los proyectos y las fotos de perfil, en `storage/app/private`. Solo se entregan con la sesión iniciada.

Una copia de seguridad necesita las dos cosas.
