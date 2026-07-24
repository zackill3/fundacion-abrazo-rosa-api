# Fundación Abrazo Rosa API

API REST de la Fundación Abrazo Rosa, construida con Laravel 13, MySQL y
Laravel Sanctum. Está diseñada para ser consumida por el frontend Angular
publicado en Netlify.

## Funcionalidades

- Registro administrativo protegido mediante un código privado.
- Login, logout, consulta y edición del perfil.
- Tokens Sanctum revocables.
- Middleware de autorización para el rol `admin`.
- Administración de múltiples cuentas, activación y cambio seguro de contraseñas.
- Documentos PDF públicos y privados.
- Búsqueda documental por texto, categoría, año y mes del documento.
- Registro de visitas, clics y visualizaciones.
- Resumen de métricas para el dashboard.
- Migración compatible con la tabla `users` creada por el prototipo Node.

## Requisitos

- PHP 8.3 o superior.
- Composer 2.
- MySQL 8.

## Instalación local

```sh
composer install
cp .env.example .env
php artisan key:generate
```

Configura `.env`:

```env
APP_NAME="Fundación Abrazo Rosa API"
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost:8000

FRONTEND_URL=http://localhost:4200
ADMIN_SIGNUP_CODE=un-codigo-privado

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=fundacion_abrazo_rosa
DB_USERNAME=root
DB_PASSWORD=
```

Ejecuta:

```sh
php artisan migrate
php artisan serve
```

La API estará disponible en:

```text
http://localhost:8000/api
```

## Endpoints

### Salud

| Método | Ruta | Acceso |
| --- | --- | --- |
| GET | `/api/health` | Público |

### Autenticación

| Método | Ruta | Acceso |
| --- | --- | --- |
| POST | `/api/auth/register` | Código privado |
| POST | `/api/auth/login` | Público |
| GET | `/api/auth/me` | Administrador |
| PATCH | `/api/auth/me` | Administrador |
| POST | `/api/auth/logout` | Administrador |

El registro recibe:

```json
{
  "name": "Nombre",
  "email": "admin@example.com",
  "password": "contraseña segura",
  "signupCode": "código privado"
}
```

Login y registro responden con:

```json
{
  "token": "sanctum-token",
  "user": {
    "id": 1,
    "name": "Nombre",
    "email": "admin@example.com",
    "role": "admin"
  }
}
```

Las rutas protegidas requieren:

```http
Authorization: Bearer sanctum-token
Accept: application/json
```

### Documentos

| Método | Ruta | Acceso |
| --- | --- | --- |
| GET | `/api/documents` | Público |
| GET | `/api/documents/{id}` | Público si es visible |
| GET | `/api/admin/documents` | Administrador |
| POST | `/api/admin/documents` | Administrador |
| PATCH | `/api/admin/documents/{id}` | Administrador |
| DELETE | `/api/admin/documents/{id}` | Administrador |
| GET | `/api/admin/documents/{id}/download` | Administrador |

Filtros públicos:

```text
/api/documents?search=informe&category=Informe&year=2025&month=12
```

El campo `document_date` representa la fecha real del documento, no la fecha
en que fue cargado.

### Información institucional

| Método | Ruta | Acceso |
| --- | --- | --- |
| GET | `/api/institutional-information` | Público |
| PATCH | `/api/admin/institutional-information` | Administrador |

La actualización recibe la política aprobada y la publica para el frontend:

```json
{
  "data_processing_policy": "Texto aprobado de la política"
}
```

### Usuarios y métricas

| Método | Ruta | Acceso |
| --- | --- | --- |
| GET | `/api/admin/users` | Administrador |
| POST | `/api/admin/users` | Administrador |
| PATCH | `/api/admin/users/{id}` | Administrador |
| DELETE | `/api/admin/users/{id}` | Administrador |
| POST | `/api/analytics/events` | Público |
| GET | `/api/admin/analytics/summary` | Administrador |

La creación de una cuenta recibe `name`, `email`, `password` y
`password_confirmation`. La actualización permite cambiar `name`, `email`,
`is_active` o la contraseña. Cuando se modifica la contraseña o se desactiva
una cuenta, sus tokens Sanctum se revocan.

## Pruebas

```sh
php artisan test
```

La suite cubre registro, código privado, login, autorización, filtros por
fecha documental y métricas.

## Despliegue en Laravel Cloud

Para simplificar el despliegue, crea un repositorio de GitHub independiente,
por ejemplo `fundacion-abrazo-rosa-api`, y sube **el contenido de esta carpeta
`api/` como raíz del nuevo repositorio**.

1. Crea una aplicación desde ese repositorio en Laravel Cloud.
2. Selecciona la región `us-east-2`, igual que la base existente.
3. Adjunta la base MySQL `production` al entorno.
4. Configura PHP 8.4.
5. Define como Deploy Command:

```sh
php artisan migrate --force
```

6. Agrega estas variables:

```env
APP_NAME="Fundación Abrazo Rosa API"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://api.fundacionabrazorosa.org
FRONTEND_URL=https://fundacionabrazorosa.org
ADMIN_SIGNUP_CODE=un-codigo-privado-diferente
FILESYSTEM_DISK=s3
```

Laravel Cloud inyectará las variables `DB_*` cuando la base quede adjunta. No
copies las credenciales de MySQL al frontend ni a Netlify.

Para conservar archivos PDF entre despliegues, conecta Laravel Object Storage
y utiliza `FILESYSTEM_DISK=s3`. El almacenamiento local de la aplicación no es
persistente en Laravel Cloud.

Después del primer despliegue:

1. Prueba `https://dominio-temporal.laravel.cloud/api/health`.
2. Agrega `api.fundacionabrazorosa.org` como dominio personalizado.
3. Crea en Netlify DNS el registro indicado por Laravel Cloud.
4. Actualiza `APP_URL`.
5. Despliega nuevamente.

Cuando la API esté conectada a la base dentro de Laravel Cloud, desactiva el
endpoint público de MySQL.
