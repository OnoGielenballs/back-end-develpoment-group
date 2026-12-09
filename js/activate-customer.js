// Klant activeren zonder de pagina te herladen (issue 1.6).
// Werkt op elke knop met data-activate-customer="<id>", ook in de klantenlijst.
//
// <button data-activate-customer="5" data-csrf="...">Activeren</button>
// <span data-status-for="5">niet actief</span>   (optioneel, wordt aangepast)
// <div data-feedback-for="5"></div>              (optioneel, toont de melding)

document.querySelectorAll('[data-activate-customer]').forEach((button) => {
    button.addEventListener('click', async () => {
        const customerId = button.dataset.activateCustomer;
        const status = document.querySelector(`[data-status-for="${customerId}"]`);
        const feedback = document.querySelector(`[data-feedback-for="${customerId}"]`);

        const formData = new FormData();
        formData.append('customer_id', customerId);
        formData.append('csrf', button.dataset.csrf);

        button.disabled = true;
        button.textContent = 'Bezig…';

        try {
            const response = await fetch(button.dataset.url, { method: 'POST', body: formData });
            const result = await response.json();

            if (result.status === 'success') {
                button.remove();
                if (status) {
                    status.textContent = `actief tot ${result.endDate}`;
                    status.className = 'badge badge-afgesloten';
                }
                showFeedback(feedback, result.message, 'alert-success');
            } else {
                button.disabled = false;
                button.textContent = 'Activeren';
                showFeedback(feedback, result.message, 'alert-error');
            }
        } catch (error) {
            button.disabled = false;
            button.textContent = 'Activeren';
            showFeedback(feedback, 'Er ging iets mis. Probeer opnieuw.', 'alert-error');
        }
    });
});

function showFeedback(element, message, type) {
    if (!element) {
        return;
    }
    element.textContent = message;
    element.className = `alert ${type}`;
}
