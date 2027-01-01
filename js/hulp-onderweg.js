// Hulp onderweg: volgt de status van de oproep zonder de pagina te herladen (issue 49, Figma M1.6).
// De server stuurt het live gedeelte als HTML in JSON terug, dezelfde als bij een gewone paginalading.

const INTERVAL = 10000;

const track = document.querySelector('#track');
const pill = document.querySelector('#track-pill');
const stateText = document.querySelector('#track-state');
const errorBox = document.querySelector('#track-error');
const announce = document.querySelector('#track-announce');

let callStatus = track.dataset.status;

function showError(message) {
    stateText.textContent = 'Niet live';
    pill.classList.add('is-offline');
    errorBox.textContent = message;
    errorBox.hidden = false;
}

async function refresh() {
    let again = true;
    try {
        const response = await fetch(track.dataset.url, { signal: AbortSignal.timeout(INTERVAL) });
        const result = await response.json();

        if (response.status === 403 || response.status === 404) {
            // Uitgelogd of oproep weg: blijven proberen heeft geen zin.
            again = false;
            showError(result.message);
        } else if (result.status !== 'success') {
            throw new Error(result.message);
        } else {
            stateText.textContent = 'Live';
            pill.classList.remove('is-offline');
            errorBox.hidden = true;

            // Alleen hertekenen als er iets veranderd is.
            if (result.callStatus !== callStatus) {
                callStatus = result.callStatus;
                track.innerHTML = result.html;
                announce.textContent = result.headline;
            }
            again = result.open;
            pill.hidden = !result.open;
        }
    } catch (error) {
        showError('Verversen is mislukt. We proberen het opnieuw.');
    }
    // Pas na het antwoord opnieuw plannen, zodat trage antwoorden zich niet opstapelen.
    if (again) {
        setTimeout(refresh, INTERVAL);
    }
}

if (track.dataset.open === '1') {
    setTimeout(refresh, INTERVAL);
}
