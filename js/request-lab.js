const form = document.getElementById('requestLabForm');
const options = document.getElementById('requestLabOptions');
const statusMessage = document.getElementById('requestLabStatus');
const progress = document.getElementById('requestLabProgress');
const rows = document.getElementById('requestLabRows');

const states = {
    queued: ['En cola', 'text-bg-light'],
    running: ['En curso', 'text-bg-primary'],
    succeeded: ['Completada', 'text-bg-success'],
    failed: ['Con error', 'text-bg-danger']
};

const counters = {
    queued: document.getElementById('requestLabQueued'),
    running: document.getElementById('requestLabRunning'),
    succeeded: document.getElementById('requestLabSucceeded'),
    failed: document.getElementById('requestLabFailed')
};
const totalTime = document.getElementById('requestLabTotal');
const numberFormat = new Intl.NumberFormat('es-MX');

function formatDuration(milliseconds) {
    return `${numberFormat.format(Math.round(milliseconds))} ms`;
}

function createRow(number) {
    const row = document.createElement('tr');
    const heading = document.createElement('th');
    heading.scope = 'row';
    heading.textContent = number;
    row.append(heading);
    const badge = document.createElement('span');
    row.insertCell().append(badge);
    const waitCell = row.insertCell();
    const durationCell = row.insertCell();
    const resultCell = row.insertCell();
    for (const cell of [waitCell, durationCell, resultCell]) cell.textContent = '—';
    return { number, row, badge, waitCell, durationCell, resultCell };
}

form.addEventListener('submit', async event => {
    event.preventDefault();
    if (options.disabled) return;

    const count = document.getElementById('requestLabCount').valueAsNumber;
    const limit = Number(document.getElementById('requestLabLimit').value);
    const delay = document.getElementById('requestLabDelay').value;
    const simulateErrors = document.getElementById('requestLabErrors').checked;
    const jobs = Array.from({ length: count }, (_, index) => createRow(index + 1));
    const startedAt = performance.now();
    const counts = { queued: count, running: 0, succeeded: 0, failed: 0 };
    let nextIndex = 0;

    function refreshProgress() {
        for (const [state, counter] of Object.entries(counters)) {
            counter.textContent = counts[state];
        }
        progress.value = counts.succeeded + counts.failed;
        totalTime.textContent = formatDuration(performance.now() - startedAt);
    }

    function updateJob(job, state) {
        if (job.state) {
            counts[job.state]--;
            counts[state]++;
        }
        job.state = state;
        const [label, badgeStyle] = states[state];
        job.badge.textContent = label;
        job.badge.className = `badge ${badgeStyle}`;
    }

    async function consumeQueue() {
        while (nextIndex < jobs.length) {
            // Cada consumidor toma el siguiente índice antes de ceder el control.
            const job = jobs[nextIndex++];
            const sentAt = performance.now();
            job.waitCell.textContent = formatDuration(sentAt - startedAt);
            updateJob(job, 'running');
            refreshProgress();

            const params = new URLSearchParams({
                numero: job.number,
                demora: delay,
                errores: simulateErrors ? '1' : '0'
            });
            try {
                const response = await fetch(`api/prueba_concurrencia.php?${params}`, { cache: 'no-store' });
                const body = await response.json().catch(() => null);
                const succeeded = response.ok && body?.success === true && body.data?.numero === job.number;
                const message = body?.message || 'Respuesta no válida.';
                job.resultCell.textContent = `HTTP ${response.status} · ${message}`;
                updateJob(job, succeeded ? 'succeeded' : 'failed');
            } catch {
                job.resultCell.textContent = 'No se pudo conectar con el servidor.';
                updateJob(job, 'failed');
            } finally {
                job.durationCell.textContent = formatDuration(performance.now() - sentAt);
                refreshProgress();
            }
        }
    }

    for (const job of jobs) updateJob(job, 'queued');
    rows.replaceChildren(...jobs.map(job => job.row));
    progress.max = count;
    refreshProgress();
    statusMessage.textContent = 'Prueba en curso.';
    document.getElementById('requestLabProgressPanel').classList.remove('d-none');
    document.getElementById('requestLabTable').classList.remove('d-none');
    options.disabled = true;

    try {
        // Cada consumidor espera su propia respuesta. Un fallo libera ese turno y el lote continúa.
        await Promise.all(Array.from({ length: Math.min(limit, count) }, () => consumeQueue()));
        statusMessage.textContent = `Prueba terminada. ${counts.succeeded} completadas y ${counts.failed} con error.`;
    } finally {
        options.disabled = false;
    }
});
