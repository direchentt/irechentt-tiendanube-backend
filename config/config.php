<?php
/**
 * Configuración centralizada de Direchentt Tools
 */

// Credenciales de OAuth (Tiendanube Partners)
define('TIENDANUBE_APP_ID', '23995');
define('TIENDANUBE_CLIENT_SECRET', 'a8da9f278769a5622b6ada8c1856110cee5ff91d3fbd2b87');

// Rutas del proyecto
define('ROOT_PATH', dirname(__DIR__));
define('SRC_PATH', ROOT_PATH . '/src');
define('STORAGE_PATH', ROOT_PATH . '/storage');
define('PUBLIC_PATH', ROOT_PATH . '/public');
define('CONFIG_PATH', ROOT_PATH . '/config');

// Base de datos
define('DB_PATH', STORAGE_PATH . '/database.sqlite');

// Seguridad
define('ENCRYPTION_KEY_PATH', STORAGE_PATH . '/.encryption_key');

// API URLs
define('TIENDANUBE_TOKEN_URL', 'https://www.tiendanube.com/apps/authorize/token');
define('TIENDANUBE_API_URL', 'https://api.tiendanube.com/v1');

// App Info
define('APP_NAME', 'Direchentt Tools');
define('APP_EMAIL', 'soporte@direchentt.com');
define('APP_VERSION', '1.0.0');

// Timezone
date_default_timezone_set('America/Argentina/Buenos_Aires');
