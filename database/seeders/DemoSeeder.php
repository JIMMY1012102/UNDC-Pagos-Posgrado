<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

/**
 * Datos de demostración FICTICIOS e idempotentes (solo entorno local).
 *
 * No escribe en tablas tm_*: solo lee una oficina activa con «DEMO» en el nombre
 * y hasta dos conceptos con código «DEMO-%» ya existentes, y los publica en
 * tienda_*. Si no existen, avisa y no inventa IDs.
 */
class DemoSeeder extends Seeder
{
    public const EMAIL = 'comprador.demo@example.test';

    public const PASSWORD = 'Demo-Ficticia-2026';

    public const SLUG_OFICINA = 'posgrado-demo';

    public function run(): void
    {
        User::query()->updateOrCreate(
            ['email' => self::EMAIL],
            ['name' => 'Comprador DEMO', 'password' => Hash::make(self::PASSWORD)],
        );

        if (! Schema::hasTable('tm_oficina') || ! Schema::hasTable('tm_conceptos')) {
            $this->command?->warn('Sin tablas SISPAGOS: solo se creó el comprador DEMO.');

            return;
        }

        $oficina = DB::table('tm_oficina')
            ->where('estado', 1)
            ->where('oficina_nom', 'like', '%DEMO%')
            ->orderBy('oficina_id')
            ->first();
        $conceptos = DB::table('tm_conceptos')
            ->where('codigo_concepto', 'like', 'DEMO-%')
            ->orderBy('id_concepto')
            ->limit(2)
            ->get();

        if (! $oficina || $conceptos->isEmpty()) {
            $this->command?->warn('No hay oficina/conceptos DEMO en SISPAGOS; no se inventaron IDs.');

            return;
        }

        DB::table('tienda_configuracion_oficinas')->updateOrInsert(
            ['legacy_office_id' => $oficina->oficina_id],
            ['slug' => self::SLUG_OFICINA, 'catalogo_habilitado' => true, 'nombre_visible' => 'Posgrado DEMO', 'updated_at' => now()],
        );

        foreach ($conceptos as $i => $concepto) {
            DB::table('tienda_conceptos_catalogo')->updateOrInsert(
                ['legacy_office_id' => $oficina->oficina_id, 'legacy_concept_id' => $concepto->id_concepto],
                [
                    'slug' => 'demo-'.($i + 1),
                    'descripcion' => 'DEMO — concepto ficticio, no oficial. Solo para demostración.',
                    'esta_publicado' => true,
                    'updated_at' => now(),
                ],
            );
        }

        $this->command?->info('Datos DEMO listos: 1 comprador y '.$conceptos->count().' concepto(s).');
    }
}
