<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../src/Database.php';
require_once __DIR__ . '/../src/helpers.php';

$store_id = $_GET["store_id"] ?? null;

if (!$store_id) {
  die("❌ Falta parámetro store_id");
}

$db = new Database();

// Valores por defecto
$defaults = [
  'goal' => 30000,
  'copy' => 'Te faltan {{amount}} para envío gratis 🚚',
  'bg_color' => '#111111',
  'text_color' => '#ffffff',
  'bar_color' => '#4CAF50',
  'position' => 'bottom'
];

// Cargar configuración guardada o usar defaults
$saved = $db->getPlaybookConfig($store_id, 'free-shipping');
$config = $saved ? $saved['config'] : $defaults;
$is_active = $saved ? $saved['is_active'] : false;

// Si se envió el formulario, guardar
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $config = [
    'goal' => intval($_POST['goal'] ?? $defaults['goal']),
    'copy' => $_POST['copy'] ?? $defaults['copy'],
    'bg_color' => $_POST['bg_color'] ?? $defaults['bg_color'],
    'text_color' => $_POST['text_color'] ?? $defaults['text_color'],
    'bar_color' => $_POST['bar_color'] ?? $defaults['bar_color'],
    'position' => $_POST['position'] ?? $defaults['position']
  ];

  $is_active = isset($_POST['is_active']) ? 1 : 0;

  $db->savePlaybookConfig($store_id, 'free-shipping', $config, $is_active);

  // Recargar para mostrar mensaje de éxito
  header("Location: /free-shipping.php?store_id={$store_id}&saved=1");
  exit;
}

renderPageHeader('Barra de envío gratis', 'Playbook para incrementar ticket promedio');
renderNav($store_id);

// Mensaje de éxito si viene de guardar
if (isset($_GET['saved'])) {
  echo "<div style='padding:12px;background:#d4edda;border:1px solid #c3e6cb;border-radius:8px;margin-bottom:16px;color:#155724;'>";
  echo "✅ Configuración guardada correctamente";
  echo "</div>";
}

// Información de instalación automática
echo "<div style='padding:14px;border:1px solid #bee5eb;background:#d1ecf1;border-radius:10px;margin-bottom:20px;color:#0c5460;'>";
echo "<b>🚀 Instalación automática:</b> Este script se instala automáticamente en tu tienda cuando activás el playbook. No necesitás copiar/pegar ningún código.";
echo "</div>";

// Tabs (eliminar tab "Código")
$active_tab = $_GET['tab'] ?? 'config';
echo "<div style='display:flex;gap:8px;margin-bottom:20px;border-bottom:2px solid #eee;'>";
echo "<a href='?store_id={$store_id}&tab=config' style='padding:10px 16px;text-decoration:none;color:" . ($active_tab === 'config' ? '#111' : '#999') . ";border-bottom:2px solid " . ($active_tab === 'config' ? '#111' : 'transparent') . ";margin-bottom:-2px;'>⚙️ Configuración</a>";
echo "<a href='?store_id={$store_id}&tab=preview' style='padding:10px 16px;text-decoration:none;color:" . ($active_tab === 'preview' ? '#111' : '#999') . ";border-bottom:2px solid " . ($active_tab === 'preview' ? '#111' : 'transparent') . ";margin-bottom:-2px;'>👁️ Preview</a>";
echo "</div>";

// TAB: Configuración
if ($active_tab === 'config') {
  echo "<form method='POST'>";

  echo "<div style='margin-bottom:20px;padding:16px;border:1px solid " . ($is_active ? '#c3e6cb' : '#eee') . ";border-radius:12px;background:" . ($is_active ? '#d4edda' : 'white') . ";'>";
  echo "<h3 style='margin:0 0 12px 0;'>Estado del playbook</h3>";
  echo "<label style='display:flex;align-items:center;cursor:pointer;'>";
  echo "<input type='checkbox' name='is_active' value='1' " . ($is_active ? 'checked' : '') . " style='margin-right:8px;width:20px;height:20px;cursor:pointer;'>";
  echo "<span style='font-size:15px;'><b>Playbook activo</b> - El script se cargará automáticamente en tu tienda</span>";
  echo "</label>";
  if ($is_active) {
    echo "<p style='margin:8px 0 0 28px;color:#155724;font-size:13px;'>✓ La barra está activa y visible en tu tienda</p>";
  }
  echo "</div>";

  echo "<div style='display:grid;grid-template-columns:1fr 1fr;gap:20px;'>";

  // Columna izquierda
  echo "<div>";
  echo "<h3>Configuración básica</h3>";

  echo "<label style='display:block;margin-bottom:12px;'>";
  echo "<b>Monto objetivo ($)</b><br>";
  echo "<input type='number' name='goal' value='{$config['goal']}' style='padding:8px;width:100%;border-radius:8px;border:1px solid #ccc;margin-top:4px;'>";
  echo "</label>";

  echo "<label style='display:block;margin-bottom:12px;'>";
  echo "<b>Texto de la barra</b><br>";
  echo "<input type='text' name='copy' value='" . htmlspecialchars($config['copy']) . "' style='padding:8px;width:100%;border-radius:8px;border:1px solid #ccc;margin-top:4px;'><br>";
  echo "<small style='color:#666;'>Usá {{amount}} para mostrar cuánto falta</small>";
  echo "</label>";

  echo "<label style='display:block;margin-bottom:12px;'>";
  echo "<b>Posición</b><br>";
  echo "<select name='position' style='padding:8px;width:100%;border-radius:8px;border:1px solid #ccc;margin-top:4px;'>";
  echo "<option value='top' " . ($config['position'] === 'top' ? 'selected' : '') . ">Top (arriba de la página)</option>";
  echo "<option value='bottom' " . ($config['position'] === 'bottom' ? 'selected' : '') . ">Bottom (abajo de la página)</option>";
  echo "</select>";
  echo "</label>";

  echo "</div>";

  // Columna derecha
  echo "<div>";
  echo "<h3>Estilos</h3>";

  echo "<label style='display:block;margin-bottom:12px;'>";
  echo "<b>Color de fondo</b><br>";
  echo "<input type='color' name='bg_color' value='{$config['bg_color']}' style='padding:4px;width:100%;height:40px;border-radius:8px;border:1px solid #ccc;margin-top:4px;cursor:pointer;'>";
  echo "</label>";

  echo "<label style='display:block;margin-bottom:12px;'>";
  echo "<b>Color de texto</b><br>";
  echo "<input type='color' name='text_color' value='{$config['text_color']}' style='padding:4px;width:100%;height:40px;border-radius:8px;border:1px solid #ccc;margin-top:4px;cursor:pointer;'>";
  echo "</label>";

  echo "<label style='display:block;margin-bottom:12px;'>";
  echo "<b>Color de barra de progreso</b><br>";
  echo "<input type='color' name='bar_color' value='{$config['bar_color']}' style='padding:4px;width:100%;height:40px;border-radius:8px;border:1px solid #ccc;margin-top:4px;cursor:pointer;'>";
  echo "</label>";

  echo "</div>";

  echo "</div>";

  echo "<button type='submit' style='margin-top:20px;padding:12px 20px;border-radius:10px;background:#111;color:white;border:none;font-size:14px;cursor:pointer;transition:background 0.2s;' onmouseover=\"this.style.background='#333'\" onmouseout=\"this.style.background='#111'\">💾 Guardar y " . ($is_active ? "mantener activo" : "activar playbook") . "</button>";
  echo "</form>";
}

// TAB: Preview
if ($active_tab === 'preview') {
  echo "<h3>Vista previa</h3>";
  echo "<p style='color:#666;margin-bottom:12px;'>Así se verá la barra con tu configuración actual (simulando un carrito de $18.000):</p>";
  echo "<iframe src='/free-shipping-preview.php?store_id={$store_id}' style='width:100%;height:120px;border:1px solid #eee;border-radius:12px;'></iframe>";

  if ($is_active) {
    echo "<div style='margin-top:16px;padding:12px;background:#d4edda;border:1px solid #c3e6cb;border-radius:8px;color:#155724;'>";
    echo "✓ Este playbook está activo. La barra se mostrará automáticamente en tu tienda.";
    echo "</div>";
  } else {
    echo "<div style='margin-top:16px;padding:12px;background:#fff3cd;border:1px solid #ffeaa7;border-radius:8px;color:#856404;'>";
    echo "⚠️ El playbook está inactivo. Activalo en la pestaña Configuración para que aparezca en tu tienda.";
    echo "</div>";
  }
}

echo "<p style='margin-top:20px;'><a href='/dashboard.php?store_id={$store_id}'>← Volver al dashboard</a></p>";

renderPageFooter();
