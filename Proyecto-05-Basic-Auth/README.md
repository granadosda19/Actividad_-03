# Proyecto 5: API REST Académica con HTTP Basic Authentication (`api-academica-basic`)

**Curso:** Tecnologías y Sistemas Web III (ITI-621)  
**Unidad:** V. Seguridad y control en los servicios web  
**Framework:** Laravel 13 (PHP 8.3+)  
**Mecanismo de autenticación:** HTTP Basic Authentication (RFC 7617 / RFC 9110)

---

## 1. Descripción del proyecto

`api-academica-basic` es una API REST independiente para la gestión académica (usuarios, estudiantes, materias y matrículas) protegida mediante **HTTP Basic Authentication** sin estado (*stateless*).

En cada solicitud a un recurso protegido, el cliente envía las credenciales del usuario (`correo` o `nombre de usuario` y `contraseña`) codificadas en Base64 dentro del encabezado HTTP `Authorization`. El servidor decodifica el encabezado mediante el middleware propio `HttpBasicAuthMiddleware`, busca al usuario en la tabla `users` de Laravel y verifica la contraseña contra su hash almacenado con `Hash::check()`.

---

## 2. Estructura relevante

```text
Proyecto-05-Basic-Auth/
├── app/
│   ├── Http/
│   │   ├── Controllers/Api/
│   │   │   ├── AuthController.php
│   │   │   ├── EstudianteController.php
│   │   │   ├── MateriaController.php
│   │   │   └── MatriculaController.php
│   │   ├── Middleware/
│   │   │   └── HttpBasicAuthMiddleware.php
│   │   └── Requests/
│   │       └── StoreEstudianteRequest.php
│   └── Models/
│       ├── User.php
│       ├── Estudiante.php
│       ├── Materia.php
│       └── Matricula.php
├── bootstrap/app.php
├── database/
│   ├── factories/
│   ├── migrations/
│   └── seeders/
│       ├── AcademicaSeeder.php
│       └── DatabaseSeeder.php
├── routes/api.php
└── tests/Feature/HttpBasicAuthApiTest.php
```

---

## 3. Cómo funciona el encabezado HTTP Basic

De acuerdo con el estándar RFC 7617:

1. El cliente concatena el identificador (correo electrónico o nombre de usuario) y la contraseña separados por dos puntos:
   ```text
   admin@academica.test:Academica2026!
   ```
2. Codifica esa cadena en Base64 y la envía en el encabezado `Authorization`:
   ```http
   Authorization: Basic YWRtaW5AYWNhZGVtaWNhLnRlc3Q6QWNhZGVtaWNhMjAyNiE=
   ```
3. El middleware [`HttpBasicAuthMiddleware`](app/Http/Middleware/HttpBasicAuthMiddleware.php):
   - Verifica la presencia del encabezado `Authorization` y que utilice el esquema `Basic`.
   - Decodifica estrictamente la cadena Base64 (`base64_decode(..., true)`) y separa `identificador:contraseña` con límite `2` (permitiendo que la contraseña contenga `:`).
   - Rechaza encabezados ausentes o credenciales incorrectas con **`401 Unauthorized`** e incluye el desafío obligatorio:
     ```http
     WWW-Authenticate: Basic realm="API Academica", charset="UTF-8"
     ```
   - Rechaza encabezados `Basic` sintácticamente mal formados (Base64 inválido, sin separador `:`, usuario o contraseña vacíos) con **`400 Bad Request`**.
   - Verifica la contraseña con `Hash::check()` contra el hash almacenado en la tabla `users`.

---

## 4. Endpoints disponibles

Prefijo base: `/api`

| Método | Ruta | Descripción | Autenticación | Códigos HTTP |
| :--- | :--- | :--- | :--- | :--- |
| `GET` | `/api/status` | Estado del servicio | Pública | `200` |
| `GET` | `/api/me` | Identidad del usuario autenticado | HTTP Basic (`auth.basic.api`) | `200`, `400`, `401` |
| `GET` | `/api/estudiantes` | Listar estudiantes | HTTP Basic (`auth.basic.api`) | `200`, `400`, `401` |
| `GET` | `/api/estudiantes/{id}` | Consultar estudiante y sus matrículas | HTTP Basic (`auth.basic.api`) | `200`, `400`, `401`, `404` |
| `POST` | `/api/estudiantes` | Registrar un nuevo estudiante | HTTP Basic (`auth.basic.api`) | `201`, `400`, `401`, `422` |
| `GET` | `/api/materias` | Listar materias | HTTP Basic (`auth.basic.api`) | `200`, `400`, `401` |
| `GET` | `/api/matriculas` | Listar matrículas con estudiante y materia | HTTP Basic (`auth.basic.api`) | `200`, `400`, `401` |

> **Nota sobre `/login` y `/logout`:** En HTTP Basic Authentication no se emite ni se revoca un token de sesión independiente. Las credenciales se envían en cada solicitud HTTP, por lo que no existe un endpoint `/login` que devuelva token ni un `/logout` para revocar tokens en el servidor; `GET /api/me` permite verificar las credenciales enviadas y consultar al usuario autenticado.

---

## 5. Instalación, configuración y ejecución

### Requisitos
- PHP `>= 8.3` (con extensiones `pdo_sqlite` / `pdo_mysql`, `openssl`, `mbstring`, `zip`)
- Composer `>= 2.x`

### Pasos

1. Ingresar al directorio del proyecto:
   ```bash
   cd Proyecto-05-Basic-Auth
   ```
2. Instalar dependencias PHP:
   ```bash
   composer install
   ```
3. Copiar el archivo de entorno y generar la clave de aplicación:
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
4. Configurar en `.env` la base de datos (por defecto SQLite en `database/database.sqlite`) y una contraseña ficticia de pruebas para los seeders:
   ```env
   DB_CONNECTION=sqlite
   SEED_DEMO_PASSWORD=Academica2026!
   ```
5. Ejecutar migraciones y seeders de prueba:
   ```bash
   php artisan migrate --seed
   ```
   Esto crea dos usuarios ficticios (`admin@academica.test` / `admin.academico` y `docente@academica.test` / `docente.consulta`), 4 estudiantes, 4 materias y 6 matrículas.
6. Iniciar el servidor de desarrollo:
   ```bash
   php artisan serve
   ```
7. Ejecutar la suite de pruebas automatizadas:
   ```bash
   php artisan test
   ```

---

## 6. Pruebas rápidas con `curl`

> En producción utilice **siempre `https://`**.

- **Consultar `/api/me` con credenciales válidas (`200 OK`):**
  ```bash
  curl -i -u "admin@academica.test:Academica2026!" http://127.0.0.1:8000/api/me
  ```
- **Consultar `/api/estudiantes` sin encabezado `Authorization` (`401 Unauthorized` + `WWW-Authenticate`):**
  ```bash
  curl -i http://127.0.0.1:8000/api/estudiantes
  ```
- **Consultar `/api/estudiantes` con contraseña incorrecta (`401 Unauthorized`):**
  ```bash
  curl -i -u "admin@academica.test:ClaveMala" http://127.0.0.1:8000/api/estudiantes
  ```
- **Enviar encabezado `Authorization` mal formado (`400 Bad Request`):**
  ```bash
  curl -i -H "Authorization: Basic !!!invalido!!!" http://127.0.0.1:8000/api/estudiantes
  ```
- **Registrar estudiante (`201 Created`):**
  ```bash
  curl -i -X POST http://127.0.0.1:8000/api/estudiantes \
    -u "admin@academica.test:Academica2026!" \
    -H "Content-Type: application/json" \
    -H "Accept: application/json" \
    -d '{"nombre":"Lucia","apellidos":"Fernandez","correo":"lucia@universidad.test","identificacion":"119990011","fecha_nacimiento":"2003-07-14"}'
  ```

---

## 7. Limitaciones y consideraciones de seguridad

1. **Base64 no es cifrado:** HTTP Basic únicamente codifica `usuario:contraseña` en Base64 para compatibilidad de transporte HTTP; cualquier observador en la red puede revertir la cadena trivialmente.
2. **HTTPS obligatorio:** Nunca debe utilizarse HTTP Basic sobre conexiones HTTP sin cifrar (TLS/HTTPS). El cifrado de transporte es el único mecanismo que protege la confidencialidad de las credenciales en tránsito.
3. **Exposición continua de credenciales:** Como no genera un token temporal ni una sesión independiente, la contraseña real del usuario viaja en **todas** las solicitudes protegidas.
4. **Sin revocación granular ni expiración automática:** Para revocar el acceso de un cliente es necesario cambiar o desactivar la contraseña del usuario en la base de datos. Tampoco soporta scopes ni permisos delegados por aplicación.
5. **Buenas prácticas aplicadas en este proyecto:**
   - Contraseñas almacenadas exclusivamente mediante hashing (`password => 'hashed'` / `Hash::make()`), nunca en texto plano.
   - Atributos sensibles (`password`, `remember_token`) ocultos en las respuestas JSON mediante `#[Hidden]`.
   - No se registran encabezados `Authorization` en archivos de log ni se aceptan credenciales en la URL.
   - En Postman y Bruno, las credenciales de prueba se parametrizan mediante variables de entorno (`basic_username`/`basic_password` y `basicUsername`/`basicPassword`).

---

## 8. Colecciones de pruebas (Bruno y Postman)

- **Bruno:** carpeta [`../Bruno`](../Bruno) con `bruno.json`, el entorno `Local` (`../Bruno/environments/Local.bru`) y las 11 peticiones `.bru` con pruebas automáticas (`tests { ... }`). Al abrirla en Bruno, seleccione el entorno **Local** y asigne el valor de prueba en la variable secreta `basicPassword` (por ejemplo, el configurado en `SEED_DEMO_PASSWORD`).
- **Postman:** archivo [`../Postman/Basic-Auth.postman_collection.json`](../Postman/Basic-Auth.postman_collection.json) con variables de colección (`base_url`, `basic_username`, `basic_password`).
