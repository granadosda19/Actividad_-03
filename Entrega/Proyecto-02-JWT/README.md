# Proyecto 02 — API académica con JWT

Implementación del Proyecto 02 del taller: API REST académica protegida con JSON Web Tokens usando **Laravel 13** y **`tymon/jwt-auth` 2.3.1**.

## Requisitos

- PHP >= 8.3 (probado con PHP 8.3.30)
- Composer 2
- Extensión `zip` habilitada
- SQLite (o configurar otro driver en `.env`)

## Instalación

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan jwt:secret
php artisan migrate --seed
php artisan serve
```

El comando `jwt:secret` escribe `JWT_SECRET` en `.env`; **no versionar `.env`**.

Usuario de prueba por defecto:

```text
email: admin@academica.test
password: password
```

Se puede cambiar con `SEED_ADMIN_EMAIL` y `SEED_ADMIN_PASSWORD` en `.env` antes de ejecutar `migrate --seed`.

## Flujo JWT

1. `POST /api/login` devuelve `access_token`, `token_type`, `expires_in` y el usuario.
2. Enviar el token en todas las rutas protegidas como `Authorization: Bearer <access_token>`.
3. `POST /api/refresh` emite un token nuevo e invalida el anterior.
4. `POST /api/logout` agrega el token a la lista negra; deja de ser válido de inmediato.

Configuración relevante:

- `JWT_TTL=60` minutos.
- `JWT_REFRESH_TTL=20160` minutos (14 días).
- `JWT_ALGO=HS256`.
- Guard `api` con `driver => jwt` en `config/auth.php`.
- Middleware propio `jwt.verify` en `bootstrap/app.php`.
- Claims generados: `iss`, `iat`, `exp`, `nbf`, `jti`, `sub`, `prv`.

## Endpoints

| Método | Ruta | Autenticación | Descripción |
|---|---|---|---|
| POST | `/api/login` | No | Inicia sesión y devuelve el JWT |
| POST | `/api/refresh` | Sí | Renueva el token |
| POST | `/api/logout` | Sí | Revoca el token actual |
| GET | `/api/me` | Sí | Devuelve el usuario autenticado |
| GET | `/api/estudiantes` | Sí | Lista estudiantes |
| POST | `/api/estudiantes` | Sí | Crea un estudiante |
| GET | `/api/estudiantes/{id}` | Sí | Muestra un estudiante |
| GET | `/api/materias` | Sí | Lista materias |
| GET | `/api/matriculas` | Sí | Lista matrículas con estudiante y materia |

### Errores de autenticación

Todas las respuestas 401 usan el mismo formato e incluyen `WWW-Authenticate: Bearer error="invalid_token"`:

```json
{
  "message": "Token JWT no proporcionado."
}
```

Mensajes posibles: `Token JWT no proporcionado.`, `Token JWT expirado.`, `Token JWT inválido o revocado.`, `No se pudo autenticar con el token JWT.`

## Pruebas

```bash
php artisan test
```

Incluye pruebas feature para:

- login correcto, credenciales inválidas y validación de payload;
- claims obligatorios del JWT (`sub`, `iat`, `exp`, `jti`);
- `/me` con token y sin token;
- token alterado, token con otra firma y token expirado;
- logout con revocación efectiva;
- refresh con token nuevo válido;
- endpoints académicos protegidos, validación, 404 y creación.

## Postman

- Colección: `Entrega/Postman/Proyecto-02-JWT.postman_collection.json`
- Environment: `Entrega/Postman/Proyecto-02-JWT.postman_environment.json`

Importar ambos archivos, seleccionar el environment y ejecutar primero **Login**; la colección guarda automáticamente `access_token`.

## Bruno

- Colección: `Entrega/Bruno/`
- Environment: `Entrega/Bruno/environments/Proyecto-02-JWT.bru`

Abrir la carpeta `Entrega/Bruno/` como colección en Bruno, seleccionar el environment `Proyecto-02-JWT` y ejecutar primero **01 - Login**; el script post-response guarda `accessToken`. Después ejecutar **08 - Refresh** para renovarlo y **09 - Logout** al final porque revoca el token.

## Evidencias

Capturas de salida de comandos y respuestas HTTP en `Entrega/Comparacion/Evidencias/Proyecto-02-JWT/`.
