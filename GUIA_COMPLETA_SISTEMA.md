# Guía Completa del Sistema NóminaPay: Arquitectura, Health Status Dashboard, Versionado v2.0 y Resiliencia

Este documento explica el funcionamiento integral de **NóminaPay**, cubriendo:
1. **El sistema principal de Nóminas (PHP + MySQL + SPA JS)**
2. **El Microservicio Independiente de Health Status Dashboard (Node.js en puerto `3001`)**
3. **El Versionado de Servicios (`v1.0` vs `v2.0`)**
4. **El Mecanismo de Resiliencia y Manejo de Errores (Timeout, Retry y Fallback)**

---

## 1. Arquitectura General del Sistema NóminaPay

**NóminaPay** es una aplicación web modular construida con **PHP 8+**, **MySQL/MariaDB** (conexión PDO en `config/database.php`) y una interfaz SPA en **Bootstrap 5 + Vanilla JavaScript** (`index.php` y `js/app.js`).

### Roles de Usuario (RBAC)
El acceso a las vistas y endpoints está controlado por sesión (`api/auth.php`):
- **ADMIN (`admin@nominas.com`)**: Acceso total a todos los módulos, incluyendo **Auditoría & Reglas** y el **Health Status Dashboard**.
- **RH (`rh@nominas.com`)**: Gestión de personal, incidencias, cálculo de nómina, facturación, dispersión y notificaciones.
- **AUDITOR (`auditor@nominas.com`)**: Consulta de cálculos, facturación, dispersión, auditoría y GraphQL.
- **EMPLEADO (`empleado@nominas.com`)**: Portal de autoconsulta (recibos CFDI, checador GPS, clima y NóminaCoins).

### Servicios y Módulos Principales (`api/`)
| Módulo | Archivo | Función |
| :--- | :--- | :--- |
| Autenticación | `api/auth.php` | Inicio/cierre de sesión y control de roles (RBAC). |
| HR Core | `api/empleados.php` | Catálogo de empleados, expedientes y constancias laborales. |
| Asistencias | `api/incidencias.php` | Checador GPS, vacaciones, permisos e incapacidades. |
| Motor Fiscal | `api/calculo.php` | Cálculo de sueldos, horas extra, ISR, IMSS e Infonavit. |
| Timbrado CFDI | `api/timbrado.php` / `api/profact.php` | Timbrado CFDI 4.0 con PAC ProFact (SOAP). |
| Facturación | `api/facturacion.php` | Emisión y cancelación de facturas comerciales CFDI 4.0. |
| Dispersión SPEI | `api/dispersion.php` | Generación de layouts bancarios masivos (`.txt`). |
| Beneficios y Clima | `api/monedas.php`, `api/membresias.php`, `api/clima.php` | NóminaCoins, planes y clima en tiempo real. |
| Notificaciones | `api/notificaciones.php` | Alertas internas y comunicados. |
| Auditoría y GraphQL | `api/auditoria.php`, `api/graphql.php` | Bitácora inmutable, consultas federadas y eventos. |

---

## 2. Health Status Dashboard (Microservicio Independiente)

El monitoreo de salud **no corre dentro de PHP/Apache**, sino en un **servicio independiente en Node.js** ubicado en `health-dashboard/`.

### ¿Cómo funciona?
1. **Servidor independiente (`health-dashboard/server.js`)**:
   - Corre en `http://localhost:3001` sin dependencias externas (módulos nativos `http`, `https`, `net`, `fs`).
   - Lee su lista de servicios desde `health-dashboard/services.config.json`.
2. **Sondeo automático (Polling)**:
   - Cada `5000 ms` (`pollIntervalMs`) verifica en paralelo todos los servicios configurados:
     - **Probes HTTP** (`auth`, `calculo`, `timbrado`, `monedas`, `graphql`, `api-v2`): miden tiempo de respuesta y validan el código HTTP.
     - **Probe TCP** (`mysql` en `127.0.0.1:3306`): verifica conectividad directa al puerto de MySQL.
3. **Telemetría en tiempo real desde PHP (`config/database.php`)**:
   - Cada petición real que entra a la app PHP registra su tiempo de inicio y, al finalizar (`register_shutdown_function`), envía de forma no bloqueante un `POST /api/telemetry` al puerto `3001` con el `endpoint`, `statusCode` y `latencyMs`.
   - Así el dashboard suma tanto los **probes automáticos** como los **requests reales de la aplicación**.
4. **Métricas y Gráficas (`health-dashboard/public/`)**:
   - **Por servicio**: Nombre, estado (`UP` o `DOWN`), número total de requests (`appRequests` + `probeRequests`), latencia actual/promedio y **tiempo total acumulado**.
   - **Gráficas (Chart.js)**:
     - *Latencia por Servicio (ms)* (línea temporal de los últimos 30 eventos).
     - *Tiempo Total (ms)* (barras comparativas por servicio).
     - *Requests por Servicio* (barras apiladas de App vs Probes).
5. **Acceso exclusivo para ADMIN en NóminaPay**:
   - En `index.php` y `js/app.js`, el botón **Health Status** (`#btnNavbarHealth`) y la pestaña **9. Health Status** (`#paneHealthStatus`) solo se muestran y permiten acceso cuando `user.rol === 'ADMIN'`.
   - El panel verifica `GET http://<host>:3001/api/self`; si el servicio está activo, embebe el dashboard en un `<iframe>` (con opción de abrir en nueva pestaña). Si está apagado, muestra la alerta `OFFLINE (:3001)` con el comando para iniciarlo.

---

## 3. Versionado de Servicios (`v1.0` vs `v2.0`)

Para evolucionar los contratos de la API sin romper la compatibilidad con el frontend actual (`v1`), se creó el espacio **`api/v2/`** con la **versión 2.0** de 3 servicios:

- `api/v2/clima.php`
- `api/v2/empleados.php`
- `api/v2/notificaciones.php`

### Diferencias en la estructura JSON de `v2.0`
1. **Metadatos estándar en todas las respuestas v2.0**:
   - Cabeceras HTTP: `X-API-Version: 2.0`, `X-Resilience-Attempts`, `X-Resilience-Fallback`.
   - Propiedad raíz `apiVersion: "2.0"`.
   - Objeto `meta` con `requestId`, `timestamp` (ISO-8601), `provider` (servicio que respondió) y `resilience` (traza completa de ejecución).
2. **Cambios de estructura en el payload `data`**:
   - **Clima v2.0 (`api/v2/clima.php`)**:
     - En `v1.0` devolvía un objeto plano (`city`, `temp`, `humidity`, etc.).
     - En `v2.0` agrupa los datos en `location` (`city`, `country`, `coordinates`), `metrics` (`temperatureC`, `feelsLikeC`, `minC`, `maxC`, `humidityPercent`, `pressureHpa`, `windKmh`), `condition` (`description`, `icon`, `iconUrl`, `isLive`) y añade `recommendations` (recomendaciones laborales según temperatura).
   - **Empleados v2.0 (`api/v2/empleados.php`)**:
     - En `v1.0` devolvía una lista plana de registros de la tabla `empleados`.
     - En `v2.0` agrega `summary` (`totalEmployees`, `activeEmployees`, `dailyPayrollSum`, `departmentsCount`), `pagination` (`page`, `perPage`, `totalPages`) y reestructura cada empleado en `items` con bloques `identity`, `employment`, `compensation` (incluyendo salario mensual estimado y CLABE enmascarada `clabeMasked`).
   - **Notificaciones v2.0 (`api/v2/notificaciones.php`)**:
     - En `v1.0` devolvía `{ total, no_leidas, notificaciones }`.
     - En `v2.0` devuelve `counts` (`total`, `unread`, `read`), `channels` (`["portal", "email", "push"]`) y `alerts` normalizadas en inglés con cálculo de `priority` (`HIGH` / `NORMAL`).

---

## 4. Mecanismo de Resiliencia y Manejo de Errores (3 Puntos)

Los servicios v2.0 utilizan la clase reutilizable **`ResilienceHelper`** (`services/ResilienceHelper.php`), diseñada alrededor de **3 pilares**:

### 1) Timeout (Tiempo máximo de espera)
- Cada servicio tiene un límite estricto de tiempo (`timeoutMs`):
  - `api/v2/clima.php`: **2000 ms** (aplicado tanto en cURL con `CURLOPT_TIMEOUT_MS` / `CURLOPT_CONNECTTIMEOUT_MS` como en la verificación de tiempo transcurrido).
  - `api/v2/empleados.php`: **2000 ms** (`PDO::ATTR_TIMEOUT` + medición por `hrtime`).
  - `api/v2/notificaciones.php`: **2000 ms**.
- Si una llamada tarda más que `timeoutMs`, se aborta/marca como fallida para evitar que el sistema quede colgado.

### 2) Retry (Reintentos automáticos)
- Si el servicio principal falla o excede el timeout, `ResilienceHelper::execute` reintenta la ejecución automáticamente hasta `maxRetries` veces (por defecto **2 reintentos** = hasta **3 intentos en total**), esperando `retryDelayMs` (`150 ms`) entre cada intento.
- Cada intento queda registrado en `meta.resilience.trace` con su número de intento, resultado (`SUCCESS` o `FAILED`), latencia y error.

### 3) Fallback (Servicio alterno de respaldo)
- Si **todos los intentos** del servicio principal fallan, `ResilienceHelper` ejecuta automáticamente el **servicio alterno (`$fallbackFn`)** elegido para ese dominio:
  - En **Clima v2.0**: si falla *OpenWeatherMap Live API*, ejecuta `LocalWeatherFallback-v2` (estimador climático local por ciudad y hora del día).
  - En **Empleados v2.0**: si falla *Empleados-MySQL-v2*, ejecuta `Empleados-FallbackCatalog-v2` (respuesta controlada en modo contingencia para evitar un error 500).
  - En **Notificaciones v2.0**: si falla *Notificaciones-MySQL-v2*, ejecuta `Notificaciones-Fallback-v2` (alerta de contingencia en memoria).
- La respuesta indica claramente `"fallbackUsed": true`, `"provider": "<NombreDelFallback>"` y `"primaryError": "<motivo>"`.

---

## 5. Cómo Arrancar y Probar Todo el Sistema

### Arranque
1. Iniciar **Apache** y **MySQL** en XAMPP.
2. Iniciar el microservicio de monitoreo:
   ```bash
   cd c:\xampp\htdocs\nomina-main\health-dashboard
   node server.js
   ```
3. Abrir `http://localhost/nomina-main/` e iniciar sesión como **Administrador** (`admin@nominas.com` / `123456`).
4. Hacer clic en **Health Status** en la barra superior o en la pestaña **9. Health Status**.

### Cómo probar los servicios v2.0 y su resiliencia
Puedes probar `api/v2/clima.php` directamente en el navegador o con `curl`:
- **Ejecución normal v2.0**:
  `http://localhost/nomina-main/api/v2/clima.php?city=Monterrey`
- **Probar Retry + Fallback por fallo simulado** (`simulate_fail=1`):
  `http://localhost/nomina-main/api/v2/clima.php?city=Monterrey&simulate_fail=1`
  Verás `attempts: 3`, `fallbackUsed: true` y el detalle de los 3 intentos fallidos + el `FALLBACK_SUCCESS` en `meta.resilience.trace`.
- **Probar Timeout + Retry + Fallback por lentitud simulada** (`simulate_slow=1`):
  `http://localhost/nomina-main/api/v2/clima.php?city=Monterrey&simulate_slow=1`
  Verás cómo corta al superar los `2000ms`, reintenta y activa el servicio alterno.
- **Empleados v2.0 y Notificaciones v2.0** (requieren sesión iniciada en el navegador):
  - `http://localhost/nomina-main/api/v2/empleados.php` (y con `&simulate_fail=1` para probar Fallback).
  - `http://localhost/nomina-main/api/v2/notificaciones.php` (y con `?simulate_fail=1` para probar Fallback).
