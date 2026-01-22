<?php
header("Content-Type: application/javascript");

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../src/Database.php';

$store_id = $_GET["store_id"] ?? null;

if (!$store_id) {
  echo "console.error('Direchentt Tools: falta store_id en snippet URL');";
  exit;
}

$db = new Database();
$saved = $db->getPlaybookConfig($store_id, 'free-shipping');

// Si no está activo, no renderizar nada
if (!$saved || !$saved['is_active']) {
  echo "// Playbook free-shipping no activo para store {$store_id}";
  exit;
}

$config = $saved['config'];

$goal = $config['goal'];
$copy = $config['copy'];
$bg_color = $config['bg_color'];
$text_color = $config['text_color'];
$bar_color = $config['bar_color'];
$position = $config['position'];

echo "
(function(){
  var goal = {$goal};
  var copy = " . json_encode($copy) . ";
  var bgColor = '{$bg_color}';
  var textColor = '{$text_color}';
  var barColor = '{$bar_color}';
  var position = '{$position}';

  // Intentar obtener total del carrito real
  // TODO: adaptar según el tema de Tiendanube que use el merchant
  var cartTotal = 0;
  
  // Opción 1: Buscar en el DOM (depende del tema)
  var cartElement = document.querySelector('.js-cart-total, [data-cart-total]');
  if (cartElement) {
    var cartText = cartElement.textContent || cartElement.innerText;
    cartTotal = parseFloat(cartText.replace(/[^0-9]/g, '')) || 0;
  }
  
  // Fallback: usar valor hardcodeado (mejor que nada)
  if (cartTotal === 0) {
    cartTotal = 18000; // Fallback temporal
  }

  var remaining = Math.max(0, goal - cartTotal);
  var percent = Math.min(100, Math.round((cartTotal / goal) * 100));
  
  var text = copy.replace('{{amount}}', '$' + remaining.toLocaleString('es-AR'));

  // Crear barra
  var bar = document.createElement('div');
  bar.id = 'direchentt-free-shipping-bar';
  bar.style.position = 'fixed';
  bar.style[position] = '0';
  bar.style.left = '0';
  bar.style.right = '0';
  bar.style.background = bgColor;
  bar.style.color = textColor;
  bar.style.padding = '12px';
  bar.style.fontSize = '14px';
  bar.style.textAlign = 'center';
  bar.style.zIndex = '9999';
  bar.style.boxShadow = '0 2px 10px rgba(0,0,0,0.1)';
  
  // Contenido
  bar.innerHTML = `
    <div style=\"margin-bottom:8px;\">\${text}</div>
    <div style=\"height:8px;background:rgba(255,255,255,0.2);border-radius:999px;overflow:hidden;max-width:400px;margin:0 auto;\">
      <div style=\"width:\${percent}%;background:\${barColor};height:100%;transition:width 0.3s ease;\"></div>
    </div>
  `;

  // Insertar en el DOM cuando esté listo
  if (document.body) {
    document.body.appendChild(bar);
  } else {
    document.addEventListener('DOMContentLoaded', function() {
      document.body.appendChild(bar);
    });
  }
})();
";
