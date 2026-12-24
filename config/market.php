<?php

return [
    // Interruptor de «olvidé mi contraseña» y «verificar correo».
    // Apagado (false) hasta que la OTI entregue el SMTP: las rutas nuevas responden 404.
    'account_mail_enabled' => (bool) env('MARKET_ACCOUNT_MAIL_ENABLED', false),
];
