const availabilityForm = document.querySelector('#availability-form');
const reservationForm = document.querySelector('#reservation-form');
const availabilityResult = document.querySelector('#availability-result');
const staleMessage = document.querySelector('#availability-stale');
const stayFields = ['arrival', 'departure', 'party_size'].map((name) => availabilityForm.elements.namedItem(name));
const checkedValues = stayFields.map((field) => field.defaultValue);

function invalidateAvailability() {
    if (!availabilityResult || !stayFields.some((field, index) => field.value !== checkedValues[index])) {
        return;
    }

    availabilityResult.hidden = true;
    staleMessage.hidden = false;
    document.querySelector('[data-checked-result]')?.setAttribute('hidden', '');
    if (reservationForm) {
        reservationForm.elements.namedItem('room_id').value = '';
        reservationForm.querySelector('fieldset').disabled = true;
    }
}

for (const field of stayFields) {
    field.readOnly = false;
    field.addEventListener('input', invalidateAvailability);
    field.addEventListener('change', invalidateAvailability);
}

for (const form of [availabilityForm, reservationForm].filter(Boolean)) {
    const button = form.querySelector('button[type="submit"]');
    const label = button.querySelector('.button-label');
    const idleText = label.textContent;

    form.addEventListener('submit', () => {
        form.setAttribute('aria-busy', 'true');
        label.textContent = form.dataset.submitting;
        button.disabled = true;
    });

    window.addEventListener('pageshow', () => {
        form.removeAttribute('aria-busy');
        label.textContent = idleText;
        button.disabled = false;
        invalidateAvailability();
    });
}
