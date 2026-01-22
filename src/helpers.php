<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/Database.php';

/**
 * Helper functions para UI y API
 */

/**
 * Genera un badge con estilos
 */
function badge($text, $style = 'default')
{
    $styles = [
        'default' => 'background:#fafafa;border:1px solid #ddd;color:#333;',
        'success' => 'background:#d4edda;border:1px solid #c3e6cb;color:#155724;',
        'warning' => 'background:#fff3cd;border:1px solid #ffeaa7;color:#856404;',
        'danger' => 'background:#f8d7da;border:1px solid #f5c6cb;color:#721c24;',
        'info' => 'background:#d1ecf1;border:1px solid #bee5eb;color:#0c5460;',
    ];

    $style_css = $styles[$style] ?? $styles['default'];
    return "<span style='display:inline-block;padding:4px 8px;border-radius:999px;font-size:12px;margin-right:6px;{$style_css}'>{$text}</span>";
}

/**
 * Genera una card para el dashboard
 */
function card($title, $desc, $impact, $difficulty, $time, $href, $is_active = null)
{
    $html = "<div style='border:1px solid #eee;border-radius:14px;padding:16px;box-shadow:0 2px 10px rgba(0,0,0,0.04);background:white;transition:transform 0.2s,box-shadow 0.2s;' onmouseover=\"this.style.transform='translateY(-2px)';this.style.boxShadow='0 4px 20px rgba(0,0,0,0.08)'\" onmouseout=\"this.style.transform='translateY(0)';this.style.boxShadow='0 2px 10px rgba(0,0,0,0.04)'\">";

    // Header con título y badge de estado
    $html .= "<div style='display:flex;justify-content:space-between;align-items:start;margin-bottom:8px;'>";
    $html .= "<h3 style='margin:0;font-size:16px;'>{$title}</h3>";
    if ($is_active !== null) {
        $html .= $is_active ? badge('Activo', 'success') : badge('Inactivo', 'default');
    }
    $html .= "</div>";

    $html .= "<p style='margin:0 0 12px 0;color:#444;font-size:13px;line-height:1.35;'>{$desc}</p>";
    $html .= "<div style='margin-bottom:12px;'>";
    $html .= badge("Impacto: {$impact}");
    $html .= badge("Dificultad: {$difficulty}");
    $html .= badge("Tiempo: {$time}");
    $html .= "</div>";
    $html .= "<a href='{$href}' style='display:inline-block;padding:10px 16px;border-radius:10px;background:#111;color:white;text-decoration:none;font-size:13px;transition:background 0.2s;' onmouseover=\"this.style.background='#333'\" onmouseout=\"this.style.background='#111'\">Abrir</a>";
    $html .= "</div>";

    return $html;
}

/**
 * Realiza un request a la API de Tiendanube
 */
function apiRequest($store_id, $endpoint, $method = 'GET', $data = null)
{
    $db = new Database();
    $store = $db->getStoreToken($store_id);

    if (!$store) {
        throw new Exception("Store {$store_id} no encontrado en la base de datos");
    }

    $url = TIENDANUBE_API_URL . "/{$store_id}{$endpoint}";

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Authentication: bearer ' . $store['access_token'],
        'User-Agent: ' . APP_NAME . ' (' . APP_EMAIL . ')',
        'Content-Type: application/json'
    ]);

    if ($method === 'POST') {
        curl_setopt($ch, CURLOPT_POST, true);
        if ($data) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        }
    } elseif ($method === 'PUT') {
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'PUT');
        if ($data) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        }
    } elseif ($method === 'DELETE') {
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'DELETE');
    }

    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);

    if ($http_code >= 400) {
        throw new Exception("API Error: HTTP {$http_code} - {$response}");
    }

    return json_decode($response, true);
}

/**
 * Formatea moneda argentina
 */
function formatCurrency($amount)
{
    return '$' . number_format($amount, 0, ',', '.');
}

/**
 * Genera el selector de tienda
 */
function getStoreSelector($current_store_id, $return_url = '/dashboard.php')
{
    $db = new Database();
    $stores = $db->getAllStores();

    if (empty($stores)) {
        return "<div style='padding:14px;border:1px solid #ffd9d9;background:#fff5f5;border-radius:12px;'>
                <b>⚠️ No hay tiendas conectadas.</b><br>
                Instalá la app desde Partners para generar un token.
                </div>";
    }

    $html = "<form method='GET' style='display:inline;'>";
    $html .= "<select name='store_id' onchange='this.form.submit()' style='padding:8px 10px;border-radius:10px;border:1px solid #ddd;'>";

    foreach ($stores as $store) {
        $sid = $store['store_id'];
        $selected = ($sid == $current_store_id) ? "selected" : "";
        $html .= "<option value='{$sid}' {$selected}>{$sid}</option>";
    }

    $html .= "</select>";
    $html .= "</form>";

    return $html;
}

/**
 * Genera la navegación header
 */
function renderNav($store_id)
{
    echo "<div style='display:flex;gap:12px;align-items:center;justify-content:space-between;margin:16px 0 18px 0;'>";
    echo "<div><b>Tienda (store_id):</b> " . getStoreSelector($store_id) . "</div>";
    echo "<div>";
    echo "<a href='/dashboard.php?store_id={$store_id}' style='color:#111;text-decoration:none;'>Dashboard</a>";
    echo " · ";
    echo "<a href='/home.php?store_id={$store_id}' style='color:#111;text-decoration:none;'>Home</a>";
    echo " · ";
    echo "<a href='/installed-scripts.php?store_id={$store_id}' style='color:#111;text-decoration:none;font-weight:bold;'>🚀 Scripts</a>";
    echo "</div>";
    echo "</div>";
}

/**
 * Template base para páginas
 */
function renderPageHeader($title, $subtitle = '')
{
    echo "<!DOCTYPE html><html lang='es'><head><meta charset='UTF-8'><meta name='viewport' content='width=device-width, initial-scale=1.0'><title>{$title} - " . APP_NAME . "</title></head><body>";
    echo "<div style='max-width:980px;margin:30px auto;font-family:system-ui,-apple-system,Segoe UI,Roboto,Arial;'>";
    echo "<h1 style='margin:0 0 6px 0;'>{$title}</h1>";
    if ($subtitle) {
        echo "<p style='margin:0 0 18px 0;color:#555;'>{$subtitle}</p>";
    }
}

function renderPageFooter()
{
    echo "</div></body></html>";
}
