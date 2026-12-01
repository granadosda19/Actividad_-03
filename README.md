# Proyecto 1: API Académica con Laravel Sanctum (`api-academica-sanctum`)

**Curso:** Tecnologías y Sistemas Web III (ITI-621)  
**Unidad:** V. Seguridad y control en los servicios web  
**Mecanismo de autenticación:** Tokens personales con Laravel Sanctum  
**Framework:** Laravel 13 (PHP 8.3+)

---

## 1. Descripción

API REST de gestión académica que expone información de **usuarios**, **estudiantes**, **materias** y **matrículas**, protegida mediante tokens personales emitidos por **Laravel Sanctum** usando el guard `auth:sanctum`.

---

## 2. Requisitos previos

- PHP >= 8.3
- Composer >= 2.x
- SQLite (configuración por defecto) o MySQL/PostgreSQL
- Postman o Bruno para pruebas manuales

---

## 3. Instalación y ejecución

```bash
# 1. Instalar dependencias PHP
composer install

# 2. Copiar archivo de variables de entorno y generar APP_KEY
cp .env.example .env
php artisan key:generate

# 3. Crear archivo SQLite (si usa sqlite) y ejecutar migraciones + seeders
touch database/database.sqlite
php artisan migrate --seed

# 4. Iniciar servidor de desarrollo
php artisan serve
```

La API quedará disponible en `http://localhost:8000/api`.

### Usuarios de prueba generados por el seeder

Consulte [`database/seeders/DatabaseSeeder.php`](database/seeders/DatabaseSeeder.php) para revisar los registros iniciales de usuarios, estudiantes, materias y matrículas.

---

## 4. Funcionamiento de Laravel Sanctum en este proyecto

1. **Configuración:**
   - Paquete `laravel/sanctum` instalado mediante `php artisan install:api`.
   - El modelo `App\Models\User` incorpora el trait `Laravel\Sanctum\HasApiTokens`.
   - `bootstrap/app.php` registra `routes/api.php` bajo el prefijo `/api` y fuerza respuestas JSON para rutas `api/*`.
   - La expiración de tokens es configurable mediante la variable de entorno `SANCTUM_EXPIRATION` en minutos (`config/sanctum.php`). Si se deja vacía (`null`), los tokens no expiran automáticamente hasta ser revocados.
2. **Generación del token:**
   - En `POST /api/login`, `AuthController::login` valida correo y contraseña y verifica el hash con `Hash::check()`.
   - Si las credenciales son válidas, llama a `$user->createToken($tokenName)->plainTextToken`.
   - Sanctum devuelve el token completo una única vez (`{id}|{texto_aleatorio}`) y almacena su **hash SHA-256** en la tabla `personal_access_tokens` (nunca en texto plano).
3. **Uso del token:**
   - El cliente envía el encabezado HTTP:
     ```http
     Authorization: Bearer <token>
     Accept: application/json
     ```
   - El middleware `auth:sanctum` valida el token contra `personal_access_tokens`, verifica su expiración (si aplica) y resuelve al usuario autenticado.
4. **Revocación del token:**
   - En `POST /api/logout`, `AuthController::logout` ejecuta `$request->user()->currentAccessToken()->delete()`.
   - Esto revoca **únicamente el token usado en esa solicitud**, manteniendo activos otros tokens personales que el mismo usuario haya emitido para otros dispositivos o sesiones.

---

## 5. Endpoints disponibles

| Método | Ruta | Descripción | Autenticación | Código exitoso |
| :--- | :--- | :--- | :--- | :--- |
| `POST` | `/api/login` | Autenticar usuario y emitir token personal | Pública | `200 OK` |
| `POST` | `/api/logout` | Revocar únicamente el token actual | `auth:sanctum` | `200 OK` |
| `GET` | `/api/me` | Consultar datos del usuario autenticado | `auth:sanctum` | `200 OK` |
| `GET` | `/api/estudiantes` | Listar estudiantes | `auth:sanctum` | `200 OK` |
| `GET` | `/api/estudiantes/{id}` | Consultar un estudiante y sus matrículas | `auth:sanctum` | `200 OK` |
| `POST` | `/api/estudiantes` | Registrar un nuevo estudiante | `auth:sanctum` | `201 Created` |
| `GET` | `/api/materias` | Listar materias | `auth:sanctum` | `200 OK` |
| `GET` | `/api/matriculas` | Listar matrículas con estudiante y materia | `auth:sanctum` | `200 OK` |

### Códigos de estado HTTP manejados

- `200 OK`: Consulta o cierre de sesión exitoso.
- `201 Created`: Estudiante registrado correctamente.
- `401 Unauthorized`: Credenciales incorrectas, token ausente, token inválido o token revocado.
- `404 Not Found`: Recurso solicitado inexistente (ej. `/api/estudiantes/999`).
- `422 Unprocessable Content`: Error de validación en los campos enviados.

---

## 6. Pruebas con Bruno y Postman

### Bruno (colección nativa)

Abra la carpeta [`bruno/`](bruno/) directamente desde **Bruno** (*Open Collection*):

1. Seleccione el entorno **Local** ([`bruno/environments/Local.bru`](bruno/environments/Local.bru)).
2. Ingrese la contraseña de prueba en la variable secreta `user_password` (Bruno la guarda localmente cifrada fuera de Git).
3. Ejecute las solicitudes en orden desde `01-Autenticacion` hasta `03-Seguridad-y-Revocacion`.

### Postman

Importe los archivos ubicados en la carpeta [`postman/`](postman/):

- [`postman/Sanctum.postman_collection.json`](postman/Sanctum.postman_collection.json)
- [`postman/Sanctum.postman_environment.json`](postman/Sanctum.postman_environment.json)

Antes de ejecutar la colección en Postman:
1. Seleccione el entorno **Proyecto 1 - Sanctum (Local)**.
2. Asigne la contraseña de prueba en la variable de entorno `user_password` (no se almacena en el repositorio).
3. Ejecute las solicitudes en orden desde la carpeta **01 - Autenticación** hasta **03 - Seguridad y Revocación**. El script de prueba de Postman guardará automáticamente `token` y `secondary_token`.

> **Nota de seguridad (HTTPS):** En desarrollo local se utiliza `http://localhost:8000`, pero en cualquier entorno compartido o de producción las credenciales y tokens `Bearer` deben transmitirse exclusivamente sobre **HTTPS**.

---

## 7. Pruebas automatizadas (PHPUnit)

```bash
php artisan test --compact
```
