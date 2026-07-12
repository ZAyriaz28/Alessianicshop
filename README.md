# Alessia Nic — Arquitectura Base

Arquitectura full-stack en PHP nativo 8.x + MySQL (PDO) + Bootstrap 5,
con separación estricta entre la tienda pública (`/public`) y el panel
administrativo protegido "Ledger" (`/admin`).

## 1. Estructura

```
/alessia_nic
├── /public          Tienda pública (sin autenticación)
│   ├── index.php
│   └── /assets      style.css + app.js propios de la tienda
├── /admin           Panel Ledger (protegido por sesión)
│   ├── index.php    Login
│   ├── dashboard.php
│   ├── productos.php
│   ├── logout.php
│   └── /assets      style.css (identidad "Boutique Ledger")
├── /config          Fuera del enrutamiento público
│   ├── conexion.php
│   ├── database.sql
│   └── crear_admin.php
└── /includes
    └── auth.php     Sesiones y protección de rutas
```

## 2. Puesta en marcha

1. **Base de datos**
   ```bash
   mysql -u root -p < config/database.sql
   ```

2. **Credenciales de conexión**
   Edita `config/conexion.php` y ajusta `DB_HOST`, `DB_NAME`, `DB_USER`,
   `DB_PASS` según tu entorno.

3. **Crear el primer usuario administrador** (genera un hash bcrypt real
   con `password_hash()`, no un valor fijo escrito a mano):
   ```bash
   php config/crear_admin.php admin "TuPasswordSegura123" "Alessia"
   ```
   Después de usarlo, considera restringir o eliminar este script.

4. **Servidor local (desarrollo rápido)**
   ```bash
   php -S localhost:8000 -t public
   ```
   Esto sirve la tienda pública en `http://localhost:8000/`.
   El panel admin, al vivir fuera de `/public` en esta arquitectura,
   necesita el `DocumentRoot` apuntando a la raíz del proyecto en un
   entorno tipo Apache/Nginx (ver punto 3 de seguridad) para acceder
   a `http://tu-dominio.com/admin/`.

## 3. Seguridad — cómo está protegido el Ledger

- **Ninguna consulta ocurre en `admin/index.php` sin `password_verify()`**
  contra el `password_hash` almacenado (bcrypt).
- **`includes/auth.php`** centraliza la sesión: cookie `HttpOnly`,
  `SameSite=Lax`, regeneración periódica del ID de sesión, expiración
  por inactividad (30 min) y expulsión automática hacia el login.
- **Toda página de `/admin` (excepto el login) debe iniciar con:**
  ```php
  require_once __DIR__ . '/../includes/auth.php';
  exigirSesion();
  ```
- **`/config` e `/includes` nunca deben ser accesibles por HTTP.**
  Idealmente el `DocumentRoot` del servidor apunta directamente a
  `/alessia_nic/public`, dejando el resto del árbol fuera del alcance
  web. Como red de seguridad adicional se incluyen `.htaccess` con
  `Require all denied` en `/config` e `/includes`, y una regla en el
  `.htaccess` raíz por si el `DocumentRoot` apuntara a la raíz del
  proyecto por error.
- **Consultas 100% parametrizadas vía PDO** (`PDO::ATTR_EMULATE_PREPARES`
  desactivado) — sin concatenación de variables en SQL en ningún archivo.
- **Nunca se revela si un usuario existe o no** en el login: el mensaje
  de error es siempre genérico.

## 4. CRUD de productos y botón de WhatsApp

- **`admin/productos.php`** lista el inventario real con botones de
  Editar/Eliminar (eliminar es "soft delete": marca `activo = 0`,
  no borra la fila, para conservar el historial del Ledger).
- **`admin/producto_form.php`** crea o edita un producto (nombre,
  descripción, categoría, costo, precio, stock e imagen). Las
  imágenes se guardan físicamente en `public/assets/img/` para que
  la tienda pública las sirva directamente.
- Todos los formularios de escritura (`producto_form.php`,
  `producto_eliminar.php`) están protegidos con **token CSRF**
  (`campoCSRF()` / `validarCSRF()` en `includes/auth.php`).
- **`public/index.php`** ahora consulta la tabla `productos` real
  (ya no usa datos simulados) y cada tarjeta tiene un botón
  **"Comprar"** que en realidad es un link de WhatsApp
  (`https://wa.me/...`) con un mensaje pre-redactado mencionando el
  producto y el precio — el cliente solo confirma el envío.

  ⚠️ **Antes de publicar la tienda**, abre `public/index.php` y
  reemplaza esta línea con tu número real (código de país + número,
  sin `+`, espacios ni guiones):
  ```php
  define('WHATSAPP_NUMERO', '50500000000');
  ```

## 5. Siguientes iteraciones sugeridas

- Tabla `pedidos` + `pedido_detalle` para que las métricas del
  dashboard (Ingresos, Pedidos, Utilidad) reflejen ventas reales en
  vez del inventario potencial.
- Gestión de categorías desde el panel (hoy se administran solo
  por SQL / phpMyAdmin).
- Paginación en `admin/productos.php` cuando el catálogo crezca
  mucho.
