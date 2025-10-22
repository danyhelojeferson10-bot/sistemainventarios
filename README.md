# sistemainventarios

Sistema de gestión de inventarios desarrollado en PHP con arquitectura MVC.

## Características

- Gestión de productos y categorías
- Control de inventario con movimientos (entrada/salida)
- Administración de clientes
- Generación de cotizaciones en PDF
- Sistema de autenticación con preguntas de seguridad
- Panel administrativo completo
- Catálogo público de productos
- Generación de reportes

## Tecnologías

- PHP 7.4+
- MySQL
- Bootstrap 5
- FPDF para generación de PDFs
- Composer para gestión de dependencias

## Instalación

1. Clonar el repositorio
2. Configurar la base de datos en `config/app.php`
3. Instalar dependencias: `composer install`
4. Importar la base de datos
5. Configurar el servidor web para apuntar a la carpeta `public/`

## Estructura del proyecto

```
sistema-inventarios/
├── app/
│   ├── controllers/
│   ├── models/
│   ├── views/
│   └── helpers/
├── config/
├── public/
├── storage/
└── routes.php
```
