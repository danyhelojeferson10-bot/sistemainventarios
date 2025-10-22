<?php
/**
 * Configuración General de la Aplicación
 */

return [
    // Configuración general
    'app_name' => 'Sistema de Cotizaciones',
    'app_url' => 'http://localhost/sistema-inventarios/public',
    'timezone' => 'America/Lima',

    // Información de la empresa
    'company' => [
        'name' => 'Empresa de Inventarios S.A.C.',
        'slogan' => 'Tu socio confiable en soluciones de inventario',
        'description' => 'Ofrecemos productos de alta calidad con el mejor servicio al cliente. Contamos con más de 5 años de experiencia en el mercado.',
        'email' => 'contacto@empresa.com',
        'phone' => '+51 930 705 164',
        'address' => 'Av. Principal 123, Lima, Perú',
        'hours' => 'Lunes a Viernes: 9:00 AM - 6:00 PM<br>Sábados: 9:00 AM - 1:00 PM',
        'map' => [
            'lat' => -7.166858, 
            'lng' => -78.510230,
            'zoom' => 15
        ],
        'social' => [
            'facebook' => 'https://facebook.com/empresa',
            'instagram' => 'https://instagram.com/empresa',
            'whatsapp' => '+51930705164'
        ]
    ],
    
    // Configuración de sesiones
    'session' => [
        'name' => 'INVENTARIO_SESSION',
        'lifetime' => 7200, // 2 horas en segundos
        'httponly' => true,
        'secure' => false, // Cambiar a true en producción con HTTPS
        'samesite' => 'Strict'
    ],
    
    // Configuración de seguridad
    'security' => [
        'csrf_token_name' => '_token',
        'max_login_attempts' => 3,
        'lockout_duration' => 900, // 15 minutos en segundos
        'password_min_length' => 8
    ],
    
    // Configuración de WhatsApp
    'whatsapp' => [
        'admin_phone' => '+51930705164', // CAMBIAR POR TU NÚMERO DE WHATSAPP (formato internacional)
        'message_template' => "🛠️ Nueva Cotización - Sistema de Inventarios\n\n" .
                             "📋 Cotización #%s\n" .
                             "👤 Cliente: %s\n" .
                             "📱 Teléfono: %s\n" .
                             "🏢 Documento: %s\n\n" .
                             "📦 Productos solicitados:\n%s\n\n" .
                             "📅 Fecha: %s\n\n" .
                             "📄 PDF: %s"
    ],
    
    // Configuración de paginación
    'pagination' => [
        'per_page' => 20,
        'max_per_page' => 100
    ],
    
    // Configuración de logs
    'logging' => [
        'enabled' => true,
        'level' => 'debug', // Cambiado a debug para más detalles
        'max_files' => 30,
        'path' => ROOT_PATH . '/storage/logs/app.log'
    ],
    
    // Configuración de reportes
    'reports' => [
        'items_per_page' => 50,
        'export_formats' => ['pdf', 'excel']
    ]
];