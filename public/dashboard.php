<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../src/Database.php';
require_once __DIR__ . '/../src/helpers.php';

$db = new Database();
$stores = $db->getAllStores();

if (empty($stores)) {
  renderPageHeader('Direchentt Tools — Centro de acciones', 'Elegí una mejora y aplicala en minutos (diseño + estrategia).');
  echo "<div style='padding:14px;border:1px solid #ffd9d9;background:#fff5f5;border-radius:12px;'>";
  echo "<b>⚠️ No hay tiendas conectadas.</b><br>";
  echo "Instalá la app desde Partners para generar un token.";
  echo "</div>";
  renderPageFooter();
  exit;
}

$store_id = $_GET["store_id"] ?? null;

// Si no mandan store_id, agarramos la primera disponible
if (!$store_id) {
  $store_id = $stores[0]['store_id'];
}

renderPageHeader('Direchentt Tools — Centro de acciones', 'Elegí una mejora y aplicala en minutos (diseño + estrategia).');
renderNav($store_id);

// Obtener playbooks activos para esta tienda
$playbooks = $db->getStorePlaybooks($store_id);
$active_playbooks = [];
foreach ($playbooks as $p) {
  $active_playbooks[$p['playbook_name']] = (bool) $p['is_active'];
}

// Grid de cards
echo "<div style='display:grid;grid-template-columns:repeat(3,1fr);gap:14px;'>";

echo card(
  "Stock bajo (alerta)",
  "Detectá productos con riesgo de quiebre para no perder ventas por falta de disponibilidad.",
  "Alto",
  "Fácil",
  "2 min",
  "/low-stock.php?store_id={$store_id}&min=5"
);

echo card(
  "Ranking de stock",
  "Top 20 variantes con menos stock. Ideal para priorizar reposición y evitar quiebres silenciosos.",
  "Medio",
  "Fácil",
  "2 min",
  "/stock-ranking.php?store_id={$store_id}"
);

echo card(
  "Revisión rápida de catálogo",
  "Chequeá productos y variantes para detectar nombres raros, precios inconsistentes o contenido incompleto.",
  "Medio",
  "Fácil",
  "3 min",
  "/products.php?store_id={$store_id}"
);

echo card(
  "Órdenes (control operativo)",
  "Verificá órdenes recientes y estados. Útil para detectar problemas operativos o caídas de conversión.",
  "Medio",
  "Fácil",
  "3 min",
  "/orders.php?store_id={$store_id}"
);

echo card(
  "Envío gratis (barra + progreso)",
  "Configura una barra de progreso para subir ticket promedio sin tocar precios.",
  "Alto",
  "Media",
  "10 min",
  "/free-shipping.php?store_id={$store_id}",
  $active_playbooks['free-shipping'] ?? null
);

echo card(
  "Trust Checklist (confianza)",
  "Análisis automático de elementos de confianza en tu tienda. Score 0-100 + recomendaciones accionables.",
  "Alto",
  "Media",
  "5 min",
  "/trust-checklist.php?store_id={$store_id}",
  $active_playbooks['trust-checklist'] ?? null
);

echo "</div>";

echo "<div style='margin-top:18px;padding:14px;border:1px solid #eee;border-radius:12px;background:#fafafa;color:#444;font-size:13px;'>";
echo "<b>💡 Tip:</b> Los playbooks con badge verde están activos en tu tienda. Podés configurarlos y activar/desactivar desde cada herramienta.";
echo "</div>";

renderPageFooter();
