<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../src/Database.php';
require_once __DIR__ . '/../src/helpers.php';

$store_id = $_GET["store_id"] ?? null;

if (!$store_id) {
    die("❌ Falta parámetro store_id");
}

renderPageHeader('Trust Checklist', 'Análisis de confiabilidad de tu tienda');
renderNav($store_id);

// Obtener información de la tienda via API
try {
    $store_info = apiRequest($store_id, '/store');
    $payment_providers = apiRequest($store_id, '/payment_providers');
    $shipping_carriers = apiRequest($store_id, '/shipping_carriers');
} catch (Exception $e) {
    echo "<div style='padding:14px;background:#f8d7da;border:1px solid #f5c6cb;border-radius:8px;color:#721c24;'>";
    echo "❌ Error obteniendo información de la tienda: " . htmlspecialchars($e->getMessage());
    echo "</div>";
    renderPageFooter();
    exit;
}

// Checklist de elementos de confianza
$checks = [];

// 1. Métodos de pago configurados
$checks['payment_methods'] = [
    'name' => 'Métodos de pago configurados',
    'weight' => 20,
    'passed' => !empty($payment_providers),
    'impact' => 'Alto',
    'recommendation' => 'Configurá al menos 2-3 métodos de pago (tarjetas, transferencia, efectivo) para dar opciones a tus clientes.',
    'action_url' => 'https://admin.tiendanube.com/admin/settings/payments'
];

// 2. Métodos de envío configurados
$checks['shipping_methods'] = [
    'name' => 'Métodos de envío configurados',
    'weight' => 15,
    'passed' => !empty($shipping_carriers),
    'impact' => 'Alto',
    'recommendation' => 'Configurá opciones de envío claras (correo, envío a domicilio, retiro en sucursal).',
    'action_url' => 'https://admin.tiendanube.com/admin/settings/shipping'
];

// 3. Descripción de la tienda
$checks['store_description'] = [
    'name' => 'Descripción de la tienda',
    'weight' => 10,
    'passed' => !empty($store_info['description']),
    'impact' => 'Medio',
    'recommendation' => 'Agregá una descripción breve de tu negocio en la configuración de la tienda.',
    'action_url' => 'https://admin.tiendanube.com/admin/settings/general'
];

// 4. Logo de la tienda
$checks['store_logo'] = [
    'name' => 'Logo de la tienda',
    'weight' => 10,
    'passed' => !empty($store_info['logo']),
    'impact' => 'Medio',
    'recommendation' => 'Subí un logo profesional que represente tu marca.',
    'action_url' => 'https://admin.tiendanube.com/admin/settings/general'
];

// 5. Redes sociales configuradas
$social_configured = false;
if (isset($store_info['business_name']) || isset($store_info['contact_email'])) {
    $social_configured = true;
}
$checks['social_media'] = [
    'name' => 'Información de contacto',
    'weight' => 15,
    'passed' => $social_configured,
    'impact' => 'Alto',
    'recommendation' => 'Configurá tus redes sociales y email de contacto para generar confianza.',
    'action_url' => 'https://admin.tiendanube.com/admin/settings/general'
];

// 6. Dominio propio (no subdomain de tiendanube)
$has_custom_domain = !str_contains($store_info['url'] ?? '', 'tiendanube.com');
$checks['custom_domain'] = [
    'name' => 'Dominio propio',
    'weight' => 10,
    'passed' => $has_custom_domain,
    'impact' => 'Medio',
    'recommendation' => 'Usá un dominio propio (ej: tutienda.com) en vez de un subdominio de tiendanube para mayor profesionalismo.',
    'action_url' => 'https://admin.tiendanube.com/admin/settings/domains'
];

// 7. Política de privacidad
$checks['privacy_policy'] = [
    'name' => 'Política de privacidad',
    'weight' => 10,
    'passed' => false, // No podemos verificar esto desde la API directamente
    'impact' => 'Alto',
    'recommendation' => 'Creá una página con tu política de privacidad (requerido por ley).',
    'action_url' => 'https://admin.tiendanube.com/admin/pages'
];

// 8. Términos y condiciones
$checks['terms'] = [
    'name' => 'Términos y condiciones',
    'weight' => 10,
    'passed' => false, // No podemos verificar esto desde la API
    'impact' => 'Alto',
    'recommendation' => 'Creá una página con términos y condiciones de compra.',
    'action_url' => 'https://admin.tiendanube.com/admin/pages'
];

// Calcular score
$total_weight = 0;
$earned_weight = 0;

foreach ($checks as $check) {
    $total_weight += $check['weight'];
    if ($check['passed']) {
        $earned_weight += $check['weight'];
    }
}

$score = $total_weight > 0 ? round(($earned_weight / $total_weight) * 100) : 0;

// Determinar color y mensaje según score
if ($score >= 80) {
    $score_color = '#155724';
    $score_bg = '#d4edda';
    $score_message = '¡Excelente! Tu tienda transmite mucha confianza.';
} elseif ($score >= 60) {
    $score_color = '#856404';
    $score_bg = '#fff3cd';
    $score_message = 'Bien, pero hay margen de mejora.';
} else {
    $score_color = '#721c24';
    $score_bg = '#f8d7da';
    $score_message = 'Necesitás mejorar varios aspectos para generar confianza.';
}

// Mostrar score
echo "<div style='padding:20px;border:1px solid {$score_color};background:{$score_bg};border-radius:12px;margin-bottom:20px;'>";
echo "<div style='display:flex;align-items:center;justify-content:space-between;'>";
echo "<div>";
echo "<h2 style='margin:0 0 6px 0;color:{$score_color};'>Score de confianza: {$score}/100</h2>";
echo "<p style='margin:0;color:{$score_color};'>{$score_message}</p>";
echo "</div>";
echo "<div style='font-size:48px;font-weight:bold;color:{$score_color};'>{$score}</div>";
echo "</div>";
echo "</div>";

// Separar checks en pasados y no pasados
$passed_checks = array_filter($checks, fn($c) => $c['passed']);
$failed_checks = array_filter($checks, fn($c) => !$c['passed']);

// Mostrar checks no pasados primero (oportunidades de mejora)
if (!empty($failed_checks)) {
    echo "<h3 style='color:#721c24;'>⚠️ Oportunidades de mejora ({" . count($failed_checks) . "})</h3>";
    echo "<div style='display:grid;gap:12px;margin-bottom:30px;'>";

    foreach ($failed_checks as $key => $check) {
        echo "<div style='border:1px solid #f5c6cb;border-radius:10px;padding:14px;background:#fff5f5;'>";
        echo "<div style='display:flex;justify-content:space-between;align-items:start;margin-bottom:8px;'>";
        echo "<h4 style='margin:0;'>❌ {$check['name']}</h4>";
        echo badge("Impacto: {$check['impact']}", 'danger');
        echo "</div>";
        echo "<p style='margin:8px 0;color:#444;font-size:14px;'>{$check['recommendation']}</p>";
        echo "<a href='{$check['action_url']}' target='_blank' style='display:inline-block;padding:8px 12px;background:#721c24;color:white;text-decoration:none;border-radius:8px;font-size:13px;'>Configurar →</a>";
        echo "</div>";
    }

    echo "</div>";
}

// Mostrar checks pasados
if (!empty($passed_checks)) {
    echo "<h3 style='color:#155724;'>✅ Elementos implementados ({" . count($passed_checks) . "})</h3>";
    echo "<div style='display:grid;gap:12px;'>";

    foreach ($passed_checks as $key => $check) {
        echo "<div style='border:1px solid #c3e6cb;border-radius:10px;padding:14px;background:#f0fdf4;'>";
        echo "<h4 style='margin:0;color:#155724;'>✅ {$check['name']}</h4>";
        echo "</div>";
    }

    echo "</div>";
}

echo "<div style='margin-top:30px;padding:14px;border:1px solid #bee5eb;background:#d1ecf1;border-radius:10px;color:#0c5460;'>";
echo "<b>💡 Tip:</b> Implementar todos estos elementos puede aumentar tu tasa de conversión entre 15-30% al reducir la fricción y generar confianza en nuevos visitantes.";
echo "</div>";

echo "<p style='margin-top:20px;'><a href='/dashboard.php?store_id={$store_id}'>← Volver al dashboard</a></p>";

renderPageFooter();
