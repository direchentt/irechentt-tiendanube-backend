# Direchentt Tools — App para Tiendanube

**App de diseño + estrategia** para merchants de Tiendanube. Centro de acciones con playbooks para incrementar conversión sin tocar precios ni hacer descuentos.

---

## 📋 Tabla de Contenidos

- [Características](#características)
- [Requisitos](#requisitos)
- [Instalación](#instalación)
- [Ejecutar Localmente](#ejecutar-localmente)
- [Arquitectura](#arquitectura)
- [Endpoints Disponibles](#endpoints-disponibles)
- [Playbooks Implementados](#playbooks-implementados)
- [Desarrollo](#desarrollo)
- [Troubleshooting](#troubleshooting)
- [Roadmap](#roadmap)

---

## ✨ Características

- ✅ **OAuth de Tiendanube** implementado y funcional
- ✅ **Multi-tenant** - Soporta múltiples tiendas simultáneamente
- ✅ **Base de datos SQLite** con tokens encriptados
- ✅ **Herramientas de inventario** (stock bajo, ranking)
- ✅ **Playbooks estratégicos**:
  - 🚚 Free Shipping Bar (barra de progreso configurable)
  - ✅ Trust Checklist (análisis de confiabilidad 0-100)
- ✅ **Dashboard centralizado** con centro de acciones

---

## 🔧 Requisitos

### Sistema
- **macOS** (o cualquier sistema compatible con PHP)
- **PHP 8.0+** instalado vía Homebrew
- **SQLite** (incluido con PHP)
- **cURL** habilitado en PHP

### Verificar requisitos

```bash
php -v              # Debe mostrar PHP 8.0 o superior
php -m | grep curl  # Debe mostrar 'curl'
php -m | grep sqlite3  # Debe mostrar 'pdo_sqlite'
```

### Instalar PHP (si no lo tenés)

```bash
brew install php
```

---

## 🚀 Instalación

### 1. Clonar o descargar el proyecto

```bash
cd ~/Desktop
# Si ya tenés la carpeta, saltá este paso
```

### 2. Inicializar la base de datos

Este paso crea las tablas SQLite y migra datos desde `tokens.json` si existe:

```bash
cd mi-app-tiendanube
php src/init-db.php
```

**Output esperado:**
```
✅ Tabla 'stores' creada
✅ Tabla 'playbook_configs' creada
✅ 1 tienda(s) migrada(s) exitosamente (si había tokens.json)
```

### 3. Configurar credenciales de OAuth

Editá el archivo `config/config.php` y verificá que tengas tus credenciales correctas:

```php
define('TIENDANUBE_APP_ID', '23995');
define('TIENDANUBE_CLIENT_SECRET', 'tu_client_secret');
```

Estas credenciales se obtienen desde [Tiendanube Partners](https://partners.tiendanube.com/).

---

## 🏃 Ejecutar Localmente

### Levantar el servidor PHP

```bash
cd ~/Desktop/mi-app-tiendanube
php -S localhost:8000 -t public
```

**Importante:** El flag `-t public` indica que la carpeta pública es el document root.

### Abrir en el navegador

- **Dashboard:** http://localhost:8000/dashboard.php
- **Home:** http://localhost:8000/home.php

### Instalar/Reinstalar la app

1. Ir al panel de [Partners de Tiendanube](https://partners.tiendanube.com/)
2. Copiar el **Link de instalación** de tu app
3. Pegar en el navegador
4. Autorizar la app
5. Serás redirigido automáticamente a `/callback.php`
6. El token se guardará encriptado en la base de datos
7. Redirección automática al dashboard

---

## 🏗️ Arquitectura

### Estructura de Carpetas

```
mi-app-tiendanube/
├── config/                  # Configuración
│   └── config.php          # Credenciales y constantes
├── src/                     # Código fuente (clases y helpers)
│   ├── Database.php        # Wrapper SQLite con encriptación
│   ├── helpers.php         # Funciones helper (UI, API)
│   └── init-db.php         # Script de inicialización
├── storage/                 # Datos persistentes
│   ├── database.sqlite     # Base de datos SQLite
│   └── .encryption_key     # Clave de encriptación (git ignored)
├── public/                  # Document root (accesible desde web)
│   ├── callback.php        # OAuth callback
│   ├── dashboard.php       # Dashboard principal
│   ├── home.php           # Página home
│   ├── products.php       # Ver productos
│   ├── orders.php         # Ver órdenes
│   ├── low-stock.php      # Herramienta stock bajo
│   ├── stock-ranking.php  # Ranking de stock
│   ├── free-shipping.php  # Playbook Free Shipping
│   ├── free-shipping-preview.php
│   ├── free-shipping-snippet.php
│   └── trust-checklist.php # Playbook Trust Checklist
├── .gitignore
└── README.md
```

### Base de Datos (SQLite)

**Tabla: `stores`**
```sql
CREATE TABLE stores (
    store_id TEXT PRIMARY KEY,
    access_token_encrypted TEXT NOT NULL,  -- Token encriptado con AES-256
    scope TEXT,
    installed_at TEXT,
    updated_at TEXT
);
```

**Tabla: `playbook_configs`**
```sql
CREATE TABLE playbook_configs (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    store_id TEXT NOT NULL,
    playbook_name TEXT NOT NULL,         -- ej: 'free-shipping'
    config_json TEXT NOT NULL,           -- JSON con configuración
    is_active INTEGER DEFAULT 1,         -- 0 o 1
    created_at TEXT,
    updated_at TEXT,
    UNIQUE(store_id, playbook_name)
);
```

### Flujo de OAuth

```
1. Usuario instala app desde Partners
   ↓
2. Tiendanube redirige a /callback.php?code=XXX
   ↓
3. callback.php intercambia code por access_token
   ↓
4. Token se encripta y guarda en DB (tabla stores)
   ↓
5. Redirección a /dashboard.php?store_id=XXX
```

### Seguridad

- ✅ Tokens encriptados con AES-256-CBC
- ✅ Clave de encriptación única por instalación
- ✅ `.encryption_key` ignorado en git
- ✅ Prepared statements en todas las queries
- ✅ No se exponen tokens en pantalla

---

## 📍 Endpoints Disponibles

| Endpoint | Descripción | Parámetros |
|----------|-------------|------------|
| `/dashboard.php` | Dashboard principal con centro de acciones | `?store_id=XXX` |
| `/home.php` | Página de bienvenida | `?store_id=XXX` |
| `/products.php` | Lista de productos de la tienda | `?store_id=XXX` |
| `/orders.php` | Lista de órdenes | `?store_id=XXX` |
| `/low-stock.php` | Detectar stock bajo | `?store_id=XXX&min=5` |
| `/stock-ranking.php` | Top 20 productos con menos stock | `?store_id=XXX` |
| `/free-shipping.php` | Configuración de barra de envío gratis | `?store_id=XXX` |
| `/trust-checklist.php` | Análisis de confiabilidad | `?store_id=XXX` |
| `/callback.php` | OAuth callback (no llamar manualmente) | `?code=XXX` |

---

## 🎯 Playbooks Implementados

### 1. Free Shipping Bar 🚚

**Objetivo:** Incrementar ticket promedio con incentivo de envío gratis.

**Características:**
- Configuración de monto objetivo
- Texto personalizable con variable `{{amount}}`
- Selector de estilos (colores de fondo, texto, barra)
- Posición configurable (top/bottom)
- Preview en tiempo real
- Snippet JavaScript para integrar en tienda
- Persistencia en base de datos por tienda

**Cómo usar:**
1. Ir a `/free-shipping.php?store_id=XXX`
2. Configurar monto, texto y estilos
3. Activar el playbook
4. Copiar el snippet y pegarlo en el tema (antes de `</body>`)

### 2. Trust Checklist ✅

**Objetivo:** Analizar elementos de confianza para mejorar conversión.

**Analiza 8 elementos clave:**
- ✓ Métodos de pago configurados
- ✓ Métodos de envío configurados
- ✓ Descripción de la tienda
- ✓ Logo profesional
- ✓ Información de contacto
- ✓ Dominio propio
- ✓ Política de privacidad
- ✓ Términos y condiciones

**Output:**
- Score de 0 a 100
- Lista de elementos implementados
- Recomendaciones accionables con links directos
- Impacto estimado por mejora

**Cómo usar:**
1. Ir a `/trust-checklist.php?store_id=XXX`
2. Ver score automático
3. Implementar recomendaciones desde los links

---

## 💻 Desarrollo

### Agregar un nuevo playbook

1. **Crear el archivo PHP** en `/public/tu-playbook.php`
2. **Usar la estructura base:**

```php
<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../src/Database.php';
require_once __DIR__ . '/../src/helpers.php';

$store_id = $_GET["store_id"] ?? null;
if (!$store_id) die("Falta store_id");

renderPageHeader('Tu Playbook', 'Descripción');
renderNav($store_id);

// Tu lógica aquí

renderPageFooter();
```

3. **Guardar configuración** (opcional):

```php
$db = new Database();
$db->savePlaybookConfig($store_id, 'tu-playbook', [
    'setting1' => 'value1',
    'setting2' => 'value2'
], $is_active = 1);
```

4. **Agregar card en dashboard.php:**

```php
echo card(
    "Tu Playbook",
    "Descripción breve",
    "Alto",      // Impacto
    "Fácil",     // Dificultad
    "5 min",     // Tiempo estimado
    "/tu-playbook.php?store_id={$store_id}",
    $active_playbooks['tu-playbook'] ?? null  // Estado activo
);
```

### Funciones helper disponibles

Ver `/src/helpers.php`:

- `badge($text, $style)` - Generar badges
- `card($title, $desc, $impact, $difficulty, $time, $href, $is_active)` - Cards del dashboard
- `apiRequest($store_id, $endpoint, $method, $data)` - Llamadas a API de Tiendanube
- `formatCurrency($amount)` - Formatear moneda argentina
- `renderNav($store_id)` - Navegación header
- `renderPageHeader($title, $subtitle)` - Header de página
- `renderPageFooter()` - Footer de página

---

## 🔍 Troubleshooting

### Error: "invalid_client"

**Causa:** Client secret incorrecto.

**Solución:** Verificá `config/config.php` y asegurate de usar el client secret correcto desde Partners.

---

### Error: "No llegó el parámetro 'code'"

**Causa:** Abriste `/callback.php` directamente en el navegador.

**Solución:** El callback solo debe abrirse desde el flujo de OAuth de Tiendanube. Usá el link de instalación desde Partners.

---

### Quedaste atrapado en `heredoc>` en la terminal

**Causa:** Usaste `cat << EOF` y no cerraste correctamente.

**Solución:** Presioná `CTRL + C` para salir.

---

### La base de datos no se actualiza

**Solución:**
```bash
# Eliminar DB y regenerar
rm storage/database.sqlite
php src/init-db.php
```

---

### Curl deprecated warnings (PHP 8.5+)

**Causa:** `curl_close()` genera warnings en PHP 8.5+

**Solución:** No es crítico, pero podés eliminar las líneas `curl_close($ch);` del código.

---

### No veo mi tienda en el selector

**Solución:** Reinstalá la app desde Partners. El token se guardará automáticamente.

---

## 🗺️ Roadmap

### Próximos pasos (Prioridad Alta)

- [ ] **Webhooks** para eventos en tiempo real
  - `order.created`
  - `product.updated`
  - `stock.updated`

- [ ] **Más playbooks estratégicos:**
  - [ ] Upsell/Cross-sell automático
  - [ ] Popup de intención de salida
  - [ ] Reseñas destacadas above-the-fold
  - [ ] Countdown timers (urgencia)
  - [ ] Social proof (cantidad de compradores)

- [ ] **Analytics/Métricas:**
  - Dashboard de impacto por playbook
  - A/B testing básico
  - Tracking de conversiones

- [ ] **Mejorar integración de Free Shipping:**
  - API real del carrito (no hardcodear valor)
  - Webhooks para actualizar en tiempo real

### Mejoras técnicas

- [ ] Migrar a MySQL/PostgreSQL para producción
- [ ] Implementar sistema de logs
- [ ] Rate limiting para API calls
- [ ] Validación y renovación automática de tokens
- [ ] Tests unitarios (PHPUnit)
- [ ] Deploy automático (CI/CD)

---

## 📞 Soporte

**Email:** soporte@direchentt.com  
**Partners:** [Tiendanube Partners](https://partners.tiendanube.com/)

---

## 📝 Notas Técnicas

- **PHP Version:** 8.0+
- **Base de datos:** SQLite (dev), migrar a PostgreSQL en producción
- **Encriptación:** AES-256-CBC
- **Timezone:** America/Argentina/Buenos_Aires

---

## 📄 Licencia

Uso interno - Direchentt Tools © 2026
