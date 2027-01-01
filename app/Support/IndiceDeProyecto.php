<?php

namespace App\Support;

use App\Filament\Resources\Proyectos\Schemas\ProyectoEditForm;
use App\Models\Proyecto;
use Illuminate\Support\Collection;

/**
 * Los apartados de un proyecto al editarlo, cada uno con lo que ya tiene o lo que le falta.
 */
class IndiceDeProyecto
{
    public function __construct(private Proyecto $proyecto) {}

    /**
     * @return array<string, array{string, string}> clave => [nombre, cómo está]
     */
    public function apartados(): array
    {
        return [
            'resumen' => ['Resumen', $this->resumen()],
            'equipo' => [ProyectoEditForm::tituloEquipo($this->proyecto), $this->equipo()],
            'tecnica' => ['Ficha técnica', $this->tecnica()],
            'documentacion' => ['Documentación', $this->documentacion()],
            'multimedia' => ['Imágenes y video', $this->multimedia()],
        ];
    }

    private function resumen(): string
    {
        $proyecto = $this->proyecto;

        $falta = collect([
            'la descripción' => $proyecto->tiene_descripcion,
            'la categoría' => filled($proyecto->categoria_id),
            'el objetivo' => $proyecto->hasContent($proyecto->objetivo),
            'el repositorio' => filled($proyecto->repositorio_url),
        ])->reject()->keys();

        return $falta->isEmpty() ? 'Completo' : self::falta($falta);
    }

    private function equipo(): string
    {
        $personas = $this->proyecto->equipo()->count();

        return trans_choice('{1} 1 persona|[0,*] :count personas', $personas)
            .($this->proyecto->fecha_fin ? ', hasta el '.Fecha::corta($this->proyecto->fecha_fin) : ', sin fecha de entrega');
    }

    private function tecnica(): string
    {
        $falta = collect([
            'el frontend' => $this->proyecto->frontendTecnologias(),
            'el backend' => $this->proyecto->backendTecnologias(),
            'la base de datos' => $this->proyecto->databaseTecnologias(),
            'la infraestructura' => $this->proyecto->infraestructuraTecnologias(),
        ])->filter(fn ($tecnologias) => $tecnologias->doesntExist())->keys();

        return match ($falta->count()) {
            0 => 'Con sus cuatro áreas',
            4 => 'Sin tecnologías',
            default => self::falta($falta),
        };
    }

    private function documentacion(): string
    {
        $falta = collect([
            'el manual técnico' => $this->proyecto->manual_tecnico,
            'el manual de usuario' => $this->proyecto->manual_usuario,
        ])->filter(fn (?string $archivo) => blank($archivo))->keys();

        return match ($falta->count()) {
            0 => 'Con sus dos manuales',
            2 => 'Sin manuales',
            default => self::falta($falta),
        };
    }

    private function multimedia(): string
    {
        $imagenes = $this->proyecto->imagenes()->count();

        return trans_choice('{0} Sin imágenes|{1} 1 imagen|[2,*] :count imágenes', $imagenes)
            .($this->proyecto->video_url || $this->proyecto->video_local ? ' y video' : '');
    }

    /**
     * @param  Collection<int, string>  $cosas
     */
    private static function falta(Collection $cosas): string
    {
        return match ($cosas->count()) {
            1 => "Falta {$cosas[0]}",
            2 => 'Faltan '.$cosas->join(' y '),
            default => "Faltan {$cosas->count()} datos",
        };
    }
}
