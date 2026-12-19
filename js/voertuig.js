// Toont de nummerplaat in het groot terwijl de klant typt (issue #16, Figma M1.12).
// De echte controle gebeurt op de server (Vehicle::setPlate).

const plateInput = document.querySelector('#vehicle-form [name="plate"]');
const platePreview = document.querySelector('[data-plate-preview]');

function showPlate() {
    const plate = plateInput.value.toUpperCase().replace(/[\s-]/g, '');
    // 1ABC123 → 1-ABC-123, ook als de plaat nog niet volledig is.
    platePreview.textContent = plate.replace(/^(\d)([A-Z]{1,3})(\d*)$/, (match, index, letters, digits) =>
        [index, letters, digits].filter(Boolean).join('-')) || '1-ABC-123';
}

plateInput.addEventListener('input', showPlate);
showPlate();
