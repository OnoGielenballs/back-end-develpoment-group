// Pech melden in 3 stappen zonder de pagina te herladen (issue 2.2, Figma K05–K07).

const form = document.querySelector('#call-form');
const steps = form.querySelectorAll('[data-step]');
const bars = form.querySelectorAll('.steps-bar span');
const stepNumber = form.querySelector('[data-step-number]');
const errorBox = form.querySelector('[data-error]');
const nextButton = form.querySelector('[data-next]');
const submitButton = form.querySelector('[data-submit]');
const backLink = form.querySelector('[data-back]');
let current = 1;

function showError(message) {
    errorBox.textContent = message;
    errorBox.hidden = !message;
}

function checkedLabel(name) {
    const input = form.querySelector(`input[name="${name}"]:checked`);
    return input ? input.dataset.label : '';
}

// Elke stap controleren voor je verder mag.
function validate(step) {
    if (step === 1 && !form.querySelector('input[name="problem_type"]:checked')) {
        return 'Kies wat er aan de hand is.';
    }
    if (step === 2) {
        if (form.elements.location.value.trim() === '') {
            return 'Vul in waar je staat.';
        }
        if (!form.querySelector('input[name="vehicle_id"]:checked')) {
            return 'Kies je voertuig.';
        }
    }
    return '';
}

function fillSummary() {
    form.querySelector('[data-summary="problem_type"]').textContent = checkedLabel('problem_type');
    form.querySelector('[data-summary="location"]').textContent = form.elements.location.value.trim();
    form.querySelector('[data-summary="vehicle_id"]').textContent = checkedLabel('vehicle_id');
    form.querySelector('[data-summary="photo"]').textContent = photoInput.files.length ? 'Toegevoegd' : 'Geen';
}

function goTo(step) {
    current = step;
    steps.forEach((section) => { section.hidden = Number(section.dataset.step) !== step; });
    bars.forEach((bar, i) => bar.classList.toggle('is-done', i < step));
    stepNumber.textContent = step;
    nextButton.hidden = step === 3;
    submitButton.hidden = step !== 3;
    showError('');
    if (step === 3) {
        fillSummary();
    }
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

nextButton.addEventListener('click', () => {
    const error = validate(current);
    if (error) {
        showError(error);
        return;
    }
    goTo(current + 1);
});

// Terugknop: vorige stap, of terug naar home in stap 1.
backLink.addEventListener('click', (event) => {
    if (current > 1) {
        event.preventDefault();
        goTo(current - 1);
    }
});

form.querySelectorAll('[data-goto]').forEach((button) => {
    button.addEventListener('click', () => goTo(Number(button.dataset.goto)));
});

// Locatie opvragen via de gps van de gsm.
const gpsButton = form.querySelector('[data-gps]');
const gpsStatus = form.querySelector('[data-gps-status]');
gpsButton.addEventListener('click', () => {
    if (!navigator.geolocation) {
        gpsStatus.textContent = 'Je toestel kan je locatie niet doorgeven. Typ je adres.';
        return;
    }
    gpsStatus.textContent = 'Locatie zoeken…';
    navigator.geolocation.getCurrentPosition(async (position) => {
        const { latitude, longitude, accuracy } = position.coords;
        const coords = `${latitude.toFixed(5)}, ${longitude.toFixed(5)}`;
        try {
            const url = `https://nominatim.openstreetmap.org/reverse?format=json&lat=${latitude}&lon=${longitude}&zoom=18&accept-language=nl`;
            const result = await (await fetch(url)).json();
            const a = result.address || {};
            const street = [a.road, a.house_number].filter(Boolean).join(' ');
            const city = [a.postcode, a.city || a.town || a.village].filter(Boolean).join(' ');
            form.elements.location.value = [street, city].filter(Boolean).join(', ') || coords;
        } catch (error) {
            form.elements.location.value = coords;
        }
        gpsStatus.textContent = `Via gps, tot ${Math.round(accuracy)} m nauwkeurig`;
    }, () => {
        gpsStatus.textContent = 'Locatie niet gevonden. Typ je adres.';
    });
});

// Optionele foto: meteen controleren en tonen (issue #27). De server controleert opnieuw.
const photoField = form.querySelector('[data-photo]');
const photoInput = form.elements.photo;
const photoPreview = form.querySelector('[data-photo-preview]');
const photoImage = photoPreview.querySelector('img');
const photoError = form.querySelector('[data-photo-error]');

function showPhoto(error = '') {
    URL.revokeObjectURL(photoImage.src);
    photoImage.removeAttribute('src');
    if (error) {
        photoInput.value = '';
    }
    const file = photoInput.files[0];
    if (file) {
        photoImage.src = URL.createObjectURL(file);
        form.querySelector('[data-photo-name]').textContent = file.name;
    }
    photoPreview.hidden = !file;
    photoError.textContent = error;
    photoError.hidden = !error;
}

photoInput.addEventListener('change', () => {
    const file = photoInput.files[0];
    if (file && !photoInput.accept.split(',').includes(file.type)) {
        showPhoto('Kies een foto (JPG, PNG of WebP).');
    } else if (file && file.size > Number(photoField.dataset.max)) {
        showPhoto('Je foto is te groot (maximaal 8 MB).');
    } else {
        showPhoto();
    }
});

form.querySelector('[data-photo-remove]').addEventListener('click', () => {
    photoInput.value = '';
    showPhoto();
});

// Pop-up bij de 4e of latere oproep (Figma M1.5): pas na akkoord versturen.
const extraDialog = form.querySelector('[data-extra-dialog]');
const acceptInput = form.elements.accept_extra;

function askExtra() {
    extraDialog.showModal();
}

form.querySelector('[data-extra-cancel]').addEventListener('click', () => {
    acceptInput.value = '0';
    extraDialog.close();
});

form.querySelector('[data-extra-accept]').addEventListener('click', () => {
    acceptInput.value = '1';
    extraDialog.close();
    send();
});

// Stap 3: oproep versturen zonder herladen.
async function send() {
    submitButton.disabled = true;
    submitButton.textContent = 'Versturen…';
    showError('');

    try {
        const response = await fetch(form.dataset.url, { method: 'POST', body: new FormData(form) });
        const result = await response.json();

        if (result.status === 'success') {
            window.location.href = result.redirect;
            return;
        }
        if (result.status === 'confirm') {
            // De server ziet een extra oproep die nog niet bevestigd is (bv. teller veranderd sinds het laden).
            form.dataset.extra = '1';
            acceptInput.value = '0';
            askExtra();
        } else {
            showError(result.message);
        }
    } catch (error) {
        showError('Er ging iets mis. Probeer opnieuw of bel ons.');
    }
    submitButton.disabled = false;
    submitButton.textContent = 'Bevestig oproep';
}

form.addEventListener('submit', (event) => {
    event.preventDefault();
    if (form.dataset.extra === '1' && acceptInput.value !== '1') {
        askExtra();
        return;
    }
    send();
});
