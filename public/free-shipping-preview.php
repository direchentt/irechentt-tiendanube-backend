<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../src/Database.php';
require_once __DIR__ . '/../src/helpers.php';

$store_id = $_GET["store_id"] ?? null;

if (!$store_id) {
  die("Error: falta store_id");
}

$db = new Database();
$saved = $db->getPlaybookConfig($store_id, 'free-shipping');

// Defaults
$config = $saved ? $saved['config'] : [
  'goal' => 30000,
  'copy' => 'Te faltan {{amount}} para envío gratis 🚚',
  'bg_color' => '#111111',
  'text_color' => '#ffffff',
  'bar_color' => '#4CAF50',
  'position' => 'bottom'
];

// Simular carrito (en producción esto viene del JS del tema)
$fake_cart = 18000;
$remaining = max(0, $config['goal'] - $fake_cart);
$percent = min(100, round(($fake_cart / $config['goal']) * 100));

$text = str_replace("{{amount}}", formatCurrency($remaining), $config['copy']);

echo "
<!DOCTYPE html>
<html>
<head>
    <meta charset='UTF-8'>
    <style>
        body { margin: 0; padding: 0; font-family: system-ui, -apple-system, sans-serif; }
    </style>
</head>
<body>
<div style='padding:16px;font-family:system-ui;background:{$config['bg_color']};color:{$config['text_color']};border-radius:8px;'>
  <div style='font-size:14px;margin-bottom:8px;text-align:center;'>{$text}</div>
  <div style='height:8px;background:rgba(255,255,255,0.2);border-radius:999px;overflow:hidden;'>
    <div style='width:{$percent}%;background:{$config['bar_color']};height:100%;transition:width 0.3s ease;'></div>
  </div>
  <div style='font-size:12px;color:rgba(255,255,255,0.7);margin-top:6px;text-align:center;'>Carrito simulado: " . formatCurrency($fake_cart) . "</div>
</div>
</body>
</html>
";
