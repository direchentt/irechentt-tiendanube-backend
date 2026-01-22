<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../src/Database.php';

$code = $_GET["code"] ?? null;

if (!$code) {
  http_response_code(400);
  die("❌ Error: No llegó el parámetro 'code'. Reinstalá la app desde el link de instalación en Tiendanube Partners.");
}

// Intercambiar code por access_token
$ch = curl_init(TIENDANUBE_TOKEN_URL);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
  "client_id" => TIENDANUBE_APP_ID,
  "client_secret" => TIENDANUBE_CLIENT_SECRET,
  "grant_type" => "authorization_code",
  "code" => $code,
]));
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

$response = curl_exec($ch);
$data = json_decode($response, true);

if (!$data || empty($data["access_token"]) || empty($data["user_id"])) {
  http_response_code(500);
  echo "❌ Error obteniendo token de Tiendanube:\n\n";
  echo "<pre>" . htmlspecialchars($response) . "</pre>";
  exit;
}

$store_id = $data["user_id"];
$token = $data["access_token"];
$scope = $data["scope"] ?? "";

// Guardar token encriptado en la base de datos
try {
  $db = new Database();
  $db->saveStoreToken($store_id, $token, $scope);

  // Redirigir al dashboard con la tienda instalada
  header("Location: /dashboard.php?store_id={$store_id}");
  exit;

} catch (Exception $e) {
  http_response_code(500);
  echo "❌ Error guardando token en la base de datos:\n\n";
  echo "<pre>" . htmlspecialchars($e->getMessage()) . "</pre>";
  exit;
}
