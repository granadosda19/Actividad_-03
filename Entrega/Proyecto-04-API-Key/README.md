# Proyecto 04 — API Académica con API Key (`api-academica-apikey`)

API REST de gestión académica construida en **Laravel 13** que implementa autenticación de aplicaciones consumidoras mediante **API Key** en el encabezado HTTP `X-API-Key`.

---

## 1. Concepto clave: API Key identifica una aplicación, no una persona

A diferencia de Sanctum, JWT u OAuth 2.0 orientado a usuarios, una **API Key identifica a la aplicación o servicio cliente** que realiza la petición (por ejemplo, *Portal Estudiantil Web* o *Servicio de Horarios*), **no a un usuario humano individual**.

- Es ideal para integraciones servidor-a-servidor (M2M), microservicios internos y consultas de catálogos institucionales (como la consulta de materias).
- **No debe utilizarse** como sustituto de autenticación de usuarios finales cuando se requieren permisos granulares por persona o sesiones individuales.

---

## 2. Arquitectura y modelo de datos

El proyecto incluye el escenario académico completo y la tabla de clientes API:

- `users`: usuarios base de Laravel.
- `estudiantes`: registro de estudiantes (`codigo`, `nombre`, `apellido`, `email`, `carrera`, `semestre`, `activo`).
- `materias`: catálogo de materias (`codigo`, `nombre`, `descripcion`, `creditos`, `cupo_maximo`, `activa`).
- `matriculas`: relación entre `estudiantes` y `materias` por `periodo`, `estado` y `fecha_matricula`.
- `api_clients`: aplicaciones autorizadas para consumir la API:
  - `id`
  - `name` (nombre único de la aplicación)
  - `description`
  - `key_prefix` (prefijo no secreto de 12 caracteres, ej. `ak_live_768a`, solo para identificación en listados)
  - `key_hash` (hash **SHA-256** de 64 caracteres; la clave real nunca se guarda en texto plano)
  - `active` (booleano para habilitar o revocar acceso inmediatamente)
  - `last_used_at` (fecha de último consumo)
  - `created_at` / `updated_at`

---

## 3. Medidas de seguridad implementadas

1. **Almacenamiento seguro por hash**: las llaves se generan con entropía criptográfica (`ak_live_` + `bin2hex(random_bytes(24))`, 192 bits) y solo se almacena su hash `SHA-256` en `api_clients.key_hash`.
2. **Validación en tiempo constante**: el middleware `ValidateApiKey` valida el hash con `hash_equals` para mitigar ataques de temporización (*timing attacks*).
3. **Visualización única**: la API Key en texto plano se muestra **una sola vez** al momento de crear el cliente (mediante seeder o comando Artisan). Ni la base de datos ni el endpoint `GET /api/cliente` exponen la clave ni su hash (`$hidden = ['key_hash']`).
4. **Sin registro en logs**: el middleware nunca escribe la API Key ni el encabezado `X-API-Key` en archivos de log.
5. **HTTPS obligatorio en producción**: aunque las llaves se validen por hash en el servidor, el encabezado `X-API-Key` viaja en cada petición; por ello en producción debe transmitirse **exclusivamente sobre HTTPS/TLS** para evitar interceptación (*sniffing* / MITM).
6. **Revocación inmediata**: desactivar un cliente (`active = false`) bloquea al instante todas las peticiones con código `403 Forbidden`.
7. **Rate Limiting por cliente API**: se configuró el limitador `api-key` (`throttle:api-key`, por defecto `60` peticiones/minuto por cliente, configurable vía `API_KEY_RATE_LIMIT` en `.env`), devolviendo `429 Too Many Requests` en formato JSON si se excede el límite.

---

## 4. Requisitos e instalación local

### Requisitos
- PHP `>= 8.3` (con extensiones `pdo_sqlite`, `openssl`, `mbstring`, `fileinfo`)
- Composer `>= 2.x`

### Pasos de instalación

```bash
cd Entrega/Proyecto-04-API-Key

# 1. Instalar dependencias PHP
composer install

# 2. Crear archivo de entorno local (nunca subir .env a Git)
cp .env.example .env

# 3. Generar clave de aplicacion Laravel
php artisan key:generate

# 4. Crear base de datos SQLite local (si no existe)
touch database/database.sqlite

# 5. Ejecutar migraciones y seeders (imprime las API Keys de prueba una sola vez)
php artisan migrate:fresh --seed

# 6. Levantar servidor local
php artisan serve
```

> **Nota:** Si utilizas MySQL/PostgreSQL, ajusta las variables `DB_*` en tu `.env` local antes de ejecutar `php artisan migrate:fresh --seed`.

---

## 5. Gestión de clientes y API Keys (Comandos Artisan)

Se implementaron comandos administrativos para gestionar el ciclo de vida de las aplicaciones consumidoras sin exponer endpoints administrativos públicos:

```bash
# Crear un nuevo cliente y generar su API Key (se muestra una sola vez)
php artisan api-client:create "App Movil Campus" --description="Consulta de materias desde movil"

# Listar clientes registrados (solo muestra prefijo, nunca la llave ni el hash)
php artisan api-client:list

# Desactivar un cliente por ID (revoca acceso inmediatamente -> 403 Forbidden)
php artisan api-client:deactivate 1

# Reactivar un cliente por ID
php artisan api-client:activate 1
```

---

## 6. Endpoints de la API

Todos los endpoints están bajo el prefijo `/api` y devuelven respuestas JSON consistentes con `success`, `message` y `data`/`errors`.

| Método | Ruta | Protección | Descripción | Códigos HTTP |
| --- | --- | --- | --- | --- |
| `GET` | `/api/health` | Pública | Verificación del estado del servicio | `200` |
| `GET` | `/api/materias` | `api.key`, `throttle:api-key` | Lista materias (soporta `?activa=1` y `?buscar=texto`) | `200`, `401`, `403`, `429` |
| `GET` | `/api/materias/{id}` | `api.key`, `throttle:api-key` | Detalle de una materia | `200`, `401`, `403`, `404`, `429` |
| `GET` | `/api/estudiantes` | `api.key`, `throttle:api-key` | Lista de estudiantes | `200`, `401`, `403`, `429` |
| `GET` | `/api/estudiantes/{id}` | `api.key`, `throttle:api-key` | Detalle de estudiante con matrículas y materias | `200`, `401`, `403`, `404`, `429` |
| `POST` | `/api/estudiantes` | `api.key`, `throttle:api-key` | Registra un nuevo estudiante con validación | `201`, `401`, `403`, `422`, `429` |
| `GET` | `/api/matriculas` | `api.key`, `throttle:api-key` | Lista matrículas (soporta `?periodo=` y `?estado=`) | `200`, `401`, `403`, `429` |
| `GET` | `/api/cliente` | `api.key`, `throttle:api-key` | Metadatos seguros de la aplicación cliente autenticada | `200`, `401`, `403`, `429` |

---

## 7. Pruebas mínimas con `curl`

Reemplaza `<API_KEY_ACTIVA>` y `<API_KEY_INACTIVA>` por las llaves mostradas al ejecutar `php artisan migrate:fresh --seed` o `php artisan api-client:create`.

### 1) Sin encabezado `X-API-Key` (`401 Unauthorized`)
```bash
curl -i -H "Accept: application/json" http://127.0.0.1:8000/api/materias
```

### 2) Con API Key inválida (`401 Unauthorized`)
```bash
curl -i -H "Accept: application/json" \
  -H "X-API-Key: ak_live_clave_invalida" \
  http://127.0.0.1:8000/api/materias
```

### 3) Con API Key desactivada (`403 Forbidden`)
```bash
curl -i -H "Accept: application/json" \
  -H "X-API-Key: <API_KEY_INACTIVA>" \
  http://127.0.0.1:8000/api/materias
```

### 4) Consulta válida de materias (`200 OK`)
```bash
curl -i -H "Accept: application/json" \
  -H "X-API-Key: <API_KEY_ACTIVA>" \
  http://127.0.0.1:8000/api/materias
```

### 5) Creación de estudiante (`201 Created`) y error de validación (`422`)
```bash
curl -i -X POST -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -H "X-API-Key: <API_KEY_ACTIVA>" \
  -d '{"codigo":"EST-2026-150","nombre":"Andres","apellido":"Gomez","email":"andres.gomez@academica.edu","carrera":"Ingenieria de Sistemas","semestre":5}' \
  http://127.0.0.1:8000/api/estudiantes
```

### 6) Desactivar una clave activa y comprobar revocación (`403 Forbidden`)
```bash
php artisan api-client:deactivate 1

curl -i -H "Accept: application/json" \
  -H "X-API-Key: <API_KEY_ACTIVA>" \
  http://127.0.0.1:8000/api/materias
```

---

## 8. Notas para Postman (`API-Key.postman_collection.json`)

La colección lista para importar se encuentra en:
- `postman/API-Key.postman_collection.json` (lista también para copiarse/consolidarse en `Entrega/Postman/API-Key.postman_collection.json`).

### Variables de colección utilizadas (sin secretos reales en Git)
- `baseUrl`: `http://127.0.0.1:8000`
- `apiKey`: pegar la llave activa obtenida al ejecutar `migrate:fresh --seed` o `api-client:create`.
- `inactiveApiKey`: pegar la llave inactiva generada para *Integracion Legacy Desactivada*.

### Casos incluidos en la colección
1. `GET /api/health` (200)
2. `GET /api/materias` sin header `X-API-Key` (401)
3. `GET /api/materias` con llave inválida (401)
4. `GET /api/materias` con llave desactivada (403)
5. `GET /api/materias` y `GET /api/materias/1` con llave válida (200)
6. `GET /api/materias/999` recurso inexistente (404)
7. `GET /api/estudiantes`, `GET /api/estudiantes/1` (200)
8. `POST /api/estudiantes` válido (201) e inválido (422)
9. `GET /api/matriculas` (200)
10. `GET /api/cliente` verificando que nunca expone la llave ni su hash (200)

---

## 9. Evidencias de verificación local

### Pruebas automatizadas (`php artisan test`)
Ejecución verificada sobre Laravel 13 / PHPUnit 12 (`tests/Feature/ApiKeyAuthTest.php`):
- **13 pruebas ejecutadas, 13 aprobadas, 54 aserciones** (0 errores):
  - Endpoint público `/api/health` (`200`)
  - Rechazo sin `X-API-Key` (`401 API_KEY_MISSING`)
  - Rechazo con llave inválida (`401 API_KEY_INVALID`)
  - Rechazo con llave desactivada (`403 API_KEY_INACTIVE`)
  - Acceso válido a `/api/materias`, `/api/materias/{id}`, `/api/estudiantes`, `/api/estudiantes/{id}`, `/api/matriculas` (`200`)
  - Creación de estudiante (`201`) y validación de payload inválido (`422`)
  - Recurso inexistente (`404`)
  - Verificación de que `/api/cliente` nunca expone `key_hash` ni la llave en texto plano
  - Revocación inmediata tras ejecutar `php artisan api-client:deactivate`
  - Creación y listado seguro mediante comandos `api-client:create` y `api-client:list`

### Comando para reproducir las pruebas
```bash
php artisan test
```
