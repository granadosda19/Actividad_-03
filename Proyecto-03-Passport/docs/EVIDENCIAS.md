# Evidencias - Proyecto 3 Passport

## Configuración realizada

- Laravel Passport instalado y API instalada con `php artisan install:api --passport`.
- `User` implementa `OAuthenticatable` y usa `HasApiTokens`.
- Guard `api` configurado con driver `passport`.
- Scope `estudiantes:read` definido en `AppServiceProvider`.
- Rutas protegidas con `auth:api`; `/api/estudiantes` protegida adicionalmente con `scope:estudiantes:read`.
- Password grant habilitado para pruebas del taller.

## Usuario de prueba

- Nombre: Sujey
- Email: sujey@example.com
- Password: 123

## Cliente OAuth de prueba

- Nombre: Sistema de Biblioteca
- Tipo: Password grant client
- Se crea con: `php artisan passport:client --password --name="Sistema de Biblioteca" --provider=users`

## Pruebas realizadas (local)

- `POST /oauth/token` con credenciales válidas: **200** con `access_token`, `refresh_token`, `expires_in`.
- `GET /api/me` con token válido: **200** con identidad y scopes.
- `GET /api/estudiantes` sin token: **401**.
- `GET /api/estudiantes` con token inválido: **401** (verificar en Postman).
- `GET /api/estudiantes` con token y scope `estudiantes:read`: **200**.
- `POST /api/logout`: revoca token; reutilización debe responder **401**.
- Scope insuficiente: solicitar token sin scope requerido o usar cliente sin scope; esperar **403** en ruta con `scope:estudiantes:read`.

## Notas

- El entorno local usa PHP 8.2.12, por eso se instaló Laravel 12 en vez de Laravel 13.
- No incluir `client_secret` real ni `.env` en la entrega.
