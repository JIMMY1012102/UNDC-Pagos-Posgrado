<?php

namespace Tests\Feature\Database;

use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DemoSeederTest extends TestCase
{
    use RefreshDatabase;

    private function sispagosFicticio(): void
    {
        Schema::create('tm_oficina', function (Blueprint $table): void {
            $table->integer('oficina_id')->primary();
            $table->string('oficina_nom');
            $table->integer('estado');
        });
        Schema::create('tm_conceptos', function (Blueprint $table): void {
            $table->integer('id_concepto')->primary();
            $table->string('codigo_concepto');
            $table->string('concepto');
            $table->decimal('costo', 10, 2)->nullable();
        });
        DB::table('tm_oficina')->insert(['oficina_id' => 7, 'oficina_nom' => 'Posgrado DEMO OTI', 'estado' => 1]);
        DB::table('tm_conceptos')->insert([
            ['id_concepto' => 12, 'codigo_concepto' => 'DEMO-OTI-001', 'concepto' => 'CONCEPTO FICTICIO', 'costo' => 10],
            ['id_concepto' => 13, 'codigo_concepto' => 'DEMO-OTI-002', 'concepto' => 'CONCEPTO FICTICIO 2', 'costo' => 20],
            ['id_concepto' => 14, 'codigo_concepto' => 'REAL-001', 'concepto' => 'No demo', 'costo' => 30],
        ]);
    }

    public function test_seeder_is_idempotent(): void
    {
        $this->sispagosFicticio();

        $this->seed(DemoSeeder::class);
        $this->seed(DemoSeeder::class);

        $this->assertSame(1, User::where('email', DemoSeeder::EMAIL)->count());
        $this->assertSame(1, DB::table('tienda_configuracion_oficinas')->count());
        $this->assertSame(2, DB::table('tienda_conceptos_catalogo')->count());
        $this->assertSame(0, DB::table('tienda_conceptos_catalogo')->where('legacy_concept_id', 14)->count());
        $this->assertSame(3, DB::table('tm_conceptos')->count());
    }

    public function test_without_sispagos_only_the_demo_buyer_is_created(): void
    {
        $this->seed(DemoSeeder::class);

        $this->assertSame(1, User::where('email', DemoSeeder::EMAIL)->count());
        $this->assertSame(0, DB::table('tienda_conceptos_catalogo')->count());
    }
}
