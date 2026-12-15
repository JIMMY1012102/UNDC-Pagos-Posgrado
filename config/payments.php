<?php

$paymeEnv = (string) env('PAYME_ENV', 'preprod');
$list = static fn (string $value): array => array_values(array_filter(array_map('trim', explode(',', $value))));

return [
    // Solo queda habilitado con PAYME_ENABLED=true, un ambiente válido y las cuatro credenciales.
    // Sin llave pública no se puede verificar la firma de las notificaciones: tampoco se cobra.
    'payme_enabled' => filter_var(env('PAYME_ENABLED', false), FILTER_VALIDATE_BOOL)
        && in_array($paymeEnv, ['preprod', 'production'], true)
        && filled(env('PAYME_CLIENT_ID'))
        && filled(env('PAYME_CLIENT_SECRET'))
        && filled(env('PAYME_MERCHANT_CODE'))
        && filled(env('PAYME_PUBLIC_KEY_PATH')),
    'attempt_reconcile_after_minutes' => 30,

    'payme' => [
        'env' => $paymeEnv,
        'client_id' => env('PAYME_CLIENT_ID'),
        'client_secret' => env('PAYME_CLIENT_SECRET'),
        'merchant_code' => env('PAYME_MERCHANT_CODE'),
        'api_version' => env('PAYME_API_VERSION') ?: '1709847567',
        'public_key_path' => env('PAYME_PUBLIC_KEY_PATH'),
        'methods' => $list((string) env('PAYME_METHODS', '')),
        // Segundos por llamada. Token + consulta deben caber en los 10 s del webhook.
        'timeout' => (int) env('PAYME_TIMEOUT', 4),
        // Opcional: JSON que reemplaza campos del cuerpo de POST /nonce (por defecto: action, audience, client_id y scope de la documentación).
        'nonce_body' => (string) env('PAYME_NONCE_BODY', ''),
        // Se usan solo cuando el comprador no registró el dato.
        'billing_defaults' => [
            'phone_country_code' => env('PAYME_DEFAULT_PHONE_COUNTRY_CODE', '51'),
            'phone' => env('PAYME_DEFAULT_PHONE', '000000000'),
            'address_line_1' => env('PAYME_DEFAULT_ADDRESS', 'No especificado'),
            'address_line_2' => env('PAYME_DEFAULT_ADDRESS_LINE_2', 'No especificado'),
            'city' => env('PAYME_DEFAULT_CITY', 'Cañete'),
            'region' => env('PAYME_DEFAULT_REGION', 'Lima'),
            'country' => env('PAYME_DEFAULT_COUNTRY', 'PE'),
        ],
        // Dominios no documentados (orígenes https separados por coma).
        'csp' => [
            'connect-src' => $list((string) env('PAYME_CSP_CONNECT_SRC', '')),
            'frame-src' => $list((string) env('PAYME_CSP_FRAME_SRC', '')),
            'img-src' => $list((string) env('PAYME_CSP_IMG_SRC', '')),
        ],
        'environments' => [
            'preprod' => [
                'auth' => 'https://auth.preprod.alignet.io',
                'api' => 'https://api.preprod.alignet.io',
                'flex_origin' => 'https://flex.dev.pay-me.cloud',
            ],
            'production' => [
                'auth' => 'https://auth.alignet.io',
                'api' => 'https://api.alignet.io',
                'flex_origin' => 'https://flex.alignet.io',
            ],
        ],
    ],
];
