<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../src/Database.php';
require_once __DIR__ . '/../src/helpers.php';

$store_id = $_GET["store_id"] ?? null;

if (!$store_id) {
  die("❌ Falta parámetro store_id");
}

try {
  $orders = apiRequest($store_id, '/orders');
} catch (Exception $e) {
  die("❌ Error: " . $e->getMessage());
}

renderPageHeader('Órdenes', 'Control operativo de pedidos');
renderNav($store_id);

echo "<table style='width:100%;border-collapse:collapse;margin-top:20px;'>";
echo "<thead><tr style='background:#f5f5f5;'>";
echo "<th style='padding:10px;text-align:left;border:1px solid #ddd;'>ID</th>";
echo "<th style='padding:10px;text-align:left;border:1px solid #ddd;'>Estado</th>";
echo "<th style='padding:10px;text-align:left;border:1px solid #ddd;'>Total</th>";
echo "<th style='padding:10px;text-align:left;border:1px solid #ddd;'>Fecha</th>";
echo "</tr></thead><tbody>";

foreach ($orders as $o) {
  echo "<tr>";
  echo "<td style='padding:8px;border:1px solid #ddd;'>{$o['id']}</td>";
  echo "<td style='padding:8px;border:1px solid #ddd;'>" . ($o['status'] ?? 'N/A') . "</td>";
  echo "<td style='padding:8px;border:1px solid #ddd;'>" . formatCurrency($o['total'] ?? 0) . "</td>";
  echo "<td style='padding:8px;border:1px solid #ddd;'>" . ($o['created_at'] ?? 'N/A') . "</td>";
  echo "</tr>";
}

echo "</tbody></table>";

echo "<p style='margin-top:20px;'><a href='/dashboard.php?store_id={$store_id}'>← Volver al dashboard</a></p>";

renderPageFooter();
