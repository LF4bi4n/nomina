const SERVICE_COLORS = [
    '#38bdf8', '#34d399', '#a78bfa', '#fbbf24', '#f472b6', '#fb7185', '#22d3ee', '#818cf8'
];

let latencyChart = null;
let totalTimeChart = null;
let requestsChart = null;
let pollTimer = null;
let currentPollMs = 5000;

function formatDuration(seconds) {
    if (seconds < 60) return `${seconds}s`;
    const mins = Math.floor(seconds / 60);
    const secs = seconds % 60;
    if (mins < 60) return `${mins}m ${secs}s`;
    const hrs = Math.floor(mins / 60);
    return `${hrs}h ${mins % 60}m`;
}

function formatTimeMs(ms) {
    if (ms >= 1000) {
        return `${(ms / 1000).toFixed(2)} s`;
    }
    return `${ms.toFixed(1)} ms`;
}

function escapeHtml(str) {
    return String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
}

function formatClock(iso) {
    if (!iso) return '--';
    return new Date(iso).toLocaleTimeString('es-MX', { hour12: false });
}

function renderGlobalHeader(data) {
    const badge = document.getElementById('globalStatusBadge');
    badge.className = 'status-pill';
    if (data.systemStatus === 'HEALTHY') {
        badge.classList.add('status-up');
        badge.innerHTML = '<span class="pulse-dot up"></span> HEALTHY';
    } else if (data.systemStatus === 'DEGRADED') {
        badge.classList.add('status-degraded');
        badge.innerHTML = '<span class="pulse-dot down"></span> DEGRADED';
    } else {
        badge.classList.add('status-down');
        badge.innerHTML = '<span class="pulse-dot down"></span> CRITICAL';
    }

    document.getElementById('dashboardUptime').textContent = formatDuration(data.dashboardUptimeSec || 0);
    document.getElementById('pollIntervalLabel').textContent = Math.round((data.pollIntervalMs || 5000) / 1000);

    const baseInput = document.getElementById('baseUrlInput');
    if (document.activeElement !== baseInput && data.baseUrl) {
        baseInput.value = data.baseUrl;
    }

    const s = data.summary;
    document.getElementById('kpiServicesRatio').textContent = `${s.upCount} / ${s.totalServices}`;
    document.getElementById('kpiUpDownText').textContent = `${s.upCount} UP • ${s.downCount} DOWN`;
    document.getElementById('kpiTotalRequests').textContent = s.totalRequests.toLocaleString('es-MX');
    document.getElementById('kpiRequestBreakdown').textContent = `${s.totalAppRequests} App • ${s.totalProbeRequests} Probes`;
    document.getElementById('kpiAvgLatency').textContent = `${s.avgSystemLatencyMs} ms`;
    document.getElementById('kpiTotalTime').textContent = formatTimeMs(s.totalAccumulatedTimeMs);
    document.getElementById('kpiLastSync').textContent = `Última actualización: ${formatClock(data.timestamp)}`;
}

function renderServiceCards(services) {
    const grid = document.getElementById('servicesGrid');
    grid.innerHTML = services.map((svc) => {
        const isUp = svc.status === 'UP';
        const statusClass = isUp ? 'is-up' : 'is-down';
        const pillClass = isUp ? 'status-up' : 'status-down';
        const dotClass = isUp ? 'up' : 'down';
        const httpTag = svc.lastHttpStatus ? `HTTP ${svc.lastHttpStatus}` : (svc.type === 'tcp' ? 'TCP' : '--');

        return `
        <div class="col-12 col-md-6 col-xl-4">
            <div class="service-card ${statusClass}">
                <div class="d-flex justify-content-between align-items-start gap-2">
                    <div>
                        <span class="badge bg-dark border border-secondary text-slate-300 mb-1">${escapeHtml(svc.category)}</span>
                        <h3 class="h6 fw-bold text-white mb-0">${escapeHtml(svc.name)}</h3>
                        <div class="code-target text-truncate mt-1" style="max-width: 260px;" title="${escapeHtml(svc.target)}">
                            ${escapeHtml(svc.target)}
                        </div>
                    </div>
                    <div class="text-end">
                        <span class="status-pill ${pillClass}">
                            <span class="pulse-dot ${dotClass}"></span>
                            ${escapeHtml(svc.status)}
                        </span>
                        <div class="small text-slate-400 mt-1">${escapeHtml(httpTag)}</div>
                    </div>
                </div>

                ${svc.lastError ? `<div class="alert alert-danger py-1 px-2 mt-2 mb-0 small"><i class="bi bi-exclamation-triangle me-1"></i>${escapeHtml(svc.lastError)}</div>` : ''}

                <div class="service-meta-grid">
                    <div class="meta-item">
                        <div class="meta-label">Requests</div>
                        <div class="meta-val">${svc.requestCount.toLocaleString('es-MX')} <small class="text-slate-400 fw-normal">(${svc.appRequests} app)</small></div>
                    </div>
                    <div class="meta-item">
                        <div class="meta-label">Latencia Actual</div>
                        <div class="meta-val">${svc.lastLatencyMs} ms</div>
                    </div>
                    <div class="meta-item">
                        <div class="meta-label">Latencia Prom.</div>
                        <div class="meta-val">${svc.avgLatencyMs} ms</div>
                    </div>
                    <div class="meta-item">
                        <div class="meta-label">Tiempo Total</div>
                        <div class="meta-val">${formatTimeMs(svc.totalTimeMs)}</div>
                    </div>
                </div>

                <div class="d-flex justify-content-between align-items-center mt-3 pt-2 border-top border-secondary border-opacity-25">
                    <small class="text-slate-400">Uptime: <strong class="text-white">${svc.uptimePercent}%</strong></small>
                    <div class="d-flex gap-1">
                        <button class="btn btn-xs btn-outline-info py-0 px-2" onclick="checkSingleService('${escapeHtml(svc.id)}')" title="Probar servicio">
                            <i class="bi bi-arrow-clockwise"></i>
                        </button>
                        <button class="btn btn-xs btn-outline-danger py-0 px-2" onclick="deleteService('${escapeHtml(svc.id)}')" title="Eliminar servicio">
                            <i class="bi bi-x-lg"></i>
                        </button>
                    </div>
                </div>
            </div>
        </div>`;
    }).join('');
}

function renderTable(services) {
    const tbody = document.getElementById('servicesTableBody');
    tbody.innerHTML = services.map((svc) => {
        const isUp = svc.status === 'UP';
        const badge = isUp
            ? '<span class="status-pill status-up"><span class="pulse-dot up"></span>UP</span>'
            : '<span class="status-pill status-down"><span class="pulse-dot down"></span>DOWN</span>';

        return `
        <tr>
            <td>
                <div class="fw-semibold text-white">${escapeHtml(svc.name)}</div>
                <small class="text-slate-400">${escapeHtml(svc.description || svc.category)}</small>
            </td>
            <td>${badge}</td>
            <td><span class="code-target">${escapeHtml(svc.target)}</span></td>
            <td class="text-end fw-semibold">${svc.requestCount}</td>
            <td class="text-end">${svc.lastLatencyMs} ms</td>
            <td class="text-end">${svc.avgLatencyMs} ms</td>
            <td class="text-end">${formatTimeMs(svc.totalTimeMs)}</td>
            <td class="text-end">${svc.uptimePercent}%</td>
            <td class="text-slate-400">${formatClock(svc.lastCheckedAt)}</td>
        </tr>`;
    }).join('');
}

function initOrUpdateCharts(services) {
    if (typeof Chart === 'undefined') return;

    const maxPoints = Math.max(1, ...services.map((s) => s.history.length));
    const longestHistory = services.reduce(
        (best, s) => (s.history.length > best.length ? s.history : best),
        []
    );
    const timeLabels = longestHistory.length
        ? longestHistory.map((h) => formatClock(h.timestamp))
        : Array.from({ length: maxPoints }, (_, i) => `#${i + 1}`);

    const latencyDatasets = services.map((svc, idx) => {
        const color = SERVICE_COLORS[idx % SERVICE_COLORS.length];
        const pad = maxPoints - svc.history.length;
        const points = [
            ...Array(Math.max(0, pad)).fill(null),
            ...svc.history.map((h) => h.latencyMs)
        ];
        return {
            label: svc.name,
            data: points,
            borderColor: color,
            backgroundColor: `${color}22`,
            borderWidth: 2,
            tension: 0.3,
            pointRadius: 2.5,
            spanGaps: true
        };
    });

    if (!latencyChart) {
        latencyChart = new Chart(document.getElementById('latencyChart'), {
            type: 'line',
            data: { labels: timeLabels, datasets: latencyDatasets },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                animation: false,
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: { labels: { color: '#cbd5e1', boxWidth: 12, font: { size: 11 } } }
                },
                scales: {
                    x: { ticks: { color: '#94a3b8', maxTicksLimit: 8 }, grid: { color: 'rgba(148,163,184,0.08)' } },
                    y: {
                        beginAtZero: true,
                        ticks: { color: '#94a3b8', callback: (v) => `${v} ms` },
                        grid: { color: 'rgba(148,163,184,0.08)' }
                    }
                }
            }
        });
    } else {
        latencyChart.data.labels = timeLabels;
        latencyChart.data.datasets = latencyDatasets;
        latencyChart.update('none');
    }

    const labels = services.map((s) => s.name);
    const totalTimes = services.map((s) => s.totalTimeMs);
    const bgColors = services.map((_, idx) => SERVICE_COLORS[idx % SERVICE_COLORS.length]);

    if (!totalTimeChart) {
        totalTimeChart = new Chart(document.getElementById('totalTimeChart'), {
            type: 'bar',
            data: {
                labels,
                datasets: [{
                    label: 'Tiempo Total (ms)',
                    data: totalTimes,
                    backgroundColor: bgColors,
                    borderRadius: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                animation: false,
                plugins: { legend: { display: false } },
                scales: {
                    x: { ticks: { color: '#94a3b8', font: { size: 10 } }, grid: { display: false } },
                    y: {
                        beginAtZero: true,
                        ticks: { color: '#94a3b8', callback: (v) => `${v} ms` },
                        grid: { color: 'rgba(148,163,184,0.08)' }
                    }
                }
            }
        });
    } else {
        totalTimeChart.data.labels = labels;
        totalTimeChart.data.datasets[0].data = totalTimes;
        totalTimeChart.data.datasets[0].backgroundColor = bgColors;
        totalTimeChart.update('none');
    }

    const appReqs = services.map((s) => s.appRequests);
    const probeReqs = services.map((s) => s.probeRequests);

    if (!requestsChart) {
        requestsChart = new Chart(document.getElementById('requestsChart'), {
            type: 'bar',
            data: {
                labels,
                datasets: [
                    { label: 'App Requests', data: appReqs, backgroundColor: '#10b981', borderRadius: 4 },
                    { label: 'Health Probes', data: probeReqs, backgroundColor: '#38bdf8', borderRadius: 4 }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                animation: false,
                plugins: {
                    legend: { labels: { color: '#cbd5e1', boxWidth: 10, font: { size: 11 } } }
                },
                scales: {
                    x: { stacked: true, ticks: { color: '#94a3b8', font: { size: 10 } }, grid: { display: false } },
                    y: { stacked: true, beginAtZero: true, ticks: { color: '#94a3b8' }, grid: { color: 'rgba(148,163,184,0.08)' } }
                }
            }
        });
    } else {
        requestsChart.data.labels = labels;
        requestsChart.data.datasets[0].data = appReqs;
        requestsChart.data.datasets[1].data = probeReqs;
        requestsChart.update('none');
    }
}

function renderAll(data) {
    renderGlobalHeader(data);
    renderServiceCards(data.services);
    renderTable(data.services);
    initOrUpdateCharts(data.services);

    if (data.pollIntervalMs && data.pollIntervalMs !== currentPollMs) {
        currentPollMs = data.pollIntervalMs;
        startPolling();
    }
}

async function fetchHealth() {
    try {
        const res = await fetch('/api/health');
        const json = await res.json();
        if (json.success) {
            renderAll(json.data);
        }
    } catch (err) {
        console.error('Error consultando /api/health:', err);
    }
}

async function checkSingleService(serviceId) {
    const res = await fetch('/api/check', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ serviceId })
    });
    const json = await res.json();
    if (json.success) renderAll(json.data);
}

async function deleteService(serviceId) {
    if (!confirm(`¿Eliminar el servicio "${serviceId}" del monitoreo?`)) return;
    const res = await fetch(`/api/services/${encodeURIComponent(serviceId)}`, { method: 'DELETE' });
    const json = await res.json();
    if (json.success) renderAll(json.data);
}

function startPolling() {
    if (pollTimer) clearInterval(pollTimer);
    pollTimer = setInterval(fetchHealth, currentPollMs);
}

document.getElementById('btnCheckNow').addEventListener('click', async () => {
    const btn = document.getElementById('btnCheckNow');
    btn.disabled = true;
    try {
        const res = await fetch('/api/check', { method: 'POST', body: '{}' });
        const json = await res.json();
        if (json.success) renderAll(json.data);
    } finally {
        btn.disabled = false;
    }
});

document.getElementById('btnSaveBaseUrl').addEventListener('click', async () => {
    const baseUrl = document.getElementById('baseUrlInput').value.trim();
    if (!baseUrl) return;
    const res = await fetch('/api/config', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ baseUrl })
    });
    const json = await res.json();
    if (json.success) renderAll(json.data);
});

document.getElementById('btnResetMetrics').addEventListener('click', async () => {
    if (!confirm('¿Reiniciar todos los contadores de requests y gráficas?')) return;
    const res = await fetch('/api/reset', { method: 'POST' });
    const json = await res.json();
    if (json.success) renderAll(json.data);
});

document.getElementById('svcType').addEventListener('change', (e) => {
    const isTcp = e.target.value === 'tcp';
    document.getElementById('httpTargetGroup').classList.toggle('d-none', isTcp);
    document.getElementById('tcpTargetGroup').classList.toggle('d-none', !isTcp);
});

document.getElementById('addServiceForm').addEventListener('submit', async (e) => {
    e.preventDefault();
    const type = document.getElementById('svcType').value;
    const payload = {
        name: document.getElementById('svcName').value.trim(),
        category: document.getElementById('svcCategory').value.trim() || 'Personalizado',
        description: document.getElementById('svcDescription').value.trim(),
        type,
        target: document.getElementById('svcTarget').value.trim(),
        host: document.getElementById('svcHost').value.trim(),
        port: Number(document.getElementById('svcPort').value || 3306)
    };

    const res = await fetch('/api/services', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
    });
    const json = await res.json();
    if (json.success) {
        renderAll(json.data);
        bootstrap.Modal.getInstance(document.getElementById('addServiceModal')).hide();
        e.target.reset();
    } else {
        alert(json.message || 'No se pudo agregar el servicio');
    }
});

fetchHealth();
startPolling();
