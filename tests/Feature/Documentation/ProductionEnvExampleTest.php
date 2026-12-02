<?php

namespace Tests\Feature\Documentation;

use Tests\TestCase;

class ProductionEnvExampleTest extends TestCase
{
    public function test_production_env_example_is_safe(): void
    {
        $parse = static function (string $path): array {
            $values = [];

            foreach (file($path, FILE_IGNORE_NEW_LINES) as $line) {
                if ($line === '' || str_starts_with($line, '#')) {
                    continue;
                }

                if (preg_match('/^([A-Za-z_][A-Za-z0-9_]*)=(.*)$/', $line, $matches)) {
                    $values[$matches[1]] = $matches[2];
                }
            }

            return $values;
        };

        $production = $parse(base_path('.env.production.example'));
        $base = $parse(base_path('.env.example'));

        $this->assertEqualsCanonicalizing([
            'APP_ENV' => 'production',
            'APP_DEBUG' => 'false',
            'APP_URL' => 'https://CAMBIAR-DOMINIO',
            'APP_KEY' => '',
            'LOG_LEVEL' => 'warning',
            'SESSION_ENCRYPT' => 'true',
            'SESSION_SECURE_COOKIE' => 'true',
            'PAYME_ENABLED' => 'false',
        ], array_intersect_key($production, array_flip([
            'APP_ENV', 'APP_DEBUG', 'APP_URL', 'APP_KEY', 'LOG_LEVEL',
            'SESSION_ENCRYPT', 'SESSION_SECURE_COOKIE', 'PAYME_ENABLED',
        ])));

        foreach ($production as $key => $value) {
            if (preg_match('/PASSWORD|SECRET|TOKEN|_KEY/', $key)) {
                $this->assertSame('', $value, "$key must be empty");
            }
        }

        $this->assertSame([], array_diff(array_keys($base), array_keys($production)));
    }
}
