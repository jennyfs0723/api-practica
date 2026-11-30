# API Tienda — Backend Web y API RESTful (Laravel)

Aplicación web y backend API RESTful desarrollado en **Laravel** con autenticación web mediante **Laravel Breeze**, autenticación API por tokens con **Laravel Sanctum**, documentación automática OpenAPI con **Dedoc Scramble** y monitoreo en producción con **Sentry** y **Better Stack**.

---

## API

### URLs en Producción y Local

* **URL Base Producción:** `https://api-practica-production-298b2712.up.railway.app/api/v1`
* **URL Base Local:** `http://api-practica.test/api/v1` (o `http://127.0.0.1:8000/api/v1`)
* **Documentación Interactiva (Scramble):** `https://api-practica-production-298b2712.up.railway.app/docs/api`

---

### Autenticación por Token (Laravel Sanctum)

La API utiliza **Bearer Tokens** generados con Laravel Sanctum sobre la misma tabla de usuarios del sistema web, con expiración configurada en `config/sanctum.php` y limpieza automática de tokens vencidos mediante `sanctum:prune-expired`.

#### 1. Obtener el token (`POST /api/v1/login`)
Envía una petición `POST` a `/api/v1/login` con el encabezado `Accept: application/json` y el cuerpo en JSON:

```json
{
  "email": "usuario@ejemplo.com",
  "password": "tu_password",
  "device_name": "Bruno Prod"
}
```

**Respuesta exitosa (`200 OK`):**
```json
{
  "token": "1|xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx",
  "token_type": "Bearer",
  "user": {
    "id": 1,
    "name": "Usuario Prueba",
    "email": "usuario@ejemplo.com",
    "role": "admin"
  }
}
```

#### 2. Usar el token en rutas protegidas
Todas las rutas (excepto `/api/v1/login`) están protegidas con el middleware `auth:sanctum`. Incluye el token en los encabezados de cada petición:

```http
Accept: application/json
Authorization: Bearer <tu_token_aqui>
```

#### 3. Cerrar sesión y revocar token (`POST /api/v1/logout`)
Envía una petición `POST` a `/api/v1/logout` con el encabezado `Authorization: Bearer <tu_token>` para revocar el token activo.

---

### Listado de Endpoints (`/api/v1`)

#### Autenticación y Usuario
| Método | Endpoint | Descripción | Autenticación / Rol |
| :--- | :--- | :--- | :--- |
| `POST` | `/api/v1/login` | Inicia sesión y genera un token de acceso (límite: 5 req/min). | Pública |
| `GET` | `/api/v1/me` | Retorna los datos y el rol del usuario autenticado. | Bearer Token |
| `POST` | `/api/v1/logout` | Revoca el token de acceso actual. | Bearer Token |

#### Dashboard e Indicadores
| Método | Endpoint | Descripción | Autenticación / Rol |
| :--- | :--- | :--- | :--- |
| `GET` | `/api/v1/dashboard` | Resumen con los indicadores clave (KPIs) del sistema para la app móvil. | Bearer Token |

#### Prendas (Entidad Principal — CRUD Completo, Paginación y Filtros)
| Método | Endpoint | Descripción | Autenticación / Rol |
| :--- | :--- | :--- | :--- |
| `GET` | `/api/v1/prendas` | Lista prendas paginadas con filtros por parámetros de consulta (`search`, `categoria`, `estado`, etc.). | Bearer Token |
| `GET` | `/api/v1/prendas/{id}` | Muestra el detalle de una prenda específica mediante API Resource. | Bearer Token |
| `POST` | `/api/v1/prendas` | Crea una nueva prenda validada con `StorePrendaRequest`. | Bearer Token (según Policy) |
| `PUT` | `/api/v1/prendas/{id}` | Actualiza una prenda existente validada con `UpdatePrendaRequest`. | Bearer Token (según Policy) |
| `DELETE` | `/api/v1/prendas/{id}` | Elimina una prenda del sistema. | Bearer Token (según Policy) |

#### Variantes (Entidad Asociada — CRUD Completo y Filtros)
| Método | Endpoint | Descripción | Autenticación / Rol |
| :--- | :--- | :--- | :--- |
| `GET` | `/api/v1/variantes` | Lista variantes paginadas con filtros (`talla`, `color`, `prenda_id`, etc.). | Bearer Token |
| `GET` | `/api/v1/variantes/{id}` | Muestra el detalle de una variante específica. | Bearer Token |
| `POST` | `/api/v1/variantes` | Registra una nueva variante validada con `StoreVarianteRequest`. | Bearer Token (según Policy) |
| `PUT` | `/api/v1/variantes/{id}` | Actualiza una variante existente validada con `UpdateVarianteRequest`. | Bearer Token (según Policy) |
| `DELETE` | `/api/v1/variantes/{id}` | Elimina una variante. | Bearer Token (según Policy) |

#### Servicios Externos Integrados
| Método | Endpoint | Descripción | Autenticación / Rol |
| :--- | :--- | :--- | :--- |
| `GET` | `/api/v1/departamentos` | Consulta los departamentos de Colombia consumidos desde API Colombia (con caché). | Bearer Token |
| `GET` | `/api/v1/clima` | Consulta el pronóstico del clima por `latitud` y `longitud` desde Open-Meteo (con caché). | Bearer Token |

---

### APIs Públicas Utilizadas

El proyecto explora y consume servicios externos sin exponer llaves ni consumirlos directamente desde el cliente móvil:

1. **API Colombia (`https://api-colombia.com/api/v1`)**
   * **Uso:** Obtención de departamentos, ciudades y regiones de Colombia para agregar la información geográfica del sistema.
   * **Endpoints consumidos:** `/Department`, `/City`, `/Region`.
   * **Integración en Laravel:** Consumida mediante `Illuminate\Support\Facades\Http` con `timeout`, reintentos (`retry`), almacenamiento en caché (`Cache::remember`) y manejo controlado de excepciones con registro en Sentry/Better Stack.

2. **Open-Meteo (`https://api.open-meteo.com/v1`)**
   * **Uso:** Consulta del clima actual y pronóstico según coordenadas geográficas (`latitude`, `longitude`).
   * **Endpoint consumido:** `/forecast`.
   * **Integración en Laravel:** Consumida desde el backend mediante el cliente HTTP de Laravel con caché temporal, tolerancia a fallos y respuesta JSON estandarizada.

---

### Seguridad, Códigos HTTP y Pruebas

* **Códigos de estado estandarizados (JSON):**
  * `200` / `201`: Operación exitosa.
  * `401`: No autenticado (sin token o token inválido/expirado).
  * `403`: Prohibido (el rol del usuario no tiene permisos según la Policy).
  * `404`: Recurso no encontrado.
  * `422`: Error de validación en los datos enviados o credenciales incorrectas.
  * `429`: Límite de peticiones excedido (`RateLimiter`: 60 req/min general, 5 req/min en `/login`).
* **Colección de pruebas (Bruno):** Ubicada en la carpeta `/bruno` del repositorio, con entornos `Local` y `Produccion`, carpeta `apis-publicas` y variable `{{api_token}}` sin credenciales reales expuestas.
