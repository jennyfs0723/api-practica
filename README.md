# API Práctica — Backend Tienda de Prendas (Laravel + Sanctum)

Aplicación backend en Laravel 13 que expone una API RESTful versionada (`/api/v1`) para la gestión de prendas, variantes de inventario, resumen de indicadores e integración con servicios externos, documentada con **Scramble** y monitoreada con **Sentry** y **Better Stack**.

---

## API

### URL base y documentación
- **Local (Laravel Herd):** `http://api-practica.test/api/v1`
- **Producción (Railway):** `https://api-practica-production-298b2712.up.railway.app/api/v1`
- **Documentación OpenAPI (Scramble):** `https://api-practica-production-298b2712.up.railway.app/docs/api#/`

### Autenticación por token (Laravel Sanctum)
La API utiliza tokens personales Bearer emitidos por Laravel Sanctum con expiración configurada a **1440 minutos (24 horas)** en `config/sanctum.php` y limpieza diaria automática mediante `sanctum:prune-expired --hours=24` en `routes/console.php`.

1. **Obtener token:** enviar `POST /api/v1/login` con JSON:
   ```json
   {
     "email": "admin@tienda.test",
     "password": "Admin1234*",
     "device_name": "Bruno"
   }
   ```
   Si las credenciales son incorrectas responde `422 Unprocessable Content`.
2. **Usar el token:** incluir en cada petición protegida los encabezados:
   ```http
   Accept: application/json
   Authorization: Bearer <TOKEN>
   ```
3. **Revocar el token:** enviar `POST /api/v1/logout` con el token activo.

### Roles y usuarios de prueba (`DatabaseSeeder`)
Las policies (`PrendaPolicy` y `VariantePolicy`) restringen la creación, actualización y eliminación al rol `admin`. Un usuario con rol `user` puede consultar recursos y recibirá `403 Forbidden` al intentar modificarlos.

| Rol | Correo | Contraseña | Permisos en API |
|---|---|---|---|
| `admin` | `admin@tienda.test` | `Admin1234*` | Lectura y escritura completa (CRUD) |
| `user` | `cliente@tienda.test` | `Cliente1234*` | Solo lectura (`GET`), resumen y sesión |

### Listado de endpoints (`/api/v1`)

| Método | Ruta | Auth / Rol | Descripción |
|---|---|---|---|
| `POST` | `/api/v1/login` | Pública (`throttle:login`, 5 req/min) | Inicia sesión y emite token Bearer |
| `POST` | `/api/v1/logout` | Token Sanctum | Revoca el token actual |
| `GET` | `/api/v1/me` | Token Sanctum | Devuelve el usuario autenticado y su rol |
| `GET` | `/api/v1/resumen` | Token Sanctum | Indicadores clave para el dashboard móvil |
| `GET` | `/api/v1/departamentos` | Token Sanctum | Departamentos de Colombia desde API externa |
| `GET` | `/api/v1/clima` | Token Sanctum | Clima actual por `latitud` y `longitud` |
| `GET` | `/api/v1/prendas` | Token Sanctum | Listado paginado con filtros (`marca`, `tipo`, `buscar`, `precio_min`, `precio_max`, `per_page`) |
| `POST` | `/api/v1/prendas` | Token Sanctum (`admin`) | Crea una prenda |
| `GET` | `/api/v1/prendas/{prenda}` | Token Sanctum | Muestra una prenda con sus variantes |
| `PUT/PATCH` | `/api/v1/prendas/{prenda}` | Token Sanctum (`admin`) | Actualiza una prenda |
| `DELETE` | `/api/v1/prendas/{prenda}` | Token Sanctum (`admin`) | Elimina una prenda |
| `GET` | `/api/v1/variantes` | Token Sanctum | Listado paginado con filtros (`talla`, `color`, `prenda_id`, `disponible`, `per_page`) |
| `POST` | `/api/v1/variantes` | Token Sanctum (`admin`) | Crea una variante |
| `GET` | `/api/v1/variantes/{variante}` | Token Sanctum | Muestra una variante |
| `GET` | `/api/v1/variantes/{variante}/disponibilidad` | Token Sanctum | Consulta disponibilidad de stock de la variante |
| `PUT/PATCH` | `/api/v1/variantes/{variante}` | Token Sanctum (`admin`) | Actualiza una variante |
| `DELETE` | `/api/v1/variantes/{variante}` | Token Sanctum (`admin`) | Elimina una variante |

### APIs públicas utilizadas
Los clientes móviles no consumen servicios externos directamente; todo pasa por el backend con `Http` (`timeout(5)`, `retry(2, 200)`), caché (`Cache::remember`) y registro controlado de errores en Sentry y Better Stack (`503` si el proveedor falla):

1. **API Colombia** (`https://api-colombia.com/api/v1/Department`)
   - **Servicio:** `App\Services\ApiColombiaService`
   - **Endpoint propio:** `GET /api/v1/departamentos`
   - **Uso:** Listado de departamentos de Colombia con caché de 12 horas.
2. **Open-Meteo** (`https://api.open-meteo.com/v1/forecast`)
   - **Servicio:** `App\Services\OpenMeteoService`
   - **Endpoint propio:** `GET /api/v1/clima?latitud=...&longitud=...`
   - **Uso:** Clima actual por coordenadas con caché de 15 minutos.

### Pruebas en Bruno y pruebas automatizadas
- La colección de pruebas está en `bruno/` (incluye la carpeta `apis-publicas/`, `auth/`, `general/`, `prendas/`, `variantes/` y los entornos `Local` y `Produccion` sin tokens guardados).
- Para ejecutar las pruebas automatizadas con Pest:
  ```bash
  php artisan test
  ```
