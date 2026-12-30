# Runtime dual — Vercel y Hostinger

El mismo código de InYou puede ejecutarse en dos entornos sin duplicar el proyecto.

## 1. Vercel

Vercel usa `Dockerfile.vercel` para levantar PHP 8.3 + Apache + PDO MySQL y PostgreSQL.

### Recuperación PostgreSQL activa en producción

Usar la migración ya aplicada `restore_inyou_postgres_schema` en el proyecto `inyouecommerce`. El esquema es `inyou`. No ejecutar los scripts MySQL sobre PostgreSQL. La tabla `admin_sessions` debe existir antes de iniciar PHP.

Configurar `INY_DB_DRIVER=pgsql` y las variables independientes `INY_PG_HOST`, `INY_PG_PORT`, `INY_PG_NAME`, `INY_PG_USER` e `INY_PG_PASSWORD`. Usar el host, puerto, base, usuario y contraseña de la conexión directa o del pooler en modo sesión de Supabase. El puerto predeterminado para PostgreSQL es 5432. Se exige TLS. Mantener la contraseña como secreto de servidor. Sin selector se conserva MySQL.

Storage usa un proyecto independiente. Conservar sus dos variables y comprobar el bucket `inyou-products` según [la guía de imágenes](IMAGENES_PERSISTENTES.md).

Comprobación SQL de recuperación sobre 14 tablas. Hay 14 productos, uno activo, 62 variantes, 4 colecciones, 9 registros de imágenes, 6 ajustes y un administrador activo. No se detectaron variantes, imágenes ni asociaciones de colección huérfanas respecto de los productos y colecciones. Estos recuentos no demuestran equivalencia con el respaldo.

Versión publicada desde main en ff43644. Vercel READY. HTTP 200 en health (connected), login con sesión persistente, config, site-images y products (Fe & Esperanza, seis variantes). Pendientes de comprobación el acceso autenticado y la descarga de las dos imágenes públicas por bloqueo del proxy.

### Compatibilidad MySQL

La conexión MySQL se define únicamente mediante variables de entorno:

- `INY_DB_HOST`
- `INY_DB_PORT` (opcional, por defecto `3306`)
- `INY_DB_NAME`
- `INY_DB_USER`
- `INY_DB_PASSWORD`
- `INY_APP_ENV=vercel-test` (opcional)

No subir credenciales al repositorio.

El endpoint `/api/v1/health.php` debe responder `runtime: vercel` cuando el despliegue está ejecutándose en Vercel.

### Importante sobre imágenes

El panel puede ejecutar el flujo de upload dentro del contenedor para pruebas funcionales, pero no se debe considerar el filesystem del deployment como almacenamiento permanente del catálogo.

Para pruebas reales de persistencia de imágenes en Vercel se debe conectar almacenamiento externo. En Hostinger las imágenes se guardarán normalmente bajo `assets/products/`.

## 2. Hostinger producción

Si las variables `INY_DB_*` no existen, el mismo código utiliza automáticamente:

```text
inyou-private/db.php
```

ubicado fuera de `public_html`.

Estructura esperada:

```text
dominio/
├── inyou-private/
│   └── db.php
└── public_html/
    ├── admin/
    ├── api/
    ├── assets/
    ├── lib/
    └── ...
```

Ejemplo de `inyou-private/db.php` (no versionar):

```php
<?php
return [
    'host' => 'localhost',
    'database' => 'BASE',
    'username' => 'USUARIO',
    'password' => 'CONTRASEÑA',
    'port' => '3306',
];
```

## 3. Prioridad de configuración

1. Si existen todas las variables `INY_DB_*`, se usan esas variables.
2. Si no existe ninguna, se usa `inyou-private/db.php`.
3. Si existe solo una parte de las variables, la app falla de forma segura por configuración incompleta.

Esto evita conectar accidentalmente un preview de Vercel a la base equivocada.

## 4. Flujo recomendado

### Vercel

1. usar una base MySQL exclusiva de pruebas;
2. cargar las variables de entorno;
3. desplegar con preset `Container`;
4. validar `/api/v1/health.php`;
5. validar `/admin/login.php`;
6. ejecutar E03/E04 sobre esa base de pruebas;
7. probar catálogo completo.

### Hostinger

1. terminar E05/E06;
2. comparar migraciones con el esquema real;
3. preparar `inyou-private/db.php`;
4. copiar la versión cerrada;
5. ejecutar migraciones aprobadas;
6. validar health, admin, catálogo y flujo comercial.

## Regla

Vercel es ambiente de prueba. Hostinger seguirá siendo el ambiente final previsto para esta versión del ecommerce.
