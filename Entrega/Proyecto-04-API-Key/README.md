# Proyecto 04 — API Académica con API Key (`api-academica-apikey`)

API REST de gestión académica construida en **Laravel 13** que implementa autenticación de aplicaciones consumidoras mediante **API Key** en el encabezado HTTP `X-API-Key`.

---

## 1. Concepto clave: API Key identifica una aplicación, no una persona

A diferencia de Sanctum, JWT u OAuth 2.0 orientado a usuarios, una **API Key identifica a la aplicación o servicio cliente** que realiza la petición (por ejemplo, *Portal Estudiantil Web* o *Servicio de Horarios*), **no a un usuario humano individual**.

- Es ideal para integraciones servidor-a-servidor (M2M), microservicios internos y consultas de catálogos institucionales (como la consulta de materias).
- **No debe confundirse** con una contraseña de usuario ni sustituir la autenticación de personas cuando se requieren permisos por usuario final.

---

## 2. Arquitectura y modelo de datos

El proyecto implementa el modelo mínimo del escenario académico más la tabla de clientes API:

- `users`: `id`, `name`, `email` (único), `password` (hash), `created_at`, `updated_at`.
- `estudiantes`: `id`, `identificacion` (única), `nombre`, `apellidos`, `correo` (único), `fecha_nacimiento`, `carrera`, `semestre`, `activo`, `created_at`, `updated_at`.
- `materias`: `id`, `codigo` (único), `nombre`, `descripcion`, `creditos`, `cupo_maximo`, `activa`, `created_at`, `updated_at`.
- `matriculas`: `id`, `estudiante_id` (FK), `materia_id` (FK), `periodo`, `estado`, `fecha_matricula`, `created_at`, `updated_at`.
- `api_clients`: aplicaciones autorizadas para consumir la API:
  - `id`
  - `name` (nombre único de la aplicación)
  - `description`
  - `key_prefix` (prefijo no secreto de 12 caracteres, ej. `ak_live_da36`, solo para identificación visual)
  - `key_hash` (hash **SHA-256** de 64 caracteres; la clave real nunca se guarda en texto plano)
  - `active` (booleano para habilitar o desactivar el acceso)
  - `last_used_at` (fecha de último uso)
  - `created_at` / `updated_at`

---

## 3. Medidas de seguridad implementadas

1. **Almacenamiento seguro por hash**: las llaves se generan con entropía criptográfica (`ak_live_` + `bin2hex(random_bytes(24))`, 192 bits) y solo se almacena su hash `SHA-256` en `api_clients.key_hash`.
2. **Validación en tiempo constante**: el middleware `ValidateApiKey` valida el hash con `hash_equals` para mitigar ataques de temporización (*timing attacks*).
3. **Visualización única**: la API Key en texto plano se muestra **una sola vez** al momento de crear el cliente (mediante seeder o comando Artisan). Ni la base de datos ni `GET /api/me` exponen la clave ni su hash (`$hidden = ['key_hash']`).
4. **Registro básico de uso sin exponer llaves en logs**: cada solicitud registra `last_used_at` y emite un evento `Log::info` / `Log::warning` con `client_id`, `client_name`, `key_prefix`, `method`, `path` e `ip`, evitando siempre escribir la clave completa o su hash en los logs.
5. **HTTPS obligatorio en producción**: el encabezado `X-API-Key` viaja en cada solicitud, por lo que en producción debe transmitirse **exclusivamente sobre HTTPS/TLS**.
6. **Revocación/desactivación inmediata**: desactivar un cliente (`api-client:deactivate` o `POST /api/logout`) bloquea al instante sus futuras solicitudes con `403 Forbidden`.
7. **Rate Limiting por cliente API**: limitador `api-key` (`throttle:api-key`, por defecto `60` peticiones/minuto por cliente, configurable vía `API_KEY_RATE_LIMIT` en `.env`), devolviendo `429 Too Many Requests` en JSON.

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
| `GET` | `/api/health` | Pública | Verificación de disponibilidad sin API Key | `200` |
| `GET` | `/api/me` | `api.key`, `throttle:api-key` | Identidad segura de la aplicación cliente autenticada | `200`, `401`, `403`, `429` |
| `POST` | `/api/logout` | `api.key`, `throttle:api-key` | Revoca/desactiva la API Key actual de la aplicación | `200`, `401`, `403`, `429` |
| `GET` | `/api/materias` | `api.key`, `throttle:api-key` | Lista materias (soporta `?activa=1` y `?buscar=texto`) | `200`, `401`, `403`, `429` |
| `GET` | `/api/materias/{id}` | `api.key`, `throttle:api-key` | Detalle de una materia | `200`, `401`, `403`, `404`, `429` |
| `GET` | `/api/estudiantes` | `api.key`, `throttle:api-key` | Lista de estudiantes | `200`, `401`, `403`, `429` |
| `GET` | `/api/estudiantes/{id}` | `api.key`, `throttle:api-key` | Detalle de estudiante con matrículas y materias | `200`, `401`, `403`, `404`, `429` |
| `POST` | `/api/estudiantes` | `api.key`, `throttle:api-key` | Registra un nuevo estudiante con validación | `201`, `401`, `403`, `422`, `429` |
| `GET` | `/api/matriculas` | `api.key`, `throttle:api-key` | Lista matrículas (soporta `?periodo=` y `?estado=`) | `200`, `401`, `403`, `429` |

> **Nota sobre `/login`:** En el mecanismo de API Key no existe un endpoint `POST /login` de usuario final porque las llaves se aprovisionan previamente de forma administrativa (`api-client:create` o `ApiClientSeeder`) para identificar aplicaciones integradoras.

---

## 7. Pruebas mínimas con `curl`

Reemplaza `<API_KEY_APP_1>`, `<API_KEY_APP_2>` y `<API_KEY_INACTIVA>` por las llaves mostradas al ejecutar `php artisan migrate:fresh --seed`.

```bash
# 1) Ruta publica sin API Key (200 OK)
curl -i -H "Accept: application/json" http://127.0.0.1:8000/api/health

# 2) Sin encabezado X-API-Key (401 Unauthorized)
curl -i -H "Accept: application/json" http://127.0.0.1:8000/api/materias

# 3) API Key invalida (401 Unauthorized)
curl -i -H "Accept: application/json" -H "X-API-Key: ak_live_clave_invalida" http://127.0.0.1:8000/api/materias

# 4) API Key desactivada (403 Forbidden)
curl -i -H "Accept: application/json" -H "X-API-Key: <API_KEY_INACTIVA>" http://127.0.0.1:8000/api/materias

# 5) Consulta valida de materias con App 1 (200 OK)
curl -i -H "Accept: application/json" -H "X-API-Key: <API_KEY_APP_1>" http://127.0.0.1:8000/api/materias

# 6) Identidad de segunda aplicacion con App 2 (200 OK)
curl -i -H "Accept: application/json" -H "X-API-Key: <API_KEY_APP_2>" http://127.0.0.1:8000/api/me

# 7) Crear estudiante valido (201 Created)
curl -i -X POST -H "Accept: application/json" -H "Content-Type: application/json" \
  -H "X-API-Key: <API_KEY_APP_1>" \
  -d '{"identificacion":"EST-2026-150","nombre":"Andres","apellidos":"Gomez Vargas","correo":"andres.gomez@academica.edu","fecha_nacimiento":"2003-05-20","carrera":"Ingenieria de Sistemas","semestre":5}' \
  http://127.0.0.1:8000/api/estudiantes

# 8) Desactivar clave y comprobar revocacion inmediata (403 Forbidden)
php artisan api-client:deactivate 1
curl -i -H "Accept: application/json" -H "X-API-Key: <API_KEY_APP_1>" http://127.0.0.1:8000/api/materias
```

---

## 8. Colección de Postman y Bruno (`API-Key.postman_collection.json` / `bruno/`)

- **Postman:** `postman/API-Key.postman_collection.json` (lista para consolidarse en `Entrega/Postman/API-Key.postman_collection.json`).
- **Bruno:** carpeta `bruno/` lista para abrir directamente con **Open Collection** en Bruno (incluye el entorno `Local` en `bruno/environments/Local.bru`).

Ambas colecciones están organizadas en **5 carpetas**:

1. `01 - Ruta Publica`: `GET /api/health`
2. `02 - Identidad y Credenciales`: `GET /api/me` con Aplicación 1 y con Aplicación 2
3. `03 - Consulta de Materias`: listado con App 1, listado con App 2, detalle por ID y error `404`
4. `04 - Estudiantes y Matriculas`: listado, detalle, creación válida (`201`), validación fallida (`422`) y listado de matrículas
5. `05 - Casos de Error y Revocacion`: sin encabezado (`401`), llave inválida (`401`), llave desactivada (`403`) y revocación mediante `POST /api/logout`

### Variables de colección (sin secretos reales en Git)
- `baseUrl`: `http://127.0.0.1:8000`
- `apiKey`: llave activa de *Portal Estudiantil Web*
- `apiKeyApp2`: llave activa de *Servicio de Horarios*
- `inactiveApiKey`: llave inactiva de *Integracion Legacy Desactivada*

---

## 9. Evidencias de verificación local

Ejecución de pruebas automatizadas (`php artisan test`, PHPUnit 12 / Laravel 13):
- **15 pruebas ejecutadas, 15 aprobadas, 66 aserciones** (`tests/Feature/ApiKeyAuthTest.php`):
  - Ruta pública `/api/health` sin API Key (`200`)
  - Rechazo sin `X-API-Key` (`401 API_KEY_MISSING`)
  - Rechazo con llave inválida (`401 API_KEY_INVALID`)
  - Rechazo con llave desactivada (`403 API_KEY_INACTIVE`)
  - Consulta de `/api/materias` y `/api/materias/{id}` con llave válida (`200`)
  - Prueba con clave perteneciente a una segunda aplicación e identificación diferenciada en `/api/me` (`200`)
  - Verificación de que `/api/me` y los logs de uso nunca exponen ni la llave en texto plano ni su `key_hash`
  - Consulta y registro de `/api/estudiantes`, `/api/estudiantes/{id}`, `/api/matriculas` (`200`, `201`, `404`, `422`)
  - Revocación inmediata vía `php artisan api-client:deactivate` y vía `POST /api/logout` (`403` en solicitudes posteriores)
  - Creación y listado seguro con `api-client:create` y `api-client:list`
