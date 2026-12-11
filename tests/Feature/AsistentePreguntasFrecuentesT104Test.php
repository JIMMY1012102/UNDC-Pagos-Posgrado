<?php

namespace Tests\Feature;

use App\Modules\Asistente\Services\AssistantFaq;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

/** T104: preguntas frecuentes de OTIA sin IA y respaldo cuando el proveedor falla o se agota el tope. */
class AsistentePreguntasFrecuentesT104Test extends TestCase
{
    private function proveedor(): void
    {
        config(['services.gemini.api_key' => 'k', 'services.gemini.model' => 'm',
            'services.gemini.fallback_models' => [], 'services.gemini.fallback_model' => null,
            'services.assistant_agent.token' => null]);
        foreach (['asistente-min:ip:127.0.0.1', 'asistente-dia:ip:127.0.0.1'] as $clave) {
            RateLimiter::clear(md5('asistente-mensajes'.$clave));
        }
    }

    public function test_la_lista_sale_de_la_guia(): void
    {
        $respuesta = $this->getJson('/api/v1/asistente/preguntas')->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure(['data' => [['id', 'pregunta']]]);

        $preguntas = collect($respuesta->json('data'))->pluck('pregunta');
        $this->assertContains('¿Cómo pago?', $preguntas);
        $this->assertContains('¿Dónde veo mis pedidos?', $preguntas);
        $this->assertNotContains('Preguntas frecuentes', $preguntas);
        $this->assertSame($preguntas->unique()->count(), $preguntas->count());
        $this->assertArrayNotHasKey('respuesta', $respuesta->json('data.0'));
    }

    public function test_faq_id_responde_con_la_guia_sin_llamar_a_la_ia_ni_gastar_el_tope(): void
    {
        $this->proveedor();
        config(['services.asistente.limite_diario' => 1]);
        Http::fake(['*' => Http::response(['candidates' => [['content' => ['parts' => [['text' => 'respuesta IA']]]]]])]);

        $id = collect($this->getJson('/api/v1/asistente/preguntas')->json('data'))
            ->firstWhere('pregunta', '¿Cómo pago?')['id'];

        foreach (range(1, 3) as $_) {
            $this->postJson('/api/v1/asistente/mensajes', ['faq_id' => $id])->assertOk()
                ->assertJsonPath('success', true)
                ->assertJsonMissingPath('data.faq')
                ->assertSee('Pay-me', false);
        }
        Http::assertNothingSent();

        // El tope (1) sigue intacto: el primer texto libre todavía llega a la IA.
        $this->postJson('/api/v1/asistente/mensajes', ['message' => 'Hola'])
            ->assertOk()->assertJsonPath('data.answer', 'respuesta IA');
        Http::assertSentCount(1);
    }

    public function test_el_texto_libre_sigue_yendo_a_la_ia(): void
    {
        $this->proveedor();
        Http::fake(['*' => Http::response(['candidates' => [['content' => ['parts' => [['text' => 'hola desde IA']]]]]])]);

        $this->postJson('/api/v1/asistente/mensajes', ['message' => 'Hola'])
            ->assertOk()->assertJsonPath('data.answer', 'hola desde IA')->assertJsonMissingPath('data.faq');
        Http::assertSentCount(1);
    }

    public function test_un_429_del_proveedor_devuelve_mensaje_amable_con_preguntas(): void
    {
        $this->proveedor();
        Http::fake(['*' => Http::response(['error' => ['message' => 'quota']], 429)]);

        $this->postJson('/api/v1/asistente/mensajes', ['message' => 'Hola'])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.answer', AssistantFaq::FALLBACK)
            ->assertJsonStructure(['data' => ['faq' => [['id', 'pregunta']]]]);
    }

    public function test_faq_id_inexistente_responde_422(): void
    {
        $this->proveedor();
        Http::fake();

        $this->postJson('/api/v1/asistente/mensajes', ['faq_id' => 'no-existe'])
            ->assertStatus(422)->assertJsonPath('success', false);
        Http::assertNothingSent();
    }

    public function test_sin_mensaje_ni_faq_id_responde_422(): void
    {
        $this->postJson('/api/v1/asistente/mensajes', [])->assertStatus(422);
    }
}
