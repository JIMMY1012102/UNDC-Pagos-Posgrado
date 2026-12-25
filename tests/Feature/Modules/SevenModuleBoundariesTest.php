<?php

namespace Tests\Feature\Modules;

use App\Modules\Asistente\Contracts\GeneradorRespuestasIA;
use App\Modules\Asistente\Services\PedirRespuestaAgenteOtia;
use App\Modules\Catalogo\Contracts\DisponibilidadConcepto;
use App\Modules\Catalogo\Services\VerificarConceptoDisponible;
use App\Modules\Pedidos\Services\AgregarYQuitarDelCarrito;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class SevenModuleBoundariesTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_eight_modules_are_real_and_module_contracts_are_resolvable(): void
    {
        foreach (['Sispagos', 'Catalogo', 'Usuarios', 'Pedidos', 'Pagos', 'Tesoreria', 'Seguridad', 'Asistente'] as $module) {
            $this->assertFileExists(app_path("Modules/{$module}/routes.php"));
        }

        $this->assertInstanceOf(VerificarConceptoDisponible::class, app(DisponibilidadConcepto::class));
        $this->assertInstanceOf(PedirRespuestaAgenteOtia::class, app(GeneradorRespuestasIA::class));
        $this->assertNotNull(app('router')->getRoutes()->getByName('api.tienda.catalogo.index'));
        $this->assertNotNull(app('router')->getRoutes()->getByName('api.tienda.carritos.add'));
        $this->assertNotNull(app('router')->getRoutes()->getByName('api.acceso.perfil.show'));
        $this->assertNotNull(app('router')->getRoutes()->getByName('api.asistente.mensajes.store'));
    }

    public function test_pedidos_asks_catalogo_instead_of_querying_the_legacy_tables_directly(): void
    {
        $this->app->instance(DisponibilidadConcepto::class, new class implements DisponibilidadConcepto {
            public function sePuedePedir(int $catalogItemId): bool
            {
                return false;
            }
        });

        $service = app(AgregarYQuitarDelCarrito::class);
        $created = $service->crearCarrito();

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('CATALOG_ITEM_UNAVAILABLE');

        // This test has no tm_* fixtures: an old direct SQL join would fail here.
        $service->agregarConcepto($created['token'], 999, 1);
    }

    public function test_pedidos_does_not_import_services_of_catalogo_or_pagos(): void
    {
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(app_path('Modules/Pedidos')));
        foreach ($files as $file) {
            if ($file->isFile() && $file->getExtension() === 'php') {
                $this->assertDoesNotMatchRegularExpression(
                    '/App\\\\Modules\\\\(Catalogo|Pagos)\\\\Services\\\\/',
                    (string) file_get_contents($file->getPathname()),
                    "Pedidos importa un Service ajeno en {$file->getPathname()}"
                );
            }
        }
    }

    public function test_no_laravel_migration_modifies_the_sispagos_schema(): void
    {
        foreach (glob(database_path('migrations/*.php')) as $file) {
            $contents = file_get_contents($file);
            $this->assertIsString($contents);
            $this->assertDoesNotMatchRegularExpression(
                '/Schema::(?:create|table|drop|rename|dropIfExists)\s*\(\s*[\x27"]tm_/i',
                $contents,
                "SISPAGOS table modified in {$file}"
            );
        }
    }
}
