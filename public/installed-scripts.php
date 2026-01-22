<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../src/Database.php';
require_once __DIR__ . '/../src/helpers.php';

$store_id = $_GET["store_id"] ?? null;

if (!$store_id) {
    die("❌ Falta parámetro store_id");
}

$db = new Database();

// Obtener playbooks activos
$playbooks = $db->getStorePlaybooks($store_id);

renderPageHeader('Scripts Instalados', 'Playbooks activos en tu tienda');
renderNav($store_id);

// Información del sistema de carga automática
echo "<div style='padding:16px;border:1px solid #bee5eb;background:#d1ecf1;border-radius:10px;margin-bottom:24px;'>";
echo "<h3 style='margin:0 0 8px 0;color:#0c5460;'>🚀 Cómo funciona</h3>";
echo "<p style='margin:0 0 8px 0;color:#0c5460;'>Los scripts se cargan automáticamente en tu tienda cuando activás un playbook desde su configuración. No necesitás copiar/pegar ningún código.</p>";
echo "<p style='margin:0;color:#0c5460;'><b>Requisito:</b> El script loader debe estar registrado en tu tienda via Partners Portal (solo se hace una vez).</p>";
echo "</div>";

// Separar playbooks activos e inactivos
$active_playbooks = array_filter($playbooks, fn($p) => $p['is_active']);
$inactive_playbooks = array_filter($playbooks, fn($p) => !$p['is_active']);

// Información de playbooks disponibles
$playbook_info = [
    'free-shipping' => [
        'title' => 'Free Shipping Bar',
        'description' => 'Barra de progreso para incentivar el envío gratis',
        'icon' => '🚚',
        'config_url' => '/free-shipping.php'
    ],
    'trust-checklist' => [
        'title' => 'Trust Checklist',
        'description' => 'Análisis de confiabilidad y recomendaciones',
        'icon' => '✅',
        'config_url' => '/trust-checklist.php'
    ]
];

// Mostrar playbooks activos (scripts que se están cargando)
if (!empty($active_playbooks)) {
    echo "<h3 style='color:#155724;'>✓ Playbooks Activos (" . count($active_playbooks) . ")</h3>";
    echo "<p style='color:#666;margin-bottom:16px;'>Estos scripts se están cargando en tu tienda:</p>";

    echo "<div style='display:grid;gap:12px;margin-bottom:30px;'>";

    foreach ($active_playbooks as $playbook) {
        $name = $playbook['playbook_name'];
        $info = $playbook_info[$name] ?? null;

        if (!$info)
            continue;

        $updated = new DateTime($playbook['updated_at']);
        $updated_formatted = $updated->format('d/m/Y H:i');

        echo "<div style='border:1px solid #c3e6cb;border-radius:10px;padding:16px;background:#f0fdf4;'>";
        echo "<div style='display:flex;justify-content:space-between;align-items:start;'>";
        echo "<div>";
        echo "<h4 style='margin:0 0 4px 0;'>{$info['icon']} {$info['title']}</h4>";
        echo "<p style='margin:0 0 8px 0;color:#666;font-size:13px;'>{$info['description']}</p>";
        echo "<span style='font-size:12px;color:#999;'>Última actualización: {$updated_formatted}</span>";
        echo "</div>";
        echo "<div>";
        echo badge('Activo', 'success');
        echo "</div>";
        echo "</div>";
        echo "<div style='margin-top:12px;'>";
        echo "<a href='{$info['config_url']}?store_id={$store_id}' style='display:inline-block;padding:8px 12px;background:#155724;color:white;text-decoration:none;border-radius:8px;font-size:13px;margin-right:8px;'>⚙️ Configurar</a>";
        echo "</div>";
        echo "</div>";
    }

    echo "</div>";
} else {
    echo "<div style='padding:16px;border:1px solid #ffeaa7;background:#fff3cd;border-radius:10px;margin-bottom:24px;color:#856404;'>";
    echo "<b>⚠️ No hay playbooks activos</b><br>";
    echo "Activá playbooks desde el dashboard para que se carguen automáticamente en tu tienda.";
    echo "</div>";
}

// Mostrar playbooks inactivos
if (!empty($inactive_playbooks)) {
    echo "<h3 style='color:#856404;'>Playbooks Inactivos (" . count($inactive_playbooks) . ")</h3>";
    echo "<p style='color:#666;margin-bottom:16px;'>Estos playbooks están configurados pero no se están cargando:</p>";

    echo "<div style='display:grid;gap:12px;margin-bottom:30px;'>";

    foreach ($inactive_playbooks as $playbook) {
        $name = $playbook['playbook_name'];
        $info = $playbook_info[$name] ?? null;

        if (!$info)
            continue;

        echo "<div style='border:1px solid #eee;border-radius:10px;padding:16px;background:#fafafa;'>";
        echo "<div style='display:flex;justify-content:space-between;align-items:start;'>";
        echo "<div>";
        echo "<h4 style='margin:0 0 4px 0;opacity:0.6;'>{$info['icon']} {$info['title']}</h4>";
        echo "<p style='margin:0;color:#999;font-size:13px;'>{$info['description']}</p>";
        echo "</div>";
        echo "<div>";
        echo badge('Inactivo', 'default');
        echo "</div>";
        echo "</div>";
        echo "<div style='margin-top:12px;'>";
        echo "<a href='{$info['config_url']}?store_id={$store_id}' style='display:inline-block;padding:8px 12px;background:#666;color:white;text-decoration:none;border-radius:8px;font-size:13px;'>Activar</a>";
        echo "</div>";
        echo "</div>";
    }

    echo "</div>";
}

// Testing del endpoint
echo "<hr style='margin:30px 0;border:none;border-top:1px solid #eee;'>";
echo "<h3>🔍 Testing del Loader</h3>";
echo "<p style='color:#666;'>Probá el endpoint que usa el loader para cargar scripts:</p>";

$test_url = "/api/active-scripts.php?store_id={$store_id}";
echo "<pre style='background:#111;color:#0f0;padding:14px;border-radius:12px;overflow:auto;font-family:monospace;font-size:13px;'>";
echo "GET /api/active-scripts.php?store_id={$store_id}";
echo "</pre>";

echo "<a href='{$test_url}' target='_blank' style='display:inline-block;padding:10px 16px;background:#111;color:white;text-decoration:none;border-radius:8px;'>Ver respuesta JSON →</a>";

// Instrucciones de instalación del loader
echo "<hr style='margin:30px 0;border:none;border-top:1px solid #eee;'>";
echo "<h3>📋 Próximo paso: Registrar el Loader</h3>";

echo "<div style='padding:16px;border:1px solid #ffd9d9;background:#fff5f5;border-radius:10px;'>";
echo "<b>⚠️ Paso requerido (solo se hace una vez):</b><br><br>";
echo "Para que los scripts se carguen automáticamente, necesitás registrar el <b>loader script</b> en Tiendanube Partners Portal:<br><br>";
echo "<ol style='margin:0;'>";
echo "<li>Ir a <a href='https://partners.tiendanube.com' target='_blank'>partners.tiendanube.com</a></li>";
echo "<li>Seleccionar tu app</li>";
echo "<li>En la sección Scripts, hacer click en 'Create script'</li>";
echo "<li>Subir el archivo: <code>public/loader.js</code></li>";
echo "<li>Configurar:<br>- Nombre: <b>Direchentt Loader</b><br>- Evento: <b>onfirstinteraction</b><br>- Ubicación: <b>store</b></li>";
echo "<li>Hacer deploy del script</li>";
echo "<li>Usar la API para asociarlo con tu tienda</li>";
echo "</ol>";
echo "</div>";

echo "<p style='margin-top:20px;'>";
echo "<a href='/dashboard.php?store_id={$store_id}'>← Volver al dashboard</a>";
echo " | ";
echo "<a href='https://tiendanube.github.io/api-documentation/resources/script' target='_blank'>Ver documentación de Scripts API →</a>";
echo "</p>";

renderPageFooter();
