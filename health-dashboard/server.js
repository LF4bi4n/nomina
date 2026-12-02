/**
 * ============================================================================
 * Health Status Dashboard - Microservicio Independiente de Monitoreo
 * Puerto por defecto: 3001 (configurable en services.config.json o PORT env)
 * Sin dependencias externas: usa módulos nativos de Node.js
 * ============================================================================
 */

const http = require('http');
const https = require('https');
const net = require('net');
const fs = require('fs');
const path = require('path');

const CONFIG_PATH = path.join(__dirname, 'services.config.json');
const PUBLIC_DIR = path.join(__dirname, 'public');
const MAX_HISTORY_POINTS = 30;
const startedAt = Date.now();

let config = loadConfig();
const PORT = Number(process.env.PORT) || config.port || 3001;

/**
 * Carga la configuración desde services.config.json
 */
function loadConfig() {
    const raw = fs.readFileSync(CONFIG_PATH, 'utf8');
    return JSON.parse(raw);
}

/**
 * Persiste cambios de configuración (baseUrl, servicios añadidos, etc.)
 */
function saveConfig(nextConfig) {
    fs.writeFileSync(CONFIG_PATH, JSON.stringify(nextConfig, null, 2), 'utf8');
}

/**
 * Estado en memoria de cada servicio monitoreado
 */
const serviceStates = new Map();

function createInitialState(svc) {
    return {
        id: svc.id,
        name: svc.name,
        category: svc.category || 'Servicio',
        description: svc.description || '',
        type: svc.type || 'http',
        target: resolveTarget(svc),
        expectedStatuses: Array.isArray(svc.expectedStatuses) ? svc.expectedStatuses : [200, 401, 403, 405],
        endpoints: Array.isArray(svc.endpoints) ? svc.endpoints : [],
        status: 'UNKNOWN',
        lastHttpStatus: null,
        lastError: null,
        lastCheckedAt: null,
        lastLatencyMs: 0,
        avgLatencyMs: 0,
        minLatencyMs: null,
        maxLatencyMs: 0,
        totalTimeMs: 0,
        requestCount: 0,
        probeRequests: 0,
        appRequests: 0,
        successCount: 0,
        errorCount: 0,
        uptimePercent: 100,
        history: []
    };
}

function resolveTarget(svc) {
    if (svc.type === 'tcp') {
        return `${svc.host}:${svc.port}`;
    }
    if (svc.url) {
        return svc.url;
    }
    const base = (config.baseUrl || 'http://127.0.0.1/nomina-main').replace(/\/+$/, '');
    const p = (svc.path || '/').startsWith('/') ? svc.path : `/${svc.path}`;
    return `${base}${p}`;
}

function syncServicesFromConfig() {
    const activeIds = new Set();
    for (const svc of config.services) {
        activeIds.add(svc.id);
        if (!serviceStates.has(svc.id)) {
            serviceStates.set(svc.id, createInitialState(svc));
        } else {
            const existing = serviceStates.get(svc.id);
            existing.name = svc.name;
            existing.category = svc.category || 'Servicio';
            existing.description = svc.description || '';
            existing.type = svc.type || 'http';
            existing.target = resolveTarget(svc);
            existing.expectedStatuses = Array.isArray(svc.expectedStatuses) ? svc.expectedStatuses : [200, 401, 403, 405];
            existing.endpoints = Array.isArray(svc.endpoints) ? svc.endpoints : [];
        }
    }
    for (const id of serviceStates.keys()) {
        if (!activeIds.has(id)) {
            serviceStates.delete(id);
        }
    }
}

syncServicesFromConfig();

/**
 * Registra una medición (de probe o de telemetría real) en el estado del servicio
 */
function recordMeasurement(state, { isUp, latencyMs, httpStatus = null, error = null, source = 'probe' }) {
    const roundedLatency = Math.max(0.1, Number(latencyMs.toFixed(2)));
    const nowIso = new Date().toISOString();

    state.status = isUp ? 'UP' : 'DOWN';
    state.lastHttpStatus = httpStatus;
    state.lastError = isUp ? null : (error || 'Servicio no disponible');
    state.lastCheckedAt = nowIso;
    state.lastLatencyMs = roundedLatency;

    state.requestCount += 1;
    if (source === 'app') {
        state.appRequests += 1;
    } else {
        state.probeRequests += 1;
    }

    if (isUp) {
        state.successCount += 1;
    } else {
        state.errorCount += 1;
    }

    state.totalTimeMs = Number((state.totalTimeMs + roundedLatency).toFixed(2));
    state.avgLatencyMs = Number((state.totalTimeMs / state.requestCount).toFixed(2));
    state.minLatencyMs = state.minLatencyMs === null
        ? roundedLatency
        : Math.min(state.minLatencyMs, roundedLatency);
    state.maxLatencyMs = Math.max(state.maxLatencyMs, roundedLatency);
    state.uptimePercent = Number(((state.successCount / state.requestCount) * 100).toFixed(1));

    state.history.push({
        timestamp: nowIso,
        latencyMs: roundedLatency,
        totalTimeMs: state.totalTimeMs,
        status: state.status,
        httpStatus,
        source
    });

    if (state.history.length > MAX_HISTORY_POINTS) {
        state.history.shift();
    }
}

/**
 * Ejecuta un probe HTTP/HTTPS a un servicio
 */
function probeHttp(targetUrl, expectedStatuses, timeoutMs) {
    return new Promise((resolve) => {
        const startNs = process.hrtime.bigint();
        let settled = false;

        const finish = (result) => {
            if (settled) return;
            settled = true;
            const elapsedMs = Number(process.hrtime.bigint() - startNs) / 1e6;
            resolve({ ...result, latencyMs: elapsedMs });
        };

        try {
            const parsed = new URL(targetUrl);
            const client = parsed.protocol === 'https:' ? https : http;

            const req = client.request(
                parsed,
                {
                    method: 'GET',
                    timeout: timeoutMs,
                    headers: {
                        'User-Agent': 'NominaHealthMonitor/1.0',
                        'Accept': 'application/json, text/html, */*'
                    }
                },
                (res) => {
                    // Consumir y descartar cuerpo para liberar el socket
                    res.resume();
                    const code = res.statusCode || 0;
                    const isUp = expectedStatuses.includes(code) || (code >= 200 && code < 500);
                    finish({
                        isUp,
                        httpStatus: code,
                        error: isUp ? null : `HTTP ${code}`
                    });
                }
            );

            req.on('timeout', () => {
                req.destroy(new Error(`Timeout (${timeoutMs}ms)`));
            });

            req.on('error', (err) => {
                finish({
                    isUp: false,
                    httpStatus: null,
                    error: err.code || err.message || 'Connection error'
                });
            });

            req.end();
        } catch (err) {
            finish({
                isUp: false,
                httpStatus: null,
                error: err.message
            });
        }
    });
}

/**
 * Ejecuta un probe TCP (ej. MySQL puerto 3306)
 */
function probeTcp(host, port, timeoutMs) {
    return new Promise((resolve) => {
        const startNs = process.hrtime.bigint();
        let settled = false;
        const socket = new net.Socket();

        const finish = (result) => {
            if (settled) return;
            settled = true;
            socket.destroy();
            const elapsedMs = Number(process.hrtime.bigint() - startNs) / 1e6;
            resolve({ ...result, latencyMs: elapsedMs });
        };

        socket.setTimeout(timeoutMs);

        socket.connect(port, host, () => {
            finish({ isUp: true, httpStatus: null, error: null });
        });

        socket.on('timeout', () => {
            finish({ isUp: false, httpStatus: null, error: `TCP Timeout (${timeoutMs}ms)` });
        });

        socket.on('error', (err) => {
            finish({ isUp: false, httpStatus: null, error: err.code || err.message });
        });
    });
}

/**
 * Ejecuta el chequeo de un servicio específico
 */
async function checkService(svc) {
    const state = serviceStates.get(svc.id);
    if (!state) return null;

    const timeoutMs = config.probeTimeoutMs || 3000;
    let result;

    if (svc.type === 'tcp') {
        result = await probeTcp(svc.host || '127.0.0.1', Number(svc.port || 3306), timeoutMs);
    } else {
        result = await probeHttp(state.target, state.expectedStatuses, timeoutMs);
    }

    recordMeasurement(state, { ...result, source: 'probe' });
    return state;
}

/**
 * Ejecuta el chequeo de todos los servicios en paralelo
 */
let isCheckingAll = false;
async function checkAllServices() {
    if (isCheckingAll) return;
    isCheckingAll = true;
    try {
        await Promise.all(config.services.map((svc) => checkService(svc)));
    } finally {
        isCheckingAll = false;
    }
}

/**
 * Construye el payload JSON completo del dashboard
 */
function buildHealthSnapshot() {
    const services = Array.from(serviceStates.values());
    const upCount = services.filter((s) => s.status === 'UP').length;
    const downCount = services.filter((s) => s.status === 'DOWN').length;
    const totalRequests = services.reduce((sum, s) => sum + s.requestCount, 0);
    const totalAppRequests = services.reduce((sum, s) => sum + s.appRequests, 0);
    const totalProbeRequests = services.reduce((sum, s) => sum + s.probeRequests, 0);
    const totalAccumulatedTimeMs = Number(
        services.reduce((sum, s) => sum + s.totalTimeMs, 0).toFixed(2)
    );
    const activeLatencies = services.filter((s) => s.requestCount > 0).map((s) => s.avgLatencyMs);
    const avgSystemLatencyMs = activeLatencies.length > 0
        ? Number((activeLatencies.reduce((a, b) => a + b, 0) / activeLatencies.length).toFixed(2))
        : 0;

    return {
        systemStatus: downCount === 0 && upCount > 0 ? 'HEALTHY' : (upCount === 0 ? 'CRITICAL' : 'DEGRADED'),
        timestamp: new Date().toISOString(),
        dashboardUptimeSec: Math.floor((Date.now() - startedAt) / 1000),
        pollIntervalMs: config.pollIntervalMs || 5000,
        baseUrl: config.baseUrl,
        summary: {
            totalServices: services.length,
            upCount,
            downCount,
            totalRequests,
            totalAppRequests,
            totalProbeRequests,
            avgSystemLatencyMs,
            totalAccumulatedTimeMs
        },
        services
    };
}

/**
 * Lee el cuerpo JSON de una petición HTTP entrante
 */
function readJsonBody(req) {
    return new Promise((resolve, reject) => {
        let body = '';
        req.on('data', (chunk) => {
            body += chunk.toString('utf8');
            if (body.length > 1e6) {
                reject(new Error('Payload too large'));
                req.destroy();
            }
        });
        req.on('end', () => {
            if (!body.trim()) return resolve({});
            try {
                resolve(JSON.parse(body));
            } catch {
                reject(new Error('Invalid JSON'));
            }
        });
        req.on('error', reject);
    });
}

function sendJson(res, statusCode, payload) {
    const json = JSON.stringify(payload);
    res.writeHead(statusCode, {
        'Content-Type': 'application/json; charset=utf-8',
        'Access-Control-Allow-Origin': '*',
        'Access-Control-Allow-Methods': 'GET, POST, DELETE, OPTIONS',
        'Access-Control-Allow-Headers': 'Content-Type'
    });
    res.end(json);
}

const MIME_TYPES = {
    '.html': 'text/html; charset=utf-8',
    '.css': 'text/css; charset=utf-8',
    '.js': 'application/javascript; charset=utf-8',
    '.json': 'application/json; charset=utf-8',
    '.svg': 'image/svg+xml',
    '.png': 'image/png'
};

function serveStaticFile(res, filePath) {
    fs.readFile(filePath, (err, content) => {
        if (err) {
            res.writeHead(404, { 'Content-Type': 'text/plain; charset=utf-8' });
            res.end('404 Not Found');
            return;
        }
        const ext = path.extname(filePath).toLowerCase();
        res.writeHead(200, { 'Content-Type': MIME_TYPES[ext] || 'application/octet-stream' });
        res.end(content);
    });
}

/**
 * Servidor HTTP principal del Health Dashboard
 */
const server = http.createServer(async (req, res) => {
    const reqUrl = new URL(req.url, `http://${req.headers.host || 'localhost'}`);
    const pathname = reqUrl.pathname;

    if (req.method === 'OPTIONS') {
        res.writeHead(204, {
            'Access-Control-Allow-Origin': '*',
            'Access-Control-Allow-Methods': 'GET, POST, DELETE, OPTIONS',
            'Access-Control-Allow-Headers': 'Content-Type'
        });
        return res.end();
    }

    // 1. Estado propio del servicio de monitoreo
    if (req.method === 'GET' && pathname === '/api/self') {
        return sendJson(res, 200, {
            service: 'nomina-health-dashboard',
            status: 'UP',
            port: PORT,
            uptimeSec: Math.floor((Date.now() - startedAt) / 1000),
            timestamp: new Date().toISOString()
        });
    }

    // 2. Snapshot completo de salud y métricas
    if (req.method === 'GET' && pathname === '/api/health') {
        return sendJson(res, 200, {
            success: true,
            data: buildHealthSnapshot()
        });
    }

    // 3. Disparar chequeo manual inmediato
    if (req.method === 'POST' && pathname === '/api/check') {
        try {
            const body = await readJsonBody(req);
            if (body.serviceId) {
                const svc = config.services.find((s) => s.id === body.serviceId);
                if (!svc) {
                    return sendJson(res, 404, { success: false, message: 'Servicio no encontrado' });
                }
                await checkService(svc);
            } else {
                await checkAllServices();
            }
            return sendJson(res, 200, { success: true, data: buildHealthSnapshot() });
        } catch (err) {
            return sendJson(res, 400, { success: false, message: err.message });
        }
    }

    // 4. Ingesta de telemetría real desde nomina-main u otros servicios
    if (req.method === 'POST' && pathname === '/api/telemetry') {
        try {
            const body = await readJsonBody(req);
            const endpoint = String(body.endpoint || '').toLowerCase();
            const serviceId = String(body.service || '').toLowerCase();
            const statusCode = Number(body.statusCode || 200);
            const latencyMs = Number(body.latencyMs || 1);

            let matchedState = null;
            if (serviceId && serviceStates.has(serviceId)) {
                matchedState = serviceStates.get(serviceId);
            } else if (endpoint) {
                for (const state of serviceStates.values()) {
                    if (state.endpoints.some((ep) => endpoint.includes(ep.toLowerCase()))) {
                        matchedState = state;
                        break;
                    }
                }
            }

            if (!matchedState) {
                return sendJson(res, 202, {
                    success: true,
                    matched: false,
                    message: 'Telemetría recibida sin servicio mapeado'
                });
            }

            const isUp = statusCode > 0 && statusCode < 500;
            recordMeasurement(matchedState, {
                isUp,
                latencyMs,
                httpStatus: statusCode,
                error: isUp ? null : `HTTP ${statusCode}`,
                source: 'app'
            });

            return sendJson(res, 200, {
                success: true,
                matched: true,
                serviceId: matchedState.id
            });
        } catch (err) {
            return sendJson(res, 400, { success: false, message: err.message });
        }
    }

    // 5. Actualizar baseUrl o intervalo de polling
    if (req.method === 'POST' && pathname === '/api/config') {
        try {
            const body = await readJsonBody(req);
            if (typeof body.baseUrl === 'string' && body.baseUrl.trim()) {
                config.baseUrl = body.baseUrl.trim().replace(/\/+$/, '');
            }
            if (body.pollIntervalMs && Number(body.pollIntervalMs) >= 2000) {
                config.pollIntervalMs = Number(body.pollIntervalMs);
                restartPollingLoop();
            }
            saveConfig(config);
            syncServicesFromConfig();
            await checkAllServices();
            return sendJson(res, 200, { success: true, data: buildHealthSnapshot() });
        } catch (err) {
            return sendJson(res, 400, { success: false, message: err.message });
        }
    }

    // 6. Agregar un nuevo servicio al monitoreo
    if (req.method === 'POST' && pathname === '/api/services') {
        try {
            const body = await readJsonBody(req);
            const name = String(body.name || '').trim();
            const type = body.type === 'tcp' ? 'tcp' : 'http';
            if (!name) {
                return sendJson(res, 400, { success: false, message: 'El nombre del servicio es obligatorio' });
            }

            const id = String(body.id || name)
                .toLowerCase()
                .replace(/[^a-z0-9-_]+/g, '-')
                .replace(/^-|-$/g, '') || `svc-${Date.now()}`;

            if (serviceStates.has(id)) {
                return sendJson(res, 409, { success: false, message: `Ya existe un servicio con id '${id}'` });
            }

            const newSvc = {
                id,
                name,
                category: String(body.category || 'Personalizado').trim(),
                description: String(body.description || '').trim(),
                type,
                endpoints: []
            };

            if (type === 'tcp') {
                newSvc.host = String(body.host || '127.0.0.1').trim();
                newSvc.port = Number(body.port || 80);
            } else {
                const targetInput = String(body.target || '').trim();
                if (!targetInput) {
                    return sendJson(res, 400, { success: false, message: 'La URL o ruta del servicio es obligatoria' });
                }
                if (/^https?:\/\//i.test(targetInput)) {
                    newSvc.url = targetInput;
                } else {
                    newSvc.path = targetInput;
                }
                newSvc.expectedStatuses = [200, 401, 403, 405];
            }

            config.services.push(newSvc);
            saveConfig(config);
            syncServicesFromConfig();
            await checkService(newSvc);
            return sendJson(res, 201, { success: true, data: buildHealthSnapshot() });
        } catch (err) {
            return sendJson(res, 400, { success: false, message: err.message });
        }
    }

    // 7. Eliminar un servicio
    if (req.method === 'DELETE' && pathname.startsWith('/api/services/')) {
        const id = decodeURIComponent(pathname.replace('/api/services/', ''));
        const idx = config.services.findIndex((s) => s.id === id);
        if (idx === -1) {
            return sendJson(res, 404, { success: false, message: 'Servicio no encontrado' });
        }
        config.services.splice(idx, 1);
        saveConfig(config);
        syncServicesFromConfig();
        return sendJson(res, 200, { success: true, data: buildHealthSnapshot() });
    }

    // 8. Reiniciar métricas
    if (req.method === 'POST' && pathname === '/api/reset') {
        for (const svc of config.services) {
            serviceStates.set(svc.id, createInitialState(svc));
        }
        await checkAllServices();
        return sendJson(res, 200, { success: true, data: buildHealthSnapshot() });
    }

    // Archivos estáticos del Dashboard UI
    const safePath = pathname === '/' ? '/index.html' : pathname;
    const resolvedFile = path.normalize(path.join(PUBLIC_DIR, safePath));
    if (!resolvedFile.startsWith(PUBLIC_DIR)) {
        res.writeHead(403);
        return res.end('Forbidden');
    }
    return serveStaticFile(res, resolvedFile);
});

let pollTimer = null;
function restartPollingLoop() {
    if (pollTimer) clearInterval(pollTimer);
    pollTimer = setInterval(checkAllServices, config.pollIntervalMs || 5000);
}

server.listen(PORT, '0.0.0.0', async () => {
    console.log(`[Health Dashboard] Servicio activo en http://localhost:${PORT}`);
    console.log(`[Health Dashboard] Monitoreando ${config.services.length} servicios cada ${config.pollIntervalMs}ms`);
    await checkAllServices();
    restartPollingLoop();
});
