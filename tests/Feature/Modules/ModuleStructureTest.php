<?php

namespace Tests\Feature\Modules;

use App\Modules\Asistente\Http\Controllers\ChatAsistenteController;
use App\Modules\Usuarios\Http\Controllers\RegistroIngresoYPerfilController;
use App\Modules\Usuarios\Http\Controllers\PerfilCompradorApiController;
use App\Modules\Usuarios\Http\Controllers\EntrarConGoogleController;
use Tests\TestCase;

class ModuleStructureTest extends TestCase
{
    public function test_each_business_module_has_an_independent_route_file(): void
    {
        foreach (['Sispagos', 'Catalogo', 'Usuarios', 'Pedidos', 'Pagos', 'Tesoreria', 'Seguridad', 'Asistente'] as $module) {
            $this->assertFileExists(app_path("Modules/{$module}/routes.php"));
        }
    }

    public function test_homepage_still_works_before_the_store_is_implemented(): void
    {
        $this->get('/')->assertOk();
    }

    public function test_existing_account_routes_resolve_to_the_usuarios_module(): void
    {
        $actions = [
            'tienda.registro' => [RegistroIngresoYPerfilController::class, 'mostrarRegistro'],
            'tienda.registro.store' => [RegistroIngresoYPerfilController::class, 'registrarComprador'],
            'tienda.login.store' => [RegistroIngresoYPerfilController::class, 'iniciarSesion'],
            'tienda.perfil' => [RegistroIngresoYPerfilController::class, 'mostrarPerfil'],
            'tienda.perfil.store' => [RegistroIngresoYPerfilController::class, 'guardarPerfil'],
            'api.acceso.estado' => [PerfilCompradorApiController::class, 'consultarSiPerfilEstaCompleto'],
            'api.acceso.perfil.show' => [PerfilCompradorApiController::class, 'verPerfil'],
            'api.acceso.perfil.update' => [PerfilCompradorApiController::class, 'guardarPerfil'],
            'auth.google.redirect' => [EntrarConGoogleController::class, 'irAGoogle'],
            'auth.google.callback' => [EntrarConGoogleController::class, 'recibirRespuestaDeGoogle'],
            'auth.logout' => [EntrarConGoogleController::class, 'cerrarSesion'],
            'api.asistente.mensajes.store' => [ChatAsistenteController::class, null],
        ];

        foreach ($actions as $name => [$controller, $method]) {
            $route = app('router')->getRoutes()->getByName($name);
            $this->assertNotNull($route, $name);
            // Invokable controllers are stored by Laravel as the class name alone.
            $expectedAction = $method === null ? $controller : $controller.'@'.$method;
            $this->assertSame($expectedAction, $route->getActionName(), $name);
            $this->assertInstanceOf($controller, app($controller));
        }
    }
}
