# Proyecto 3: API Académica con OAuth 2.0 (Laravel Passport)

API REST en Laravel 12 + Passport para autenticación/autorización OAuth 2.0.

> Nota: se solicitó Laravel 13, pero el entorno actual tiene PHP 8.2.12. Laravel 13 requiere PHP ^8.3, por lo que se usó Laravel 12 (compatible con Passport y con los requerimientos funcionales del proyecto).

## Requerimientos cubiertos

- Proyecto independiente: `api-academica-passport`
- Passport instalado y configurado (`install:api --passport`)
- Guard API: `passport`
- Modelo `User` con `HasApiTokens` y `OAuthenticatable`
- Rutas protegidas con `auth:api` y `scope:estudiantes:read`
- Scope definido: `estudiantes:read`
- Endpoint `/api/me` para identidad del token
- Revocación de token: `POST /api/logout`
- Datos de prueba con seeder (usuario Sujey)

## Flujo OAuth 2.0 seleccionado

Se implementó **Password Grant** para pruebas controladas del taller, usando usuario + contraseña del propietario del recurso y un cliente OAuth confidencial.

**Justificación:** permite demostrar claramente obtención de access token, uso de Bearer token, scopes y revocación en Postman. En producción se preferiría Authorization Code + PKCE para clientes públicos; Password Grant se usa solo en escenarios legacy/de confianza alta.

### Roles OAuth en el escenario

- **Propietario del recurso:** usuario autenticado (ej. Sujey), dueño de sus datos.
- **Cliente OAuth:** `Sistema de Biblioteca` (cliente registrado en Passport).
- **Servidor de autorización:** este proyecto Laravel/Passport (`/oauth/token`).
- **Token de acceso:** credencial temporal Bearer que autoriza acceso a la API según scopes.
- **Scope `estudiantes:read`:** permiso para consultar endpoints de estudiantes.
- **Protección del recurso:** middleware `auth:api` valida token; `scope:estudiantes:read` valida permiso.

## Instalación

```bash
composer install
cp .env.example .env
php artisan key:generate
```

Configura DB en `.env` (por defecto SQLite). Luego:

```bash
php artisan migrate --force
php artisan db:seed --force
php artisan passport:keys --force
php artisan passport:client --password --name="Sistema de Biblioteca" --provider=users
php artisan serve
```

Guarda el `client_id` y `client_secret` generados.

## Usuario de prueba

- Email: `sujey@example.com`
- Password: `123`

## Obtener token (Password Grant)

`POST /oauth/token`

Body `x-www-form-urlencoded`:

- `grant_type`: `password`
- `client_id`: `<CLIENT_ID>`
- `client_secret`: `<CLIENT_SECRET>`
- `username`: `sujey@example.com`
- `password`: `123`
- `scope`: `estudiantes:read`

Respuesta incluye `access_token`, `token_type`, `expires_in`, `refresh_token`.

## Uso del token

Enviar header:

```http
Authorization: Bearer <access_token>
Accept: application/json
```

## Endpoints

| Método | Ruta | Acceso | Descripción |
|---|---|---|---|
| POST | `/oauth/token` | Público (cliente OAuth) | Obtener token OAuth 2.0 |
| GET | `/api/me` | auth:api | Identidad y scopes del token |
| POST | `/api/logout` | auth:api | Revoca token actual |
| GET | `/api/estudiantes` | scope:estudiantes:read | Lista estudiantes |
| GET | `/api/estudiantes/{id}` | scope:estudiantes:read | Consulta estudiante |
| POST | `/api/estudiantes` | auth:api | Registra estudiante |
| GET | `/api/materias` | auth:api | Lista materias |
| GET | `/api/matriculas` | auth:api | Lista matrículas |

## Pruebas mínimas (Postman)

1. **Obtener token**: POST `/oauth/token` con credenciales válidas. Esperado: 200 + `access_token`.
2. **Recurso protegido**: GET `/api/estudiantes` con Bearer token. Esperado: 200.
3. **Sin token**: GET `/api/estudiantes` sin Authorization. Esperado: 401.
4. **Token inválido**: Bearer alterado. Esperado: 401.
5. **Scope insuficiente**: solicitar token sin `estudiantes:read` o con scope distinto (si se configura otro cliente/scope). Esperado: 403 en `/api/estudiantes`.
6. **Scope correcto**: token con `estudiantes:read`. Esperado: 200.
7. **Revocación**: POST `/api/logout`, luego reutilizar token. Esperado: 401.
8. **Expiración**: tokens configurados a 2 horas; para prueba, reducir `tokensExpireIn` temporalmente o esperar expiración.

## Revocación / ciclo de vida

- Access token expira en 2 horas (`Passport::tokensExpireIn`).
- Refresh token expira en 15 días (`Passport::refreshTokensExpireIn`).
- Logout revoca el token actual (`$token->revoke()`).
- Tokens revocados/expirados no deben acceder a recursos protegidos.

## Seguridad

- No exponer `client_secret`, `.env`, ni claves privadas.
- Usar HTTPS en entornos reales.
- Contraseñas hasheadas por Laravel.
- No registrar `Authorization` en logs.
- No incluir secretos reales en colección Postman entregada.
