<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../src/Database.php';
require_once __DIR__ . '/../src/helpers.php';

$store_id = $_GET["store_id"] ?? null;
$min = $_GET["min"] ?? 5;

if (!$store_id) {
  die("❌ Falta parámetro store_id");
}

try {
  $products = apiRequest($store_id, '/products');
} catch (Exception $e) {
  die("❌ Error: " . $e->getMessage());
}

renderPageHeader('Stock Bajo', "Productos con stock menor a {$min} unidades");
renderNav($store_id);

$low_stock_items = [];

foreach ($products as $p) {
  if (isset($p["variants"]) && is_array($p["variants"])) {
    foreach ($p["variants"] as $v) {
      $stock = $v["stock"] ?? 0;
      if ($stock < $min) {
        $low_stock_items[] = [
          'product_name' => $p['name']['es'] ?? 'Sin nombre',
          'variant_id' => $v['id'],
          'variant_values' => implode(' / ', $v['values'] ?? []),
          'stock' => $stock
        ];
      }
    }
  }
}

if (empty($low_stock_items)) {
  echo "<div style='padding:14px;border:1px solid #d4edda;background:#d4edda;border-radius:12px;color:#155724;'>";
  echo "<b>✅ ¡Excelente!</b> No hay productos con stock bajo (menor a {$min}).";
  echo "</div>";
} else {
  echo "<table style='width:100%;border-collapse:collapse;margin-top:20px;'>";
  echo "<thead><tr style='background:#f5f5f5;'>";
  echo "<th style='padding:10px;text-align:left;border:1px solid #ddd;'>Producto</th>";
  echo "<th style='padding:10px;text-align:left;border:1px solid #ddd;'>Variante</th>";
  echo "<th style='padding:10px;text-align:left;border:1px solid #ddd;'>Stock</th>";
  echo "</tr></thead><tbody>";

  foreach ($low_stock_items as $item) {
    $stock_color = $item['stock'] == 0 ? '#721c24' : '#856404';
    echo "<tr>";
    echo "<td style='padding:8px;border:1px solid #ddd;'>{$item['product_name']}</td>";
    echo "<td style='padding:8px;border:1px solid #ddd;'>{$item['variant_values']}</td>";
    echo "<td style='padding:8px;border:1px solid #ddd;color:{$stock_color};font-weight:bold;'>{$item['stock']}</td>";
    echo "</tr>";
  }

  echo "</tbody></table>";
}

echo "<p style='margin-top:20px;'><a href='/dashboard.php?store_id={$store_id}'>← Volver al dashboard</a></p>";

renderPageFooter();
