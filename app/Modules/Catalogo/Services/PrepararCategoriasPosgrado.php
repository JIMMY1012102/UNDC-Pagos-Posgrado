<?php

namespace App\Modules\Catalogo\Services;

use App\Modules\Sispagos\Queries\PosgradoOfficesQuery;
use Illuminate\Support\Facades\DB;

// Este es un recorrido aparte, no el que sigue una solicitud pública del navegador.
// Prepara categorías para oficinas identificadas como Posgrado; no crea ni publica conceptos.
final class PrepararCategoriasPosgrado
{
    // Estos códigos y nombres son las opciones que puede usar el catálogo de Posgrado.
    public const CATEGORIAS = [
        'admision' => 'Admisión',
        'matricula_pensiones' => 'Matrícula y pensiones',
        'tramites' => 'Trámites académicos',
        'certificados_constancias' => 'Certificados y constancias',
        'tesis_grados' => 'Tesis y grados',
        'servicios_administrativos' => 'Servicios administrativos',
    ];

    // Traduce los códigos usados antes de la migración para conservar su clasificación existente.
    private const ANTERIORES = [
        'admision' => 'admission',
        'matricula_pensiones' => 'tuition',
        'tramites' => 'transfers',
        'certificados_constancias' => 'certificates',
        'tesis_grados' => 'degrees',
        'servicios_administrativos' => 'administrative',
    ];

    // La consulta de oficinas es de solo lectura y evita asumir IDs institucionales fijos.
    public function __construct(private readonly PosgradoOfficesQuery $oficinas) {}

    // Cuando se ejecuta esta preparación: descubre las oficinas, crea las categorías que falten
    // y vincula los conceptos que todavía no tienen categoría.
    public function ejecutar(): int
    {
        $oficinas = $this->oficinas->ids();

        // Todas las escrituras van en una transacción: si algo falla, se revierte el conjunto.
        DB::transaction(function () use ($oficinas): void {
            foreach ($oficinas as $oficinaId) {
                $orden = 0;
                foreach (self::CATEGORIAS as $codigo => $nombre) {
                    // insertOrIgnore permite ejecutar la preparación más de una vez sin duplicar categorías.
                    DB::table('tienda_categorias')->insertOrIgnore([
                        'legacy_office_id' => $oficinaId, 'codigo' => $codigo,
                        'nombre' => $nombre, 'orden' => ++$orden,
                        'created_at' => now(), 'updated_at' => now(),
                    ]);

                    // Se obtiene el ID tanto si la categoría se acaba de crear como si ya existía.
                    $categoriaId = DB::table('tienda_categorias')
                        ->where('legacy_office_id', $oficinaId)->where('codigo', $codigo)->value('id');

                    // Solo se actualizan conceptos de esta oficina que todavía no tienen categoría.
                    // Se aceptan el código nuevo y su equivalente antiguo, sin sobrescribir asignaciones existentes.
                    DB::table('tienda_conceptos_catalogo')
                        ->where('legacy_office_id', $oficinaId)->whereNull('categoria_id')
                        ->whereIn('categoria_codigo', [$codigo, self::ANTERIORES[$codigo]])
                        ->update(['categoria_id' => $categoriaId]);
                }
            }
        });

        // El resultado cuenta oficinas procesadas, no categorías ni conceptos actualizados.
        return $oficinas->count();
    }
}
