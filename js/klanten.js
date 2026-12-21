// Klantenlijst: zoeken, filteren en bladeren zonder de pagina te herladen (issue 1.7).
// De server stuurt de tabel als HTML in JSON terug, dezelfde als bij een gewone paginalading.

const searchForm = document.querySelector('#customer-search');
const list = document.querySelector('#customer-list');
const errorBox = document.querySelector('#customer-error');
const countText = document.querySelector('#customer-count');

let timer = null;
let controller = null;

async function loadCustomers(params) {
    clearTimeout(timer);
    // Een vorige zoekopdracht die nog loopt stoppen, zodat een traag antwoord het nieuwste niet overschrijft.
    controller?.abort();
    controller = new AbortController();
    const { signal } = controller;
    list.setAttribute('aria-busy', 'true');

    try {
        const response = await fetch(`${searchForm.dataset.url}?${params}`, { signal });
        const result = await response.json();
        if (result.status !== 'success') {
            throw new Error(result.message);
        }

        // De tabel wordt vervangen: de focus terugzetten op dezelfde pil of knop.
        const focused = list.contains(document.activeElement) ? document.activeElement.dataset.listLink : null;
        list.innerHTML = result.html;
        if (focused) {
            (list.querySelector(`[data-list-link="${focused}"]`) ?? list.querySelector('.pill.active')).focus();
        }

        countText.textContent = result.total === 1 ? '1 klant gevonden' : `${result.total} klanten gevonden`;
        errorBox.hidden = true;
        history.replaceState(null, '', `klanten.php${params.size ? `?${params}` : ''}`);
    } catch (error) {
        if (signal.aborted) {
            return;
        }
        // Netwerkfout of geen JSON: een eigen melding, geen technische tekst.
        const technical = error instanceof TypeError || error instanceof SyntaxError;
        errorBox.textContent = technical || !error.message ? 'Er ging iets mis. Probeer opnieuw.' : error.message;
        errorBox.hidden = false;
    }
    list.removeAttribute('aria-busy');
}

function searchFromForm() {
    const params = new URLSearchParams();
    const query = searchForm.elements.q.value.trim();
    const status = searchForm.elements.status.value;
    if (query) {
        params.set('q', query);
    }
    if (status !== 'alle') {
        params.set('status', status);
    }
    loadCustomers(params);
}

searchForm.elements.q.addEventListener('input', () => {
    clearTimeout(timer);
    timer = setTimeout(searchFromForm, 250);
});

searchForm.addEventListener('submit', (event) => {
    event.preventDefault();
    searchFromForm();
});

list.addEventListener('click', (event) => {
    const link = event.target.closest('[data-list-link]');
    // Ctrl/cmd-klik opent gewoon een nieuw tabblad.
    if (!link || event.ctrlKey || event.metaKey || event.shiftKey) {
        return;
    }
    event.preventDefault();
    const params = new URL(link.href).searchParams;
    // Wat er nu in het zoekveld staat telt, ook als die zoekopdracht nog niet verstuurd was.
    const query = searchForm.elements.q.value.trim();
    if (query !== (params.get('q') ?? '')) {
        params.delete('page');
    }
    query ? params.set('q', query) : params.delete('q');
    searchForm.elements.status.value = params.get('status') ?? 'alle';
    loadCustomers(params);
});
