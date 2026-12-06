<?php

namespace Tests\Feature\Modules;

use App\Modules\Asistente\Services\AssistantCatalogContext;
use App\Modules\Asistente\Services\AssistantGuideContext;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AssistantTest extends TestCase
{
    public function test_message_endpoint_uses_the_configured_gemini_provider_without_csrf(): void
    {
        config([
            'services.gemini.api_key' => 'test-api-key',
            'services.gemini.model' => 'test-model',
            'services.gemini.fallback_models' => [],
            'services.gemini.fallback_model' => null,
        ]);

        $url = 'https://generativelanguage.googleapis.com/v1beta/models/test-model:generateContent';

        Http::fake([
            $url => Http::response([
                'candidates' => [[
                    'content' => ['parts' => [['text' => 'Hola, ¿en qué puedo ayudarte?']]],
                ]],
            ]),
        ]);

        $this->postJson('/api/v1/asistente/mensajes', ['message' => 'Hola'])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.answer', 'Hola, ¿en qué puedo ayudarte?');

        Http::assertSent(fn (Request $request): bool => $request->url() === $url
            && $request->hasHeader('x-goog-api-key', 'test-api-key')
            && data_get($request->data(), 'contents.0.parts.0.text') === 'Hola');
    }

    public function test_provider_tries_models_in_configured_order_until_one_answers(): void
    {
        config([
            'services.gemini.api_key' => 'test-api-key',
            'services.gemini.model' => 'primary-model',
            'services.gemini.fallback_models' => ['backup-one', 'backup-two', 'backup-three'],
            'services.gemini.fallback_model' => null,
        ]);

        $attemptedModels = [];

        Http::fake(function (Request $request) use (&$attemptedModels) {
            $path = explode('/models/', $request->url(), 2)[1] ?? '';
            $model = explode(':', $path, 2)[0];
            $attemptedModels[] = $model;

            if ($model === 'primary-model') {
                return Http::response(['error' => ['message' => 'quota exceeded']], 429);
            }

            if ($model === 'backup-one') {
                return Http::response(['error' => ['message' => 'temporarily unavailable']], 503);
            }

            if ($model === 'backup-two') {
                return Http::response(['error' => ['message' => 'model unavailable']], 404);
            }

            return Http::response([
                'candidates' => [[
                    'content' => ['parts' => [['text' => 'Respondió el cuarto modelo.']]],
                ]],
            ]);
        });

        $this->postJson('/api/v1/asistente/mensajes', ['message' => 'Hola'])
            ->assertOk()
            ->assertJsonPath('data.answer', 'Respondió el cuarto modelo.');

        $this->assertSame(
            ['primary-model', 'backup-one', 'backup-two', 'backup-three'],
            $attemptedModels,
        );
        Http::assertSentCount(4);
    }

    public function test_legacy_single_fallback_model_remains_supported(): void
    {
        config([
            'services.gemini.api_key' => 'test-api-key',
            'services.gemini.model' => 'primary-model',
            'services.gemini.fallback_models' => [],
            'services.gemini.fallback_model' => 'legacy-fallback',
        ]);

        Http::fake(function (Request $request) {
            if (str_contains($request->url(), '/primary-model:')) {
                return Http::response(['error' => ['message' => 'temporarily unavailable']], 503);
            }

            return Http::response([
                'candidates' => [[
                    'content' => ['parts' => [['text' => 'Respuesta heredada.']]],
                ]],
            ]);
        });

        $this->postJson('/api/v1/asistente/mensajes', ['message' => 'Hola'])
            ->assertOk()
            ->assertJsonPath('data.answer', 'Respuesta heredada.');

        Http::assertSentCount(2);
    }

    public function test_authentication_errors_do_not_consume_fallback_models(): void
    {
        config([
            'services.gemini.api_key' => 'test-api-key',
            'services.gemini.model' => 'primary-model',
            'services.gemini.fallback_models' => ['backup-one', 'backup-two'],
            'services.gemini.fallback_model' => null,
        ]);

        Http::fake([
            'https://generativelanguage.googleapis.com/*' => Http::response(['error' => ['message' => 'invalid API key']], 401),
        ]);

        $this->postJson('/api/v1/asistente/mensajes', ['message' => 'Hola'])
            ->assertStatus(503)
            ->assertJsonPath('success', false);

        Http::assertSentCount(1);
    }

    public function test_connection_failure_returns_without_repeating_the_same_remote_request(): void
    {
        config([
            'services.gemini.api_key' => 'test-api-key',
            'services.gemini.model' => 'primary-model',
            'services.gemini.fallback_models' => ['backup-one', 'backup-two', 'backup-three'],
            'services.gemini.fallback_model' => null,
        ]);

        $attempts = 0;

        Http::fake(function () use (&$attempts) {
            $attempts++;

            throw new ConnectionException('connection unavailable');
        });

        $this->postJson('/api/v1/asistente/mensajes', ['message' => 'Hola'])
            ->assertStatus(503)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'No se pudo conectar con el servicio del asistente. Comprueba la conexión e inténtalo nuevamente.');

        $this->assertSame(1, $attempts);
    }

    public function test_message_is_required_and_has_a_maximum_length(): void
    {
        Http::fake();

        $this->postJson('/api/v1/asistente/mensajes', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('message');

        $this->postJson('/api/v1/asistente/mensajes', ['message' => str_repeat('a', 4001)])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('message');

        Http::assertNothingSent();
    }

    public function test_all_models_failing_returns_a_friendly_service_unavailable(): void
    {
        config([
            'services.gemini.api_key' => 'test-api-key',
            'services.gemini.model' => 'primary-model',
            'services.gemini.fallback_models' => ['backup-one', 'backup-two'],
            'services.gemini.fallback_model' => null,
        ]);

        Http::fake([
            'https://generativelanguage.googleapis.com/*' => Http::response(['error' => ['message' => 'private provider detail']], 503),
        ]);

        $this->postJson('/api/v1/asistente/mensajes', ['message' => 'Hola'])
            ->assertStatus(503)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'El asistente no está disponible en este momento. Inténtalo nuevamente más tarde.')
            ->assertDontSee('private provider detail');

        Http::assertSentCount(3);
    }

    public function test_missing_gemini_configuration_returns_service_unavailable_without_http_call(): void
    {
        config([
            'services.gemini.api_key' => null,
            'services.gemini.model' => null,
            'services.gemini.fallback_models' => [],
            'services.gemini.fallback_model' => null,
        ]);
        Http::fake();

        $this->postJson('/api/v1/asistente/mensajes', ['message' => 'Hola'])
            ->assertStatus(503)
            ->assertJsonPath('success', false);

        Http::assertNothingSent();
    }

    public function test_gemini_fallback_sends_system_instruction_and_catalog_context(): void
    {
        config([
            'services.gemini.api_key' => 'test-api-key',
            'services.gemini.model' => 'primary-model',
            'services.gemini.fallback_models' => ['backup-one'],
            'services.gemini.fallback_model' => null,
            'services.assistant_agent.token' => null,
        ]);

        $this->app->instance(AssistantCatalogContext::class, new class extends AssistantCatalogContext {
            public function __construct()
            {
            }

            public function build(): string
            {
                return '6.4 · CERTIFICADO DE ESTUDIOS MAESTRIA · S/ 72.00 · Constancias · Posgrado';
            }
        });

        $requests = [];

        Http::fake(function (Request $request) use (&$requests) {
            $requests[] = $request;

            if (str_contains($request->url(), '/primary-model:')) {
                return Http::response(['error' => ['message' => 'not found']], 404);
            }

            return Http::response([
                'candidates' => [['content' => ['parts' => [['text' => 'S/ 72.00']]]]],
            ]);
        });

        $this->postJson('/api/v1/asistente/mensajes', ['message' => '¿Cuánto cuesta el certificado de maestría?'])
            ->assertOk()
            ->assertJsonPath('data.answer', 'S/ 72.00');

        $this->assertCount(2, $requests);
        $system = data_get($requests[1]->data(), 'systemInstruction.parts.0.text');
        $this->assertStringContainsString('Escuela de Posgrado de la UNDC', $system);
        $this->assertStringContainsString('6.4 · CERTIFICADO DE ESTUDIOS MAESTRIA · S/ 72.00', $system);
        $this->assertStringContainsString('backup-one', $requests[1]->url());
    }

    private function systemInstructionSentWithGuide(?string $guidePath): string
    {
        config([
            'services.gemini.api_key' => 'test-api-key',
            'services.gemini.model' => 'primary-model',
            'services.gemini.fallback_models' => [],
            'services.gemini.fallback_model' => null,
            'services.assistant_agent.token' => null,
        ]);

        $this->app->instance(AssistantGuideContext::class, new AssistantGuideContext($guidePath));

        $requests = [];
        Http::fake(function (Request $request) use (&$requests) {
            $requests[] = $request;

            return Http::response([
                'candidates' => [['content' => ['parts' => [['text' => 'ok']]]]],
            ]);
        });

        $this->postJson('/api/v1/asistente/mensajes', ['message' => '¿Cómo pago?'])
            ->assertOk()
            ->assertJsonPath('data.answer', 'ok');

        $this->assertCount(1, $requests);

        return (string) data_get($requests[0]->data(), 'systemInstruction.parts.0.text');
    }

    public function test_system_message_includes_the_user_guide_when_it_exists(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'guia');
        file_put_contents($file, "# Guía\nPaso 1: elige tus productos. El pago en línea todavía no está activo.");

        try {
            $system = $this->systemInstructionSentWithGuide($file);
        } finally {
            @unlink($file);
        }

        $this->assertStringContainsString('GUÍA DE USO DE LA PÁGINA', $system);
        $this->assertStringContainsString('El pago en línea todavía no está activo', $system);
    }

    public function test_assistant_keeps_working_with_the_catalog_when_the_guide_is_missing_or_empty(): void
    {
        $system = $this->systemInstructionSentWithGuide(sys_get_temp_dir().'/no-existe-'.uniqid().'.md');
        $this->assertStringNotContainsString("GUÍA DE USO DE LA PÁGINA:\n", $system);
        $this->assertStringContainsString('No tienes la guía de uso', $system);
        $this->assertStringContainsString('Escuela de Posgrado de la UNDC', $system);

        $empty = tempnam(sys_get_temp_dir(), 'guia');
        try {
            $system = $this->systemInstructionSentWithGuide($empty);
        } finally {
            @unlink($empty);
        }
        $this->assertStringNotContainsString("GUÍA DE USO DE LA PÁGINA:\n", $system);
    }

    public function test_system_message_contains_the_middle_ground_style_rules(): void
    {
        $system = $this->systemInstructionSentWithGuide(null);

        $this->assertStringContainsString('resume los 4 pasos en UNA sola línea', $system);
        $this->assertStringContainsString('responde directo, sin repreguntar', $system);
        $this->assertStringContainsString('UNA sola pregunta para aclarar', $system);
        $this->assertStringContainsString('máximo de 3 a 4 líneas', $system);
        $this->assertStringContainsString('prohibido inventar oficinas, bancos o canales de pago', $system);
    }

    public function test_system_message_contains_the_warm_tone_rules(): void
    {
        $system = $this->systemInstructionSentWithGuide(null);

        $this->assertStringContainsString('si el usuario saluda', $system);
        $this->assertStringContainsString('responde el saludo con calidez', $system);
        $this->assertStringContainsString('frase corta y cálida que conecte', $system);
        $this->assertStringContainsString('nunca empieces seco con el dato', $system);
        $this->assertStringContainsString('Trátalo de tú', $system);
        $this->assertStringContainsString('un emoji por respuesta', $system);
        $this->assertStringContainsString('máximo 3 a 4 líneas', $system);
        $this->assertStringNotContainsString('ni emojis', $system);
        $this->assertStringNotContainsString('No uses saludos', $system);
    }

    public function test_the_real_user_guide_is_loaded_from_docs(): void
    {
        $this->assertStringContainsString('UNDC Market', (new AssistantGuideContext())->build());
    }
}
