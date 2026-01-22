<?php
require_once __DIR__ . '/../config/config.php';

/**
 * Database wrapper para SQLite con encriptación de tokens
 */
class Database
{
    private $pdo;
    private $encryptionKey;

    public function __construct()
    {
        // Crear directorio storage si no existe
        if (!file_exists(STORAGE_PATH)) {
            mkdir(STORAGE_PATH, 0755, true);
        }

        // Conectar a SQLite
        $this->pdo = new PDO('sqlite:' . DB_PATH);
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        // Cargar o generar encryption key
        $this->loadEncryptionKey();
    }

    /**
     * Cargar o generar la clave de encriptación
     */
    private function loadEncryptionKey()
    {
        if (file_exists(ENCRYPTION_KEY_PATH)) {
            $this->encryptionKey = file_get_contents(ENCRYPTION_KEY_PATH);
        } else {
            // Generar nueva clave
            $this->encryptionKey = bin2hex(random_bytes(32));
            file_put_contents(ENCRYPTION_KEY_PATH, $this->encryptionKey);
            chmod(ENCRYPTION_KEY_PATH, 0600); // Solo lectura por owner
        }
    }

    /**
     * Encriptar un token
     */
    private function encrypt($plaintext)
    {
        $iv = random_bytes(16);
        $ciphertext = openssl_encrypt(
            $plaintext,
            'AES-256-CBC',
            hex2bin($this->encryptionKey),
            OPENSSL_RAW_DATA,
            $iv
        );
        return base64_encode($iv . $ciphertext);
    }

    /**
     * Desencriptar un token
     */
    private function decrypt($encrypted)
    {
        $data = base64_decode($encrypted);
        $iv = substr($data, 0, 16);
        $ciphertext = substr($data, 16);
        return openssl_decrypt(
            $ciphertext,
            'AES-256-CBC',
            hex2bin($this->encryptionKey),
            OPENSSL_RAW_DATA,
            $iv
        );
    }

    /**
     * Ejecutar query genérica
     */
    public function query($sql, $params = [])
    {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Ejecutar query sin retorno (INSERT, UPDATE, DELETE)
     */
    public function execute($sql, $params = [])
    {
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute($params);
    }

    /**
     * Guardar o actualizar token de una tienda
     */
    public function saveStoreToken($store_id, $access_token, $scope = '')
    {
        $encrypted_token = $this->encrypt($access_token);
        $now = date('c');

        $sql = "INSERT INTO stores (store_id, access_token_encrypted, scope, installed_at, updated_at)
                VALUES (?, ?, ?, ?, ?)
                ON CONFLICT(store_id) DO UPDATE SET
                    access_token_encrypted = excluded.access_token_encrypted,
                    scope = excluded.scope,
                    updated_at = excluded.updated_at";

        return $this->execute($sql, [$store_id, $encrypted_token, $scope, $now, $now]);
    }

    /**
     * Obtener token desencriptado de una tienda
     */
    public function getStoreToken($store_id)
    {
        $sql = "SELECT access_token_encrypted, scope FROM stores WHERE store_id = ?";
        $result = $this->query($sql, [$store_id]);

        if (empty($result)) {
            return null;
        }

        return [
            'access_token' => $this->decrypt($result[0]['access_token_encrypted']),
            'scope' => $result[0]['scope']
        ];
    }

    /**
     * Obtener todas las tiendas (sin tokens, solo IDs)
     */
    public function getAllStores()
    {
        $sql = "SELECT store_id, installed_at, updated_at FROM stores ORDER BY updated_at DESC";
        return $this->query($sql);
    }

    /**
     * Guardar configuración de playbook
     */
    public function savePlaybookConfig($store_id, $playbook_name, $config_array, $is_active = 1)
    {
        $config_json = json_encode($config_array);
        $now = date('c');

        $sql = "INSERT INTO playbook_configs (store_id, playbook_name, config_json, is_active, created_at, updated_at)
                VALUES (?, ?, ?, ?, ?, ?)
                ON CONFLICT(store_id, playbook_name) DO UPDATE SET
                    config_json = excluded.config_json,
                    is_active = excluded.is_active,
                    updated_at = excluded.updated_at";

        return $this->execute($sql, [$store_id, $playbook_name, $config_json, $is_active, $now, $now]);
    }

    /**
     * Obtener configuración de playbook
     */
    public function getPlaybookConfig($store_id, $playbook_name)
    {
        $sql = "SELECT config_json, is_active FROM playbook_configs WHERE store_id = ? AND playbook_name = ?";
        $result = $this->query($sql, [$store_id, $playbook_name]);

        if (empty($result)) {
            return null;
        }

        return [
            'config' => json_decode($result[0]['config_json'], true),
            'is_active' => (bool) $result[0]['is_active']
        ];
    }

    /**
     * Activar/desactivar un playbook
     */
    public function setPlaybookActive($store_id, $playbook_name, $is_active)
    {
        $sql = "UPDATE playbook_configs SET is_active = ?, updated_at = ? WHERE store_id = ? AND playbook_name = ?";
        return $this->execute($sql, [$is_active ? 1 : 0, date('c'), $store_id, $playbook_name]);
    }

    /**
     * Obtener todos los playbooks de una tienda
     */
    public function getStorePlaybooks($store_id)
    {
        $sql = "SELECT playbook_name, is_active, updated_at FROM playbook_configs WHERE store_id = ?";
        return $this->query($sql, [$store_id]);
    }
}
