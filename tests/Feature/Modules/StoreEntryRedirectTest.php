<?php

namespace Tests\Feature\Modules;

use Tests\TestCase;

class StoreEntryRedirectTest extends TestCase
{
    public function test_login_uno_redirige_a_login(): void
    {
        $this->get('/tienda?login=1')->assertRedirect(route('tienda.login'));
    }

    public function test_q_redirige_al_catalogo_con_query(): void
    {
        $this->get('/tienda?q=x')->assertRedirect('/tienda/catalogo?q=x');
    }

    public function test_category_y_view_redirigen_al_catalogo(): void
    {
        $this->get('/tienda?category=salud')->assertRedirect('/tienda/catalogo?category=salud');
        $this->get('/tienda?view=grid')->assertRedirect('/tienda/catalogo?view=grid');
    }

    public function test_tienda_sin_parametros_responde_inicio(): void
    {
        $this->get('/tienda')->assertOk();
    }
}
