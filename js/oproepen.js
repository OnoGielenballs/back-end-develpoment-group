// Live oproepen: ververst elke 10 seconden zonder de pagina te herladen (issue 2.3)
// en stuurt pechverhelpers uit vanuit het zijpaneel (issue 2.4).
// De server stuurt het live gedeelte als HTML in JSON terug, dezelfde als bij een gewone paginalading.

const INTERVAL = 10000;

const live = document.querySelector('#live-calls');
const pill = document.querySelector('#live-pill');
const errorBox = document.querySelector('#live-error');
const statusText = document.querySelector('#live-status');
const timeText = document.querySelector('#live-time');

let waiting = Number(live.dataset.waiting);
let lastHtml = null;
let timer = null;
let latestRefresh = 0;

function plural(count, one, many) {
    return `${count} ${count === 1 ? one : many}`;
}

// Vervangt het live gedeelte, maar houdt open details en de focus zoals ze waren.
function render(html) {
    if (html === lastHtml) {
        return;
    }
    lastHtml = html;

    const openIds = [...live.querySelectorAll('details[open]')].map((item) => item.closest('[data-call]').dataset.call);
    const focused = live.contains(document.activeElement) ? document.activeElement : null;
    const focusedCall = focused?.closest('[data-call]')?.dataset.call;
    const focusedTag = focused?.tagName;

    live.innerHTML = html;

    openIds.forEach((id) => {
        const details = live.querySelector(`[data-call="${id}"] details`);
        if (details) {
            details.open = true;
        }
    });
    if (focusedCall) {
        live.querySelector(`[data-call="${focusedCall}"] ${focusedTag}`)?.focus({ preventScroll: true });
    }
}

// De tellers in de sidebar komen uit header.php; hier alleen de cijfers bijwerken.
function setCount(label, count, className, title) {
    const link = [...document.querySelectorAll('.sidebar-nav a')].find((item) => item.textContent.trim().startsWith(label));
    let badge = link?.querySelector('.sidebar-count');
    if (!link || count === 0) {
        badge?.remove();
        return;
    }
    if (!badge) {
        badge = document.createElement('span');
        badge.className = className;
        link.append(badge);
    }
    badge.textContent = count;
    badge.title = `${count} ${title}`;
}

function updateSidebar({ waiting: waitingCount, running, available }) {
    setCount('Oproepen', waitingCount, 'sidebar-count sidebar-count-red', 'wachten op een pechverhelper');
    setCount('Pechverhelpers', available, 'sidebar-count', 'beschikbaar');
    document.querySelector('.sidebar-live strong').textContent = `${plural(waitingCount + running, 'oproep', 'oproepen')} actief`;
    document.querySelector('.sidebar-live span').textContent = `${plural(available, 'pechverhelper', 'pechverhelpers')} beschikbaar`;
}

function showError(message) {
    pill.textContent = 'Niet live';
    pill.classList.add('is-offline');
    errorBox.textContent = message;
    errorBox.hidden = false;
}

async function refresh() {
    // Na het uitsturen verversen we meteen: een ouder antwoord dat nog onderweg is, telt dan niet meer.
    const current = ++latestRefresh;
    clearTimeout(timer);
    let again = true;
    try {
        const response = await fetch(live.dataset.url, { signal: AbortSignal.timeout(INTERVAL) });
        const result = await response.json();
        if (current !== latestRefresh) {
            return;
        }
        if (response.status === 403) {
            // Sessie verlopen: blijven proberen heeft geen zin.
            again = false;
            showError(result.message);
        } else if (result.status !== 'success') {
            throw new Error(result.message);
        } else {
            render(result.html);
            updateSidebar(result);
            timeText.textContent = result.time;
            if (result.waiting > waiting) {
                statusText.textContent = `Nieuwe oproep: ${plural(result.waiting, 'oproep wacht', 'oproepen wachten')}.`;
            }
            waiting = result.waiting;
            pill.textContent = 'Live · ververst elke 10 s';
            pill.classList.remove('is-offline');
            errorBox.hidden = true;
        }
    } catch (error) {
        if (current !== latestRefresh) {
            return;
        }
        showError(`Verversen is mislukt, laatste stand van ${timeText.textContent}. We proberen het opnieuw.`);
    }
    // Pas na het antwoord opnieuw plannen, zodat trage antwoorden zich niet opstapelen.
    if (again) {
        timer = setTimeout(refresh, INTERVAL);
    }
}

timer = setTimeout(refresh, INTERVAL);

// ---------- zijpaneel: pechverhelper uitsturen ----------

const panel = document.querySelector('#assign');
const panelNumber = document.querySelector('#assign-number');
const panelContent = document.querySelector('#assign-content');
const doneBox = document.querySelector('#assign-done');

let panelCall = null;

function panelMessage(message, className) {
    const text = document.createElement('p');
    text.className = className;
    text.textContent = message;
    panelContent.replaceChildren(text);
}

// Haalt de oproep en de beschikbare pechverhelpers op. Geeft true als het formulier er staat.
async function loadPanel(callId) {
    try {
        const response = await fetch(`${panel.dataset.panelUrl}?call_id=${callId}`, { signal: AbortSignal.timeout(INTERVAL) });
        const result = await response.json();
        if (callId !== panelCall) {
            return false;
        }
        if (result.status !== 'success') {
            panelMessage(result.message, 'alert alert-error');
            return false;
        }
        panelNumber.textContent = `OPROEP ${result.number}`;
        panelContent.innerHTML = result.html;
        panelContent.querySelector('input:checked')?.focus();
        return true;
    } catch (error) {
        if (callId === panelCall) {
            panelMessage('Het laden is mislukt. Sluit het paneel en probeer opnieuw.', 'alert alert-error');
        }
        return false;
    }
}

function openPanel(callId) {
    panelCall = callId;
    panelNumber.textContent = '';
    doneBox.hidden = true;
    panelMessage('Laden…', 'muted small');
    panel.showModal();
    loadPanel(callId);
}

function showPanelError(message) {
    const box = document.querySelector('#assign-error');
    box.textContent = message;
    box.hidden = false;
    box.scrollIntoView({ block: 'nearest' });
}

async function assignHelper(form) {
    const callId = panelCall;
    const button = form.querySelector('#assign-submit');
    const data = new FormData(form);
    data.append('call_id', callId);
    data.append('csrf', panel.dataset.csrf);
    button.disabled = true;

    try {
        const response = await fetch(panel.dataset.assignUrl, { method: 'POST', body: data });
        const result = await response.json();
        if (result.status === 'success') {
            doneBox.textContent = result.message;
            doneBox.hidden = false;
            if (callId === panelCall) {
                panel.close();
                doneBox.focus();
            }
            refresh();
            return;
        }
        if (callId !== panelCall) {
            return;
        }
        if (response.status === 409) {
            // De situatie is intussen veranderd: toon de nieuwe stand.
            refresh();
            if (await loadPanel(callId)) {
                showPanelError(result.message);
            }
            return;
        }
        showPanelError(result.message);
    } catch (error) {
        if (callId === panelCall) {
            showPanelError('Geen antwoord van de server. Kijk bij Lopend of de oproep al uitgestuurd is en probeer anders opnieuw.');
        }
    }
    button.disabled = false;
}

live.addEventListener('click', (event) => {
    const button = event.target.closest('[data-assign]');
    if (button) {
        openPanel(button.dataset.assign);
    }
});

panel.addEventListener('click', (event) => {
    // Een klik naast het paneel (op de achtergrond) komt op de dialog zelf terecht.
    if (event.target === panel || event.target.closest('[data-close]')) {
        panel.close();
    }
});

panel.addEventListener('close', () => {
    // Dit event komt iets later: is het paneel intussen opnieuw geopend, dan niets wissen.
    if (!panel.open) {
        panelCall = null;
    }
});

panel.addEventListener('change', (event) => {
    if (event.target.name === 'driver_id') {
        panel.querySelector('#assign-submit').textContent = `${event.target.dataset.name} uitsturen`;
    }
});

panel.addEventListener('submit', (event) => {
    event.preventDefault();
    assignHelper(event.target);
});
