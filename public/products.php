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

renderPageHeader('Productos', 'Revisión rápida de catálogo');
renderNav($store_id);

echo "<table style='width:100%;border-collapse:collapse;margin-top:20px;'>";
echo "<thead><tr style='background:#f5f5f5;'>";
echo "<th style='padding:10px;text-align:left;border:1px solid #ddd;'>ID</th>";
echo "<th style='padding:10px;text-align:left;border:1px solid #ddd;'>Nombre</th>";
echo "<th style='padding:10px;text-align:left;border:1px solid #ddd;'>Precio</th>";
echo "<th style='padding:10px;text-align:left;border:1px solid #ddd;'>Stock</th>";
echo "</tr></thead><tbody>";

foreach ($products as $p) {
    $stock = 0;
    if (isset($p["variants"]) && is_array($p["variants"])) {
        foreach ($p["variants"] as $v) {
            $stock += $v["stock"] ?? 0;
        }
    }

    echo "<tr>";
    echo "<td style='padding:8px;border:1px solid #ddd;'>{$p['id']}</td>";
    echo "<td style='padding:8px;border:1px solid #ddd;'>{$p['name']['es']}</td>";
    echo "<td style='padding:8px;border:1px solid #ddd;'>" . formatCurrency($p['price'] ?? 0) . "</td>";
    echo "<td style='padding:8px;border:1px solid #ddd;'>{$stock}</td>";
    echo "</tr>";
}

echo "</tbody></table>";

echo "<p style='margin-top:20px;'><a href='/dashboard.php?store_id={$store_id}'>← Volver al dashboard</a></p>";

renderPageFooter();
