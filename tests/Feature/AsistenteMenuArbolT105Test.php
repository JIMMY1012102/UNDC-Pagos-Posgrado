<?php

namespace Tests\Feature;

use App\Modules\Asistente\Services\PreguntasFrecuentesAsistente;
use App\Modules\Asistente\Services\MenuPreguntasAsistente;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

/** T105: menú guiado en árbol (docs/OTIA_MENU.json), sin IA y con respaldo a la lista plana. */
class AsistenteMenuArbolT105Test extends TestCase
{
    /** @return array<string, mixed> */
    private function menuValido(): array
    {
        return [
            'version' => 1,
            'raiz' => ['a', 'b', 'c', 'd'],
            'nodos' => [
                ['id' => 'a', 'etiqueta' => 'Tema A', 'hijos' => ['a1', 'a2']],
                ['id' => 'a1', 'etiqueta' => 'Pregunta A1', 'respuesta' => 'Respuesta A1', 'relacionados' => ['a2']],
                ['id' => 'a2', 'etiqueta' => 'Pregunta A2', 'respuesta' => 'Respuesta A2', 'relacionados' => ['a1']],
                ['id' => 'b', 'etiqueta' => 'Tema B', 'hijos' => ['b1']],
                ['id' => 'b1', 'etiqueta' => 'Pregunta B1', 'respuesta' => 'Respuesta B1', 'relacionados' => ['a1']],
                ['id' => 'c', 'etiqueta' => 'Tema C', 'hijos' => ['c1']],
                ['id' => 'c1', 'etiqueta' => 'Subtema C1', 'hijos' => ['c11']],
                ['id' => 'c11', 'etiqueta' => 'Pregunta C11', 'respuesta' => 'Respuesta C11', 'relacionados' => ['a1']],
                ['id' => 'd', 'etiqueta' => 'Tema D', 'hijos' => ['d1']],
                ['id' => 'd1', 'etiqueta' => 'Pregunta D1', 'respuesta' => 'Respuesta D1', 'relacionados' => ['a1']],
            ],
        ];
    }

    /** @param array<string, mixed> $menu */
    private function conMenu(array $menu): MenuPreguntasAsistente
    {
        return $this->conTexto(json_encode($menu, JSON_UNESCAPED_UNICODE));
    }

    private function conTexto(string $json): MenuPreguntasAsistente
    {
        $ruta = tempnam(sys_get_temp_dir(), 'otia-menu-');
        file_put_contents($ruta, $json);
        $this->beforeApplicationDestroyed(static fn () => @unlink($ruta));

        return new MenuPreguntasAsistente(new PreguntasFrecuentesAsistente, $ruta);
    }

    private function proveedor(): void
    {
        config(['services.gemini.api_key' => 'k', 'services.gemini.model' => 'm',
            'services.gemini.fallback_models' => [], 'services.gemini.fallback_model' => null,
            'services.assistant_agent.token' => null]);
        foreach (['asistente-min:ip:127.0.0.1', 'asistente-dia:ip:127.0.0.1'] as $clave) {
            RateLimiter::clear(md5('asistente-mensajes'.$clave));
        }
    }

    public function test_el_menu_real_es_valido_y_respeta_los_limites(): void
    {
        $datos = json_decode((string) file_get_contents(base_path('docs/OTIA_MENU.json')), true);

        $this->assertSame([], MenuPreguntasAsistente::validarMenu($datos));
        $this->assertGreaterThanOrEqual(4, count($datos['raiz']));
        $this->assertLessThanOrEqual(6, count($datos['raiz']));

        foreach ($datos['nodos'] as $nodo) {
            $this->assertLessThanOrEqual(40, mb_strlen($nodo['etiqueta']), $nodo['id']);
            $this->assertLessThanOrEqual(350, mb_strlen($nodo['respuesta'] ?? ''), $nodo['id']);
        }
    }

    public function test_desde_inicio_se_llega_a_cualquier_respuesta_en_tres_toques_o_menos(): void
    {
        $menu = new MenuPreguntasAsistente(new PreguntasFrecuentesAsistente);
        $pendientes = [[$menu->buscarOpcionDelMenu(), 0]];
        $respuestas = 0;

        while ($pendientes) {
            [$nodo, $toques] = array_pop($pendientes);

            foreach ($nodo['hijos'] as $hijo) {
                $siguiente = $menu->buscarOpcionDelMenu($hijo['id']);
                $this->assertLessThanOrEqual(3, $toques + 1, $hijo['id']);
                $siguiente['respuesta'] !== null ? $respuestas++ : null;
                $pendientes[] = [$siguiente, $toques + 1];
            }

            if ($nodo['respuesta'] !== null) {
                $this->assertGreaterThanOrEqual(1, count($nodo['hijos']) + count($nodo['relacionados']));
                $this->assertLessThanOrEqual(3, count($nodo['relacionados']));
            }
        }

        $this->assertGreaterThan(10, $respuestas);
    }

    public function test_las_respuestas_no_inventan_datos_fuera_de_la_guia(): void
    {
        $guia = (string) file_get_contents(base_path('docs/GUIA_USUARIO_OTIA.md'));
        $datos = json_decode((string) file_get_contents(base_path('docs/OTIA_MENU.json')), true);

        foreach ($datos['nodos'] as $nodo) {
            $texto = ($nodo['respuesta'] ?? '').' '.$nodo['etiqueta'];
            $this->assertDoesNotMatchRegularExpression('/S\/|soles|\d{6,}|@|https?:/i', $texto, $nodo['id']);

            // Todo rutas /tienda/... mencionada debe existir en la guía.
            preg_match_all('#/tienda/[a-z-]+#', $texto, $rutas);
            foreach ($rutas[0] as $ruta) {
                $this->assertStringContainsString($ruta, $guia, $nodo['id'].' '.$ruta);
            }
        }
    }

    public function test_validacion_acepta_un_menu_correcto_con_tres_niveles(): void
    {
        $this->assertSame([], MenuPreguntasAsistente::validarMenu($this->menuValido()));
    }

    public function test_validacion_detecta_ids_duplicados_hijos_rotos_y_cuatro_niveles(): void
    {
        $menu = $this->menuValido();
        $menu['nodos'][] = ['id' => 'a1', 'etiqueta' => 'Repetido', 'respuesta' => 'x'];
        $this->assertStringContainsString('duplicado', implode('|', MenuPreguntasAsistente::validarMenu($menu)));

        $menu = $this->menuValido();
        $menu['nodos'][0]['hijos'][] = 'no-existe';
        $this->assertStringContainsString('inexistente', implode('|', MenuPreguntasAsistente::validarMenu($menu)));

        $menu = $this->menuValido();
        $menu['nodos'][7] = ['id' => 'c11', 'etiqueta' => 'Nivel 3', 'hijos' => ['c111']];
        $menu['nodos'][] = ['id' => 'c111', 'etiqueta' => 'Nivel 4', 'respuesta' => 'x', 'relacionados' => ['a1']];
        $this->assertStringContainsString('niveles', implode('|', MenuPreguntasAsistente::validarMenu($menu)));
    }

    public function test_validacion_detecta_ciclos(): void
    {
        $menu = $this->menuValido();
        $menu['nodos'][2] = ['id' => 'a2', 'etiqueta' => 'Vuelve', 'hijos' => ['a']];

        $this->assertStringContainsString('Ciclo', implode('|', MenuPreguntasAsistente::validarMenu($menu)));
    }

    public function test_validacion_detecta_textos_largos(): void
    {
        $menu = $this->menuValido();
        $menu['nodos'][1]['etiqueta'] = str_repeat('e', 41);
        $this->assertStringContainsString('etiqueta', implode('|', MenuPreguntasAsistente::validarMenu($menu)));

        $menu = $this->menuValido();
        $menu['nodos'][1]['respuesta'] = str_repeat('r', 351);
        $this->assertStringContainsString('respuesta', implode('|', MenuPreguntasAsistente::validarMenu($menu)));
    }

    public function test_validacion_exige_de_cuatro_a_seis_temas_y_hojas_con_respuesta(): void
    {
        $menu = $this->menuValido();
        $menu['raiz'] = ['a', 'b', 'c'];
        $this->assertStringContainsString('entre 4 y 6', implode('|', MenuPreguntasAsistente::validarMenu($menu)));

        $menu = $this->menuValido();
        unset($menu['nodos'][1]['respuesta']);
        $this->assertStringContainsString('hoja necesita respuesta', implode('|', MenuPreguntasAsistente::validarMenu($menu)));
    }

    public function test_con_json_roto_se_vuelve_a_la_lista_plana_de_t104(): void
    {
        $menu = $this->conTexto('{ esto no es json');
        $raiz = $menu->buscarOpcionDelMenu();

        $plana = (new PreguntasFrecuentesAsistente)->listarPreguntas();
        $this->assertNotEmpty($plana);
        $this->assertCount(count($plana), $raiz['hijos']);
        $this->assertNotNull($menu->buscarRespuesta($plana[0]['id']));

        $invalido = $this->menuValido();
        $invalido['nodos'][0]['hijos'][] = 'no-existe';
        $this->assertSame(count($plana), count($this->conMenu($invalido)->buscarOpcionDelMenu()['hijos']));
    }

    public function test_un_menu_valido_se_sirve_con_padre_nivel_y_relacionados(): void
    {
        $menu = $this->conMenu($this->menuValido());

        $this->assertSame(['a', 'b', 'c', 'd'], array_column($menu->buscarOpcionDelMenu()['hijos'], 'id'));
        $this->assertSame(0, $menu->buscarOpcionDelMenu()['nivel']);

        $tema = $menu->buscarOpcionDelMenu('c1');
        $this->assertSame('c', $tema['padre']);
        $this->assertSame(2, $tema['nivel']);
        $this->assertNull($tema['respuesta']);

        $hoja = $menu->buscarOpcionDelMenu('c11');
        $this->assertSame('Respuesta C11', $hoja['respuesta']);
        $this->assertSame(3, $hoja['nivel']);
        $this->assertSame('a1', $hoja['relacionados'][0]['id']);
        $this->assertNull($menu->buscarRespuesta('c1'));
        $this->assertNull($menu->buscarOpcionDelMenu('zzz'));
    }

    public function test_la_api_navega_raiz_tema_y_pregunta_sin_ia_ni_tope(): void
    {
        $this->proveedor();
        config(['services.asistente.limite_diario' => 1]);
        Http::fake(['*' => Http::response(['candidates' => [['content' => ['parts' => [['text' => 'respuesta IA']]]]]])]);

        $raiz = $this->getJson('/api/v1/asistente/preguntas')->assertOk()
            ->assertJsonPath('data.id', 'inicio')->assertJsonPath('data.nivel', 0);
        $this->assertCount(6, $raiz->json('data.hijos'));
        $this->assertContains('Pagar mi pedido', array_column($raiz->json('data.hijos'), 'etiqueta'));

        $tema = $this->getJson('/api/v1/asistente/preguntas?nodo=pagar')->assertOk()
            ->assertJsonPath('data.padre', 'inicio')->assertJsonPath('data.respuesta', null);
        $this->assertContains('pagar-como', array_column($tema->json('data.hijos'), 'id'));

        $this->getJson('/api/v1/asistente/preguntas?nodo=pagar-como')->assertOk()
            ->assertJsonPath('data.padre', 'pagar')->assertSee('Culqi', false);

        $this->postJson('/api/v1/asistente/mensajes', ['faq_id' => 'pagar-como'])->assertOk()
            ->assertJsonPath('data.nodo.id', 'pagar-como')
            ->assertJsonPath('data.nodo.padre', 'pagar')
            ->assertJsonStructure(['data' => ['answer', 'nodo' => ['relacionados' => [['id', 'etiqueta']]]]]);

        Http::assertNothingSent();

        // El tope (1) sigue intacto: el primer texto libre todavía llega a la IA.
        $this->postJson('/api/v1/asistente/mensajes', ['message' => 'Hola'])
            ->assertOk()->assertJsonPath('data.answer', 'respuesta IA');
        Http::assertSentCount(1);
    }

    public function test_nodo_inexistente_da_404_y_un_tema_no_es_una_respuesta(): void
    {
        $this->proveedor();
        Http::fake();

        $this->getJson('/api/v1/asistente/preguntas?nodo=no-existe')->assertStatus(404)
            ->assertJsonPath('success', false);
        $this->postJson('/api/v1/asistente/mensajes', ['faq_id' => 'pagar'])->assertStatus(422);
        Http::assertNothingSent();
    }

    public function test_el_respaldo_cuando_la_ia_falla_ofrece_la_raiz_del_arbol(): void
    {
        $this->proveedor();
        Http::fake(['*' => Http::response(['error' => ['message' => 'quota']], 429)]);

        $respuesta = $this->postJson('/api/v1/asistente/mensajes', ['message' => 'Hola'])->assertOk()
            ->assertJsonPath('data.answer', PreguntasFrecuentesAsistente::FALLBACK);

        $this->assertSame(
            array_column((new MenuPreguntasAsistente(new PreguntasFrecuentesAsistente))->listarTemasPrincipales(), 'id'),
            array_column($respuesta->json('data.menu'), 'id'),
        );
    }
}
