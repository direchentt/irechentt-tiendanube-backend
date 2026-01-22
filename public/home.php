<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../src/Database.php';
require_once __DIR__ . '/../src/helpers.php';

$db = new Database();
$stores = $db->getAllStores();

if (empty($stores)) {
  renderPageHeader('Direchentt Tools', 'Bienvenido');
  echo "<div style='padding:14px;border:1px solid #ffd9d9;background:#fff5f5;border-radius:12px;'>";
  echo "<b>⚠️ No hay tiendas conectadas.</b><br>";
  echo "Instalá la app desde Partners para generar un token.";
  echo "</div>";
  renderPageFooter();
  exit;
}

$store_id = $_GET["store_id"] ?? $stores[0]['store_id'];

renderPageHeader('Direchentt Tools', 'Panel de control');
renderNav($store_id);

echo "<div style='padding:20px;border:1px solid #eee;border-radius:14px;background:#fafafa;'>";
echo "<h2 style='margin:0 0 12px 0;'>¡Bienvenido! 👋</h2>";
echo "<p style='margin:0 0 8px 0;'>Tu app de diseño + estrategia para Tiendanube está lista.</p>";
echo "<p style='margin:0;'><a href='/dashboard.php?store_id={$store_id}' style='color:#111;font-weight:bold;'>→ Ir al Dashboard</a></p>";
echo "</div>";

renderPageFooter();
