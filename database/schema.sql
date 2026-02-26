-- ============================================================
-- InnovaPOS SaaS — Schema Completo Multi-Tenant
-- Motor: InnoDB | Charset: utf8mb4 | Collation: utf8mb4_unicode_ci
-- ============================================================
-- EJECUCIÓN:
--   mysql -u root -p < c:\wamp64\www\innova\database\schema.sql
-- VERIFICACIÓN:
--   mysql -u root -p -e "USE innova_saas; SHOW TABLES;"
-- ============================================================

DROP DATABASE IF EXISTS innova_saas;

CREATE DATABASE innova_saas
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE innova_saas;

-- ============================================================
-- 1. TENANTS (empresas / tiendas)
-- ============================================================
CREATE TABLE tenants (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre      VARCHAR(150)    NOT NULL,
    rfc         VARCHAR(13)     DEFAULT NULL,
    email       VARCHAR(150)    NOT NULL,
    telefono    VARCHAR(20)     DEFAULT NULL,
    direccion   TEXT            DEFAULT NULL,
    logo        VARCHAR(255)    DEFAULT NULL,
    plan        ENUM('basico','profesional','enterprise') NOT NULL DEFAULT 'basico',
    activo      TINYINT(1)      NOT NULL DEFAULT 1,
    created_at  TIMESTAMP       DEFAULT CURRENT_TIMESTAMP,
    updated_at  TIMESTAMP       DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_tenant_activo (activo),
    INDEX idx_tenant_plan   (plan)
) ENGINE=InnoDB;

-- ============================================================
-- 2. RBAC — Roles y Permisos
-- ============================================================
CREATE TABLE roles (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    tenant_id   INT UNSIGNED    DEFAULT NULL,
    nombre      VARCHAR(50)     NOT NULL,
    descripcion VARCHAR(200)    DEFAULT NULL,
    es_sistema  TINYINT(1)      NOT NULL DEFAULT 0,
    created_at  TIMESTAMP       DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uk_role_tenant (tenant_id, nombre),
    FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE permisos (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    modulo      VARCHAR(50)     NOT NULL,
    accion      VARCHAR(50)     NOT NULL,
    descripcion VARCHAR(200)    DEFAULT NULL,
    UNIQUE KEY uk_permiso (modulo, accion)
) ENGINE=InnoDB;

CREATE TABLE rol_permisos (
    rol_id      INT UNSIGNED NOT NULL,
    permiso_id  INT UNSIGNED NOT NULL,
    PRIMARY KEY (rol_id, permiso_id),
    FOREIGN KEY (rol_id)     REFERENCES roles(id)    ON DELETE CASCADE,
    FOREIGN KEY (permiso_id) REFERENCES permisos(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- 3. USUARIOS
-- ============================================================
CREATE TABLE usuarios (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    tenant_id       INT UNSIGNED    NOT NULL,
    rol_id          INT UNSIGNED    NOT NULL,
    nombre          VARCHAR(100)    NOT NULL,
    email           VARCHAR(150)    NOT NULL,
    password        VARCHAR(255)    NOT NULL,
    activo          TINYINT(1)      NOT NULL DEFAULT 1,
    avatar          VARCHAR(255)    DEFAULT NULL,
    intentos_login  TINYINT UNSIGNED NOT NULL DEFAULT 0,
    bloqueado_hasta DATETIME        DEFAULT NULL,
    ultimo_login    DATETIME        DEFAULT NULL,
    created_at      TIMESTAMP       DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP       DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uk_usuario_email (email),
    INDEX idx_usuario_tenant  (tenant_id),
    INDEX idx_usuario_rol     (rol_id),
    INDEX idx_usuario_activo  (tenant_id, activo),
    FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
    FOREIGN KEY (rol_id)    REFERENCES roles(id)
) ENGINE=InnoDB;

-- ============================================================
-- 4. CATÁLOGO
-- ============================================================
CREATE TABLE categorias (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    tenant_id   INT UNSIGNED    NOT NULL,
    nombre      VARCHAR(100)    NOT NULL,
    descripcion TEXT            DEFAULT NULL,
    activo      TINYINT(1)      NOT NULL DEFAULT 1,
    created_at  TIMESTAMP       DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_cat_tenant (tenant_id),
    UNIQUE KEY uk_cat_nombre (tenant_id, nombre),
    FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE productos (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    tenant_id       INT UNSIGNED    NOT NULL,
    codigo          VARCHAR(50)     NOT NULL,
    nombre          VARCHAR(200)    NOT NULL,
    descripcion     TEXT            DEFAULT NULL,
    categoria_id    INT UNSIGNED    DEFAULT NULL,
    precio_compra   DECIMAL(12,2)   NOT NULL DEFAULT 0.00,
    precio_venta    DECIMAL(12,2)   NOT NULL DEFAULT 0.00,
    stock           INT             NOT NULL DEFAULT 0,
    stock_minimo    INT             NOT NULL DEFAULT 5,
    unidad          VARCHAR(20)     DEFAULT 'pieza',
    imagen          VARCHAR(255)    DEFAULT NULL,
    activo          TINYINT(1)      NOT NULL DEFAULT 1,
    created_at      TIMESTAMP       DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP       DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uk_prod_codigo (tenant_id, codigo),
    INDEX idx_prod_tenant    (tenant_id),
    INDEX idx_prod_nombre    (tenant_id, nombre),
    INDEX idx_prod_cat       (categoria_id),
    INDEX idx_prod_stock     (tenant_id, activo, stock),
    FOREIGN KEY (tenant_id)    REFERENCES tenants(id)    ON DELETE CASCADE,
    FOREIGN KEY (categoria_id) REFERENCES categorias(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ============================================================
-- 5. CLIENTES
-- ============================================================
CREATE TABLE clientes (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    tenant_id   INT UNSIGNED    NOT NULL,
    nombre      VARCHAR(150)    NOT NULL,
    email       VARCHAR(150)    DEFAULT NULL,
    telefono    VARCHAR(20)     DEFAULT NULL,
    direccion   TEXT            DEFAULT NULL,
    rfc         VARCHAR(13)     DEFAULT NULL,
    notas       TEXT            DEFAULT NULL,
    activo      TINYINT(1)      NOT NULL DEFAULT 1,
    created_at  TIMESTAMP       DEFAULT CURRENT_TIMESTAMP,
    updated_at  TIMESTAMP       DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_cli_tenant (tenant_id),
    INDEX idx_cli_nombre (tenant_id, nombre),
    FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- 6. PROVEEDORES
-- ============================================================
CREATE TABLE proveedores (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    tenant_id   INT UNSIGNED    NOT NULL,
    nombre      VARCHAR(150)    NOT NULL,
    contacto    VARCHAR(100)    DEFAULT NULL,
    email       VARCHAR(150)    DEFAULT NULL,
    telefono    VARCHAR(20)     DEFAULT NULL,
    direccion   TEXT            DEFAULT NULL,
    rfc         VARCHAR(13)     DEFAULT NULL,
    notas       TEXT            DEFAULT NULL,
    activo      TINYINT(1)      NOT NULL DEFAULT 1,
    created_at  TIMESTAMP       DEFAULT CURRENT_TIMESTAMP,
    updated_at  TIMESTAMP       DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_prov_tenant (tenant_id),
    FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- 7. VENTAS
-- ============================================================
CREATE TABLE ventas (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    tenant_id       INT UNSIGNED    NOT NULL,
    folio           VARCHAR(20)     NOT NULL,
    cliente_id      INT UNSIGNED    DEFAULT NULL,
    usuario_id      INT UNSIGNED    NOT NULL,
    subtotal        DECIMAL(12,2)   NOT NULL DEFAULT 0.00,
    impuesto        DECIMAL(12,2)   NOT NULL DEFAULT 0.00,
    descuento       DECIMAL(12,2)   NOT NULL DEFAULT 0.00,
    total           DECIMAL(12,2)   NOT NULL DEFAULT 0.00,
    metodo_pago     ENUM('efectivo','tarjeta','transferencia') DEFAULT 'efectivo',
    estado          ENUM('completada','cancelada','pendiente')  DEFAULT 'completada',
    notas           TEXT            DEFAULT NULL,
    created_at      TIMESTAMP       DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uk_venta_folio (tenant_id, folio),
    INDEX idx_venta_tenant   (tenant_id),
    INDEX idx_venta_fecha    (tenant_id, created_at),
    INDEX idx_venta_cliente  (cliente_id),
    INDEX idx_venta_usuario  (usuario_id),
    INDEX idx_venta_estado   (tenant_id, estado),
    FOREIGN KEY (tenant_id)  REFERENCES tenants(id)  ON DELETE CASCADE,
    FOREIGN KEY (cliente_id) REFERENCES clientes(id) ON DELETE SET NULL,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
) ENGINE=InnoDB;

CREATE TABLE detalle_ventas (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    venta_id        INT UNSIGNED    NOT NULL,
    producto_id     INT UNSIGNED    NOT NULL,
    cantidad        INT             NOT NULL,
    precio_unitario DECIMAL(12,2)   NOT NULL,
    subtotal        DECIMAL(12,2)   NOT NULL,
    INDEX idx_dv_venta    (venta_id),
    INDEX idx_dv_producto (producto_id),
    FOREIGN KEY (venta_id)    REFERENCES ventas(id)    ON DELETE CASCADE,
    FOREIGN KEY (producto_id) REFERENCES productos(id)
) ENGINE=InnoDB;

-- ============================================================
-- 8. COMPRAS
-- ============================================================
CREATE TABLE compras (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    tenant_id       INT UNSIGNED    NOT NULL,
    folio           VARCHAR(20)     NOT NULL,
    proveedor_id    INT UNSIGNED    DEFAULT NULL,
    usuario_id      INT UNSIGNED    NOT NULL,
    subtotal        DECIMAL(12,2)   NOT NULL DEFAULT 0.00,
    impuesto        DECIMAL(12,2)   NOT NULL DEFAULT 0.00,
    total           DECIMAL(12,2)   NOT NULL DEFAULT 0.00,
    estado          ENUM('recibida','pendiente','cancelada') DEFAULT 'recibida',
    notas           TEXT            DEFAULT NULL,
    created_at      TIMESTAMP       DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uk_compra_folio (tenant_id, folio),
    INDEX idx_compra_tenant (tenant_id),
    INDEX idx_compra_fecha  (tenant_id, created_at),
    FOREIGN KEY (tenant_id)    REFERENCES tenants(id)    ON DELETE CASCADE,
    FOREIGN KEY (proveedor_id) REFERENCES proveedores(id) ON DELETE SET NULL,
    FOREIGN KEY (usuario_id)   REFERENCES usuarios(id)
) ENGINE=InnoDB;

CREATE TABLE detalle_compras (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    compra_id       INT UNSIGNED    NOT NULL,
    producto_id     INT UNSIGNED    NOT NULL,
    cantidad        INT             NOT NULL,
    precio_unitario DECIMAL(12,2)   NOT NULL,
    subtotal        DECIMAL(12,2)   NOT NULL,
    INDEX idx_dc_compra   (compra_id),
    INDEX idx_dc_producto (producto_id),
    FOREIGN KEY (compra_id)   REFERENCES compras(id)   ON DELETE CASCADE,
    FOREIGN KEY (producto_id) REFERENCES productos(id)
) ENGINE=InnoDB;

-- ============================================================
-- 9. CRM / INBOUND MARKETING
-- ============================================================
CREATE TABLE segmentos (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    tenant_id   INT UNSIGNED    NOT NULL,
    nombre      VARCHAR(100)    NOT NULL,
    descripcion TEXT            DEFAULT NULL,
    filtros     JSON            DEFAULT NULL,
    activo      TINYINT(1)      NOT NULL DEFAULT 1,
    created_at  TIMESTAMP       DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_seg_tenant (tenant_id),
    FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE leads (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    tenant_id   INT UNSIGNED    NOT NULL,
    nombre      VARCHAR(150)    NOT NULL,
    email       VARCHAR(150)    DEFAULT NULL,
    telefono    VARCHAR(20)     DEFAULT NULL,
    origen      VARCHAR(50)     DEFAULT 'directo',
    estado      ENUM('nuevo','contactado','calificado','convertido','perdido') DEFAULT 'nuevo',
    segmento_id INT UNSIGNED    DEFAULT NULL,
    notas       TEXT            DEFAULT NULL,
    created_at  TIMESTAMP       DEFAULT CURRENT_TIMESTAMP,
    updated_at  TIMESTAMP       DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_lead_tenant   (tenant_id),
    INDEX idx_lead_estado   (tenant_id, estado),
    INDEX idx_lead_segmento (segmento_id),
    FOREIGN KEY (tenant_id)   REFERENCES tenants(id)   ON DELETE CASCADE,
    FOREIGN KEY (segmento_id) REFERENCES segmentos(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE campanas (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    tenant_id   INT UNSIGNED    NOT NULL,
    nombre      VARCHAR(150)    NOT NULL,
    tipo        ENUM('email','sms','whatsapp','push') DEFAULT 'email',
    segmento_id INT UNSIGNED    DEFAULT NULL,
    contenido   TEXT            DEFAULT NULL,
    estado      ENUM('borrador','programada','activa','finalizada','cancelada') DEFAULT 'borrador',
    fecha_inicio DATETIME       DEFAULT NULL,
    fecha_fin   DATETIME        DEFAULT NULL,
    enviados    INT UNSIGNED    NOT NULL DEFAULT 0,
    abiertos    INT UNSIGNED    NOT NULL DEFAULT 0,
    clics       INT UNSIGNED    NOT NULL DEFAULT 0,
    created_at  TIMESTAMP       DEFAULT CURRENT_TIMESTAMP,
    updated_at  TIMESTAMP       DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_camp_tenant  (tenant_id),
    INDEX idx_camp_estado  (tenant_id, estado),
    FOREIGN KEY (tenant_id)   REFERENCES tenants(id)   ON DELETE CASCADE,
    FOREIGN KEY (segmento_id) REFERENCES segmentos(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE mensajes_automatizados (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    tenant_id   INT UNSIGNED    NOT NULL,
    nombre      VARCHAR(150)    NOT NULL,
    evento      VARCHAR(80)     NOT NULL COMMENT 'ej: nueva_venta, lead_nuevo, carrito_abandonado',
    canal       ENUM('email','sms','whatsapp') DEFAULT 'email',
    asunto      VARCHAR(200)    DEFAULT NULL,
    contenido   TEXT            NOT NULL,
    activo      TINYINT(1)      NOT NULL DEFAULT 1,
    created_at  TIMESTAMP       DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_msg_tenant (tenant_id),
    INDEX idx_msg_evento (tenant_id, evento),
    FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- 10. CONSULTAS IA
-- ============================================================
CREATE TABLE consultas_ia (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    tenant_id       INT UNSIGNED    NOT NULL,
    usuario_id      INT UNSIGNED    NOT NULL,
    pregunta        TEXT            NOT NULL,
    respuesta       TEXT            DEFAULT NULL,
    tokens_usados   INT UNSIGNED    DEFAULT 0,
    created_at      TIMESTAMP       DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_ia_tenant  (tenant_id),
    INDEX idx_ia_usuario (usuario_id),
    FOREIGN KEY (tenant_id)  REFERENCES tenants(id)  ON DELETE CASCADE,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
) ENGINE=InnoDB;

-- ============================================================
-- 11. SEGURIDAD — Audit Logs
-- ============================================================
CREATE TABLE audit_logs (
    id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    tenant_id   INT UNSIGNED    DEFAULT NULL,
    usuario_id  INT UNSIGNED    DEFAULT NULL,
    accion      VARCHAR(80)     NOT NULL COMMENT 'login, logout, crear_producto, editar_venta, etc.',
    tabla       VARCHAR(50)     DEFAULT NULL,
    registro_id INT UNSIGNED    DEFAULT NULL,
    datos_antes JSON            DEFAULT NULL,
    datos_despues JSON          DEFAULT NULL,
    ip          VARCHAR(45)     NOT NULL,
    user_agent  VARCHAR(500)    DEFAULT NULL,
    created_at  TIMESTAMP       DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_audit_tenant  (tenant_id),
    INDEX idx_audit_usuario (usuario_id),
    INDEX idx_audit_accion  (accion),
    INDEX idx_audit_fecha   (created_at),
    INDEX idx_audit_tabla   (tabla, registro_id)
) ENGINE=InnoDB;

-- ============================================================
-- 12. SEGURIDAD — Rate Limiting / Login Attempts
-- ============================================================
CREATE TABLE login_attempts (
    id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    email       VARCHAR(150)    NOT NULL,
    ip          VARCHAR(45)     NOT NULL,
    exitoso     TINYINT(1)      NOT NULL DEFAULT 0,
    created_at  TIMESTAMP       DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_la_email (email, created_at),
    INDEX idx_la_ip    (ip, created_at)
) ENGINE=InnoDB;

CREATE TABLE rate_limits (
    id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    clave       VARCHAR(150)    NOT NULL COMMENT 'ip:xxx o user:xxx',
    accion      VARCHAR(50)     NOT NULL,
    intentos    INT UNSIGNED    NOT NULL DEFAULT 1,
    ventana     TIMESTAMP       NOT NULL,
    INDEX idx_rl_clave (clave, accion, ventana)
) ENGINE=InnoDB;

-- ============================================================
-- 13. DATOS SEMILLA
-- ============================================================

-- Tenant por defecto
INSERT INTO tenants (id, nombre, email, plan) VALUES
(1, 'Mi Negocio Demo', 'admin@innova.com', 'profesional');

-- Roles del sistema
INSERT INTO roles (id, tenant_id, nombre, descripcion, es_sistema) VALUES
(1, NULL, 'superadmin',  'Super administrador (plataforma)',  1),
(2, 1,    'admin',       'Administrador de tienda',           0),
(3, 1,    'manager',     'Gerente',                           0),
(4, 1,    'staff',       'Empleado / Cajero',                 0),
(5, 1,    'readonly',    'Solo lectura',                      0);

-- Permisos del sistema
INSERT INTO permisos (id, modulo, accion, descripcion) VALUES
-- Dashboard
( 1, 'dashboard',   'ver',       'Ver dashboard'),
-- Productos
( 2, 'productos',   'ver',       'Ver productos'),
( 3, 'productos',   'crear',     'Crear productos'),
( 4, 'productos',   'editar',    'Editar productos'),
( 5, 'productos',   'eliminar',  'Eliminar productos'),
-- Ventas
( 6, 'ventas',      'ver',       'Ver ventas'),
( 7, 'ventas',      'crear',     'Registrar ventas (POS)'),
( 8, 'ventas',      'cancelar',  'Cancelar ventas'),
-- Compras
( 9, 'compras',     'ver',       'Ver compras'),
(10, 'compras',     'crear',     'Registrar compras'),
-- Inventario
(11, 'inventario',  'ver',       'Ver inventario'),
(12, 'inventario',  'ajustar',   'Ajustar inventario'),
-- Clientes
(13, 'clientes',    'ver',       'Ver clientes'),
(14, 'clientes',    'crear',     'Crear clientes'),
(15, 'clientes',    'editar',    'Editar clientes'),
(16, 'clientes',    'eliminar',  'Eliminar clientes'),
-- Proveedores
(17, 'proveedores', 'ver',       'Ver proveedores'),
(18, 'proveedores', 'crear',     'Crear proveedores'),
(19, 'proveedores', 'editar',    'Editar proveedores'),
(20, 'proveedores', 'eliminar',  'Eliminar proveedores'),
-- IA
(21, 'ia',          'ver',       'Acceder al agente IA'),
-- CRM
(22, 'crm',         'ver',       'Ver CRM / leads'),
(23, 'crm',         'gestionar', 'Gestionar campañas y leads'),
-- Usuarios
(24, 'usuarios',    'ver',       'Ver usuarios'),
(25, 'usuarios',    'gestionar', 'Crear/editar usuarios y roles');

-- Admin: todos los permisos
INSERT INTO rol_permisos (rol_id, permiso_id)
SELECT 2, id FROM permisos;

-- Manager: todo menos usuarios
INSERT INTO rol_permisos (rol_id, permiso_id)
SELECT 3, id FROM permisos WHERE modulo != 'usuarios';

-- Staff: dashboard, productos ver, ventas, inventario ver, clientes ver
INSERT INTO rol_permisos (rol_id, permiso_id)
SELECT 4, id FROM permisos WHERE id IN (1, 2, 6, 7, 11, 13);

-- Readonly: solo ver
INSERT INTO rol_permisos (rol_id, permiso_id)
SELECT 5, id FROM permisos WHERE accion = 'ver';

-- Usuario admin por defecto
-- Password: Admin123! (bcrypt hash)
INSERT INTO usuarios (id, tenant_id, rol_id, nombre, email, password) VALUES
(1, 1, 2, 'Administrador', 'admin@innova.com',
 '$2y$12$LJ3m4ys3Gp6Z8FHNXyCm0OyLb.SA/A1Mq8wN5T.cGfjQq8E2C3gKa');

-- Categorías de ejemplo
INSERT INTO categorias (tenant_id, nombre, descripcion) VALUES
(1, 'Bebidas',      'Refrescos, jugos, agua y bebidas en general'),
(1, 'Alimentos',    'Productos alimenticios empaquetados'),
(1, 'Limpieza',     'Productos de limpieza para el hogar'),
(1, 'Papelería',    'Artículos de papelería y oficina'),
(1, 'Electrónica',  'Dispositivos y accesorios electrónicos');

-- ============================================================
-- VERIFICACIÓN: ejecutar después de importar
-- ============================================================
-- SHOW TABLES;
-- SELECT COUNT(*) AS total_tablas FROM information_schema.tables WHERE table_schema = 'innova_saas';
-- SELECT r.nombre AS rol, COUNT(rp.permiso_id) AS permisos FROM roles r LEFT JOIN rol_permisos rp ON r.id = rp.rol_id GROUP BY r.id;
-- SELECT * FROM usuarios;
