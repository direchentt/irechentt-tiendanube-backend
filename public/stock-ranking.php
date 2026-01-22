<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../src/Database.php';
require_once __DIR__ . '/../src/helpers.php';

$store_id = $_GET["store_id"] ?? null;

if (!$store_id) {
  die("❌ Falta parámetro store_id");
}

try {
  $products = apiRequest($store_id, '/products');
} catch (Exception $e) {
  die("❌ Error: " . $e->getMessage());
}

renderPageHeader('Ranking de Stock', 'Top 20 variantes con menor stock');
renderNav($store_id);

$all_variants = [];

foreach ($products as $p) {
  if (isset($p["variants"]) && is_array($p["variants"])) {
    foreach ($p["variants"] as $v) {
      $all_variants[] = [
        'product_name' => $p['name']['es'] ?? 'Sin nombre',
        'variant_id' => $v['id'],
        'variant_values' => implode(' / ', $v['values'] ?? []),
        'stock' => $v['stock'] ?? 0
      ];
    }
  }
}

// Ordenar por stock ascendente
usort($all_variants, function ($a, $b) {
  return $a['stock'] - $b['stock'];
});

// Tomar top 20
$top_20 = array_slice($all_variants, 0, 20);

echo "<table style='width:100%;border-collapse:collapse;margin-top:20px;'>";
echo "<thead><tr style='background:#f5f5f5;'>";
echo "<th style='padding:10px;text-align:left;border:1px solid #ddd;'>Ranking</th>";
echo "<th style='padding:10px;text-align:left;border:1px solid #ddd;'>Producto</th>";
echo "<th style='padding:10px;text-align:left;border:1px solid #ddd;'>Variante</th>";
echo "<th style='padding:10px;text-align:left;border:1px solid #ddd;'>Stock</th>";
echo "</tr></thead><tbody>";

$rank = 1;
foreach ($top_20 as $item) {
  $stock_color = $item['stock'] == 0 ? '#721c24' : ($item['stock'] < 5 ? '#856404' : '#333');
  echo "<tr>";
  echo "<td style='padding:8px;border:1px solid #ddd;'>{$rank}</td>";
  echo "<td style='padding:8px;border:1px solid #ddd;'>{$item['product_name']}</td>";
  echo "<td style='padding:8px;border:1px solid #ddd;'>{$item['variant_values']}</td>";
  echo "<td style='padding:8px;border:1px solid #ddd;color:{$stock_color};font-weight:bold;'>{$item['stock']}</td>";
  echo "</tr>";
  $rank++;
}

echo "</tbody></table>";

echo "<p style='margin-top:20px;'><a href='/dashboard.php?store_id={$store_id}'>← Volver al dashboard</a></p>";

renderPageFooter();
