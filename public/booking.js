const availabilityForm = document.querySelector('#availability-form');
const reservationForm = document.querySelector('#reservation-form');
const staleMessage = document.querySelector('#availability-stale');

if (availabilityForm) {
    const stayFields = ['arrival', 'departure', 'party_size'].map((name) => availabilityForm.elements.namedItem(name));
    const checkedValues = stayFields.map((field) => field.defaultValue);

    // Changing the stay details after a search invalidates the results until the search is repeated.
    const invalidateAvailability = () => {
        if (!reservationForm || !stayFields.some((field, index) => field.value !== checkedValues[index])) {
            return;
        }
        if (staleMessage) {
            staleMessage.hidden = false;
        }
        document.querySelectorAll('[data-checked-result]').forEach((element) => element.setAttribute('hidden', ''));
        reservationForm.querySelectorAll('input[name="room_id"]').forEach((radio) => { radio.checked = false; });
        reservationForm.querySelectorAll('button[type="submit"]').forEach((button) => { button.disabled = true; });
    };

    for (const field of stayFields) {
        field.readOnly = false;
        field.addEventListener('input', invalidateAvailability);
        field.addEventListener('change', invalidateAvailability);
    }

    for (const form of [availabilityForm, reservationForm].filter(Boolean)) {
        const button = form.querySelector('button[type="submit"]');
        const label = button?.querySelector('.button-label');
        if (!button || !label) {
            continue;
        }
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
}

// Staff: filter the guest dropdown by typing a name or email.
const guestFilter = document.querySelector('#guest-filter');
const guestSelect = document.querySelector('#guest-select');
if (guestFilter && guestSelect) {
    guestFilter.addEventListener('input', () => {
        const needle = guestFilter.value.trim().toLowerCase();
        for (const option of guestSelect.options) {
            option.hidden = option.value !== '' && !option.text.toLowerCase().includes(needle);
        }
        const visible = [...guestSelect.options].filter((option) => option.value !== '' && !option.hidden);
        if (needle !== '' && visible.length > 0) {
            guestSelect.value = visible[0].value;
        }
    });
}
