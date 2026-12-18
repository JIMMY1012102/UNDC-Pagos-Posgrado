<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('tm_conceptos')) {
            return;
        }

        $descripciones = json_decode(file_get_contents(database_path('data/descripciones_catalogo_posgrado.json')), true);

        if (empty($descripciones)) {
            return;
        }

        foreach ($descripciones as $codigo => $texto) {
            DB::table('tienda_conceptos_catalogo')
                ->whereExists(function ($query) use ($codigo) {
                    $query->from('tm_conceptos')
                        ->where('tm_conceptos.codigo_concepto', $codigo)
                        ->whereColumn('tm_conceptos.id_concepto', 'tienda_conceptos_catalogo.legacy_concept_id');
                })
                ->update(['descripcion' => $texto]);
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('tm_conceptos')) {
            return;
        }

        $descripciones = json_decode(file_get_contents(database_path('data/descripciones_catalogo_posgrado.json')), true);

        if (empty($descripciones)) {
            return;
        }

        foreach ($descripciones as $codigo => $texto) {
            DB::table('tienda_conceptos_catalogo')
                ->whereExists(function ($query) use ($codigo) {
                    $query->from('tm_conceptos')
                        ->where('tm_conceptos.codigo_concepto', $codigo)
                        ->whereColumn('tm_conceptos.id_concepto', 'tienda_conceptos_catalogo.legacy_concept_id');
                })
                ->update(['descripcion' => null]);
        }
    }
};