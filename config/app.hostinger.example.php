<?php
/**
 * Configuración de Aplicación para HOSTINGER
 *
 * INSTRUCCIONES:
 * 1. Copia este archivo y renómbralo a 'app.php'
 * 2. Cambia 'app_url' por tu dominio real
 * 3. Actualiza la información de tu empresa
 */

return [
    // Configuración general
    'app_name' => 'Sistema de Cotizaciones',

    // ⚠️ IMPORTANTE: Cambiar por tu dominio real de Hostinger
    // Ejemplos:
    // - 'https://miempresa.com'
    // - 'https://miempresa.com/inventario' (si está en subcarpeta)
    // - 'https://inventario.miempresa.com' (si es subdominio)
    'app_url' => 'https://tudominio.com',  // ← CAMBIAR AQUÍ

    'timezone' => 'America/Lima',

    // Información de la empresa (actualiza con tus datos reales)
    'company' => [
        'name' => 'Empresa de Inventarios S.A.C.',              // ← CAMBIAR
        'slogan' => 'Tu socio confiable en soluciones de inventario',
        'description' => 'Ofrecemos productos de alta calidad con el mejor servicio al cliente. Contamos con más de 10 años de experiencia en el mercado.',

        // Datos de contacto
        'email' => 'contacto@empresa.com',                      // ← CAMBIAR
        'phone' => '+51 930 705 164',                           // ← CAMBIAR
        'address' => 'Av. Principal 123, Lima, Perú',           // ← CAMBIAR
        'hours' => 'Lunes a Viernes: 9:00 AM - 6:00 PM<br>Sábados: 9:00 AM - 1:00 PM',

        // Ubicación en el mapa (OpenStreetMap)
        // Puedes obtener las coordenadas en: https://www.openstreetmap.org
        'map' => [
            'lat' => -12.0464,    // Latitud  ← CAMBIAR
            'lng' => -77.0428,    // Longitud ← CAMBIAR
            'zoom' => 15
        ],

        // Redes sociales (opcional)
        'social' => [
            'facebook' => 'https://facebook.com/tuempresa',     // ← CAMBIAR o dejar vacío
            'instagram' => 'https://instagram.com/tuempresa',   // ← CAMBIAR o dejar vacío
            'whatsapp' => '+51930705164'                        // ← CAMBIAR (solo números)
        ]
    ],

    // Configuración de sesión
    'session' => [
        'lifetime' => 120, // Minutos
        'cookie_name' => 'inventario_session'
    ],

    // Configuración de seguridad
    'security' => [
        'max_login_attempts' => 5,
        'lockout_time' => 900, // 15 minutos en segundos
    ]
];

/**
 * EJEMPLO DE CONFIGURACIÓN COMPLETA:
 *
 * return [
 *     'app_name' => 'Sistema de Inventarios XYZ',
 *     'app_url' => 'https://inventarios.miempresa.com',
 *     'timezone' => 'America/Lima',
 *     'company' => [
 *         'name' => 'Mi Empresa S.A.C.',
 *         'email' => 'ventas@miempresa.com',
 *         'phone' => '+51 987 654 321',
 *         'address' => 'Av. Los Empresarios 456, San Isidro, Lima',
 *         ...
 *     ]
 * ];
 */
