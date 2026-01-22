<?php
/**
 * Script de inicialización de la base de datos
 * Ejecutar: php src/init-db.php
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/Database.php';

echo "🔧 Iniciando base de datos...\n\n";

// Crear directorio storage si no existe
if (!file_exists(STORAGE_PATH)) {
    mkdir(STORAGE_PATH, 0755, true);
    echo "✅ Directorio storage creado\n";
}

// Conectar a la base de datos (se creará si no existe)
$pdo = new PDO('sqlite:' . DB_PATH);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

echo "✅ Conexión a base de datos establecida\n";

// Crear tabla stores
$pdo->exec("
    CREATE TABLE IF NOT EXISTS stores (
        store_id TEXT PRIMARY KEY,
        access_token_encrypted TEXT NOT NULL,
        scope TEXT,
        installed_at TEXT,
        updated_at TEXT
    )
");

echo "✅ Tabla 'stores' creada\n";

// Crear tabla playbook_configs
$pdo->exec("
    CREATE TABLE IF NOT EXISTS playbook_configs (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        store_id TEXT NOT NULL,
        playbook_name TEXT NOT NULL,
        config_json TEXT NOT NULL,
        is_active INTEGER DEFAULT 1,
        created_at TEXT,
        updated_at TEXT,
        UNIQUE(store_id, playbook_name)
    )
");

echo "✅ Tabla 'playbook_configs' creada\n";

// Migrar datos desde tokens.json si existe
$tokens_file = ROOT_PATH . '/tokens.json';

if (file_exists($tokens_file)) {
    echo "\n📦 Migrando datos desde tokens.json...\n";

    $tokens_data = json_decode(file_get_contents($tokens_file), true);

    if (is_array($tokens_data) && count($tokens_data) > 0) {
        $db = new Database();
        $migrated = 0;

        foreach ($tokens_data as $store_id => $data) {
            $access_token = $data['access_token'] ?? null;
            $scope = $data['scope'] ?? '';

            if ($access_token) {
                $db->saveStoreToken($store_id, $access_token, $scope);
                $migrated++;
                echo "  ➜ Migrada tienda {$store_id}\n";
            }
        }

        echo "\n✅ {$migrated} tienda(s) migrada(s) exitosamente\n";

        // Renombrar tokens.json a tokens.json.backup
        rename($tokens_file, $tokens_file . '.backup');
        echo "✅ tokens.json renombrado a tokens.json.backup (ya no se usará)\n";
    } else {
        echo "⚠️  tokens.json existe pero está vacío o corrupto\n";
    }
} else {
    echo "\nℹ️  No se encontró tokens.json (no hay nada que migrar)\n";
}

// Verificar cantidad de stores
$result = $pdo->query("SELECT COUNT(*) as count FROM stores")->fetch();
$store_count = $result['count'];

echo "\n📊 Resumen:\n";
echo "  - Tiendas en la base de datos: {$store_count}\n";
echo "  - Ubicación DB: " . DB_PATH . "\n";

if (file_exists(ENCRYPTION_KEY_PATH)) {
    echo "  - Encryption key: ✅ Generada\n";
} else {
    echo "  - Encryption key: ⚠️  Se generará en la primera ejecución\n";
}

echo "\n✅ Inicialización completa!\n";
echo "\nPróximos pasos:\n";
echo "  1. Ejecutar: php -S localhost:8000 -t public\n";
echo "  2. Reinstalar la app desde Tiendanube Partners si es necesario\n";
echo "  3. Acceder a http://localhost:8000/dashboard.php\n";
