<?php

// Culqi es la única pasarela. Queda habilitada solo con CULQI_ENABLED=true, las dos llaves
// y una llave privada sk_test_/sk_live_.
$culqiEnabled = filter_var(env('CULQI_ENABLED', false), FILTER_VALIDATE_BOOL)
    && filled(env('CULQI_PUBLIC_KEY'))
    && filled(env('CULQI_SECRET_KEY'))
    && preg_match('/^sk_(test|live)_/', (string) env('CULQI_SECRET_KEY')) === 1;

return [
    'culqi_enabled' => $culqiEnabled,
    'attempt_reconcile_after_minutes' => 30,

    'culqi' => [
        'public_key' => env('CULQI_PUBLIC_KEY'),
        'secret_key' => env('CULQI_SECRET_KEY'),
        'api_base' => 'https://api.culqi.com',
        'timeout' => (int) env('CULQI_TIMEOUT', 15),
        'checkout_script' => 'https://js.culqi.com/checkout-js',
        'three_ds_script' => 'https://3ds.culqi.com',
        'title' => env('CULQI_TITLE', 'UNDC Posgrado'),
        // Orígenes que la CSP permite con Culqi activo (por directiva).
        'csp' => [
            'script-src' => ['https://js.culqi.com', 'https://3ds.culqi.com', 'https://checkout.culqi.com', 'https://checkoutview.culqi.com', 'https://secure.culqi.com', 'https://centinelapi.cardinalcommerce.com', 'https://centinelapistag.cardinalcommerce.com', 'https://client.cardinaltrusted.com', 'https://cas.client.cardinaltrusted.com'],
            'style-src' => ['https://js.culqi.com'],
            'connect-src' => ['https://api.culqi.com', 'https://js.culqi.com', 'https://3ds.culqi.com', 'https://checkoutview.culqi.com', 'https://secure.culqi.com', 'https://centinelapi.cardinalcommerce.com', 'https://centinelapistag.cardinalcommerce.com', 'https://client.cardinaltrusted.com', 'https://cas.client.cardinaltrusted.com'],
            // checkoutview: iframe del Checkout Custom; secure.culqi.com y Cardinal: verificación 3DS (vistos en sus scripts, no en la documentación).
            'frame-src' => ['https://api.culqi.com', 'https://js.culqi.com', 'https://checkout.culqi.com', 'https://3ds.culqi.com', 'https://checkoutview.culqi.com', 'https://secure.culqi.com', 'https://centinelapi.cardinalcommerce.com', 'https://centinelapistag.cardinalcommerce.com', 'https://client.cardinaltrusted.com', 'https://cas.client.cardinaltrusted.com'],
            'img-src' => ['https://static.culqi.com'],
            // Verificación 3DS: la librería de Culqi envía formularios ocultos al verificador del banco (Cardinal).
            // Sin este permiso el navegador los bloquea en silencio y el pago se queda cargando.
            'form-action' => ['https://centinelapi.cardinalcommerce.com', 'https://centinelapistag.cardinalcommerce.com', 'https://client.cardinaltrusted.com', 'https://cas.client.cardinaltrusted.com'],
        ],
    ],
];
