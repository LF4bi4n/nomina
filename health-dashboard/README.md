# Health Status Dashboard (Microservicio Independiente)

Servicio independiente en Node.js (sin dependencias externas) para monitorear el estado (`UP` / `DOWN`), número de requests, latencia, tiempo total acumulado y uptime de cada servicio del sistema **NóminaPay**.

## Ejecución

```bash
cd health-dashboard
node server.js
```

Por defecto corre en: `http://localhost:3001`

## Configuración (`services.config.json`)

- `port`: Puerto del dashboard (por defecto `3001`).
- `pollIntervalMs`: Frecuencia de chequeo automático en milisegundos (por defecto `5000`).
- `baseUrl`: URL base del sistema principal (por defecto `http://127.0.0.1/nomina`, configurable también desde la UI).
- `services`: Lista de servicios HTTP o TCP a monitorear.

## Endpoints

- `GET /` — Interfaz web del Health Status Dashboard.
- `GET /api/health` — Snapshot completo de estado, métricas, conteo de requests e historial.
- `POST /api/check` — Fuerza un chequeo inmediato de todos los servicios o de un `serviceId`.
- `POST /api/telemetry` — Recibe telemetría en tiempo real desde `nomina-main/config/database.php`.
- `POST /api/services` / `DELETE /api/services/:id` — Alta y baja dinámica de servicios.
- `GET /api/self` — Estado de salud del propio monitor.
