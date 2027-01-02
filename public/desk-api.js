// Connects the existing desk pages to the JSON API with fetch.
// Forms keep working the old way when JavaScript is off; with JavaScript on,
// each submit calls the API and updates the page without a reload.
(() => {
    const main = document.querySelector('main');
    if (!main || typeof hotelApi === 'undefined') {
        return;
    }

    const STATUS_LABELS = {
        pending: 'Pending', confirmed: 'Confirmed', checked_in: 'Checked in',
        checked_out: 'Checked out', cancelled: 'Cancelled',
    };
    const STATUS_ACTIONS = {
        pending: [['confirmed', 'Confirm'], ['cancelled', 'Cancel']],
        confirmed: [['checked_in', 'Check In Guest'], ['cancelled', 'Cancel']],
        checked_in: [['checked_out', 'Check Out Guest']],
    };
    const isStaff = document.body.classList.contains('staff-page');

    const escapeHtml = (value) => String(value ?? '').replace(/[&<>"']/g, (c) => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;',
    })[c]);
    const money = (value) => Number(value).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    const reference = (id) => 'R-' + String(id).padStart(4, '0');
    const pill = (status) => `<span class="pill ${escapeHtml(status)}">${escapeHtml((STATUS_LABELS[status] ?? status).toUpperCase())}</span>`;
    const formData = (form) => Object.fromEntries(new FormData(form).entries());

    // Status banner at the top of the page, using the same styles as the server flash messages.
    function showMessage(kind, text) {
        let banner = main.querySelector('[data-api-message]');
        if (!banner) {
            banner = document.createElement('div');
            banner.dataset.apiMessage = '';
            main.prepend(banner);
        }
        banner.className = `flash ${kind}`;
        banner.setAttribute('role', kind === 'error' ? 'alert' : 'status');
        banner.textContent = text;
        banner.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
    }

    function setBusy(form, busy) {
        form.toggleAttribute('aria-busy', busy);
        form.querySelectorAll('button[type="submit"], button:not([type])').forEach((button) => {
            button.disabled = busy;
        });
    }

    // Runs an API call for a form: shows loading, then success or the API error message.
    async function submitWith(form, work) {
        setBusy(form, true);
        try {
            await work();
        } catch (error) {
            showMessage('error', error.status ? `${error.message} (HTTP ${error.status})` : error.message);
        } finally {
            setBusy(form, false);
        }
    }

    // ---------- Guests ----------
    const guestForm = main.querySelector('form input[name="action"][value="guest"]')?.form;

    function guestRow(guest) {
        return `<tr data-guest-id="${guest.id}"><td>${escapeHtml(guest.full_name)}</td><td>${escapeHtml(guest.email)}</td>` +
            `<td class="num">${escapeHtml(guest.phone || '')}</td>` +
            `<td class="actions"><button type="button" class="secondary small" data-guest-edit="${guest.id}">Edit</button> ` +
            `<button type="button" class="secondary small" data-guest-delete="${guest.id}">Delete</button></td></tr>`;
    }

    async function refreshGuests() {
        const result = await hotelApi.get('/guests');
        const tbody = main.querySelector('table tbody');
        tbody.innerHTML = result.data.length
            ? result.data.map(guestRow).join('')
            : '<tr><td colspan="4" class="empty-cell">No guests have been added yet.</td></tr>';
        const count = main.querySelector('.count');
        if (count) {
            count.textContent = result.data.length;
        }
        const pager = main.querySelector('.pager');
        if (pager) {
            pager.hidden = true;
        }
    }

    function resetGuestForm() {
        guestForm.reset();
        guestForm.querySelector('input[name="id"]')?.remove();
        guestForm.querySelector('button[type="submit"]').textContent = 'Add Guest';
        guestForm.closest('section').querySelector('h2').textContent = 'Add guest';
        guestForm.querySelector('[data-guest-cancel]')?.remove();
    }

    if (guestForm) {
        // Turn the server-rendered Edit links into buttons that load the guest into the form.
        main.querySelectorAll('table tbody tr').forEach((row) => {
            const link = row.querySelector('a[href*="edit="]');
            if (!link) {
                return;
            }
            const id = new URL(link.href).searchParams.get('edit');
            row.dataset.guestId = id;
            link.outerHTML = `<button type="button" class="secondary small" data-guest-edit="${id}">Edit</button> ` +
                `<button type="button" class="secondary small" data-guest-delete="${id}">Delete</button>`;
            row.lastElementChild.classList.add('actions');
        });

        guestForm.addEventListener('submit', (event) => {
            event.preventDefault();
            const values = formData(guestForm);
            const editing = Boolean(values.id);
            submitWith(guestForm, async () => {
                const body = { full_name: values.full_name, email: values.email, phone: values.phone };
                const result = editing
                    ? await hotelApi.put(`/guests/${values.id}`, body)
                    : await hotelApi.post('/guests', body);
                await refreshGuests();
                resetGuestForm();
                showMessage('ok', `${editing ? 'Guest updated' : 'Guest added'}: ${result.data.full_name}.`);
            });
        });

        main.addEventListener('click', async (event) => {
            const edit = event.target.closest('[data-guest-edit]');
            const remove = event.target.closest('[data-guest-delete]');
            if (edit) {
                try {
                    const { data } = await hotelApi.get(`/guests/${edit.dataset.guestEdit}`);
                    resetGuestForm();
                    const idField = document.createElement('input');
                    idField.type = 'hidden';
                    idField.name = 'id';
                    idField.value = data.id;
                    guestForm.append(idField);
                    guestForm.elements.full_name.value = data.full_name;
                    guestForm.elements.email.value = data.email;
                    guestForm.elements.phone.value = data.phone ?? '';
                    guestForm.querySelector('button[type="submit"]').textContent = 'Save Guest';
                    guestForm.closest('section').querySelector('h2').textContent = 'Edit guest';
                    const cancel = document.createElement('button');
                    cancel.type = 'button';
                    cancel.className = 'secondary';
                    cancel.dataset.guestCancel = '';
                    cancel.textContent = 'Cancel';
                    guestForm.append(cancel);
                    guestForm.elements.full_name.focus();
                } catch (error) {
                    showMessage('error', error.message);
                }
            }
            if (event.target.closest('[data-guest-cancel]')) {
                resetGuestForm();
            }
            if (remove) {
                const row = remove.closest('tr');
                const name = row.children[0].textContent;
                if (!window.confirm(`Delete ${name}? This only works if the guest has no reservations.`)) {
                    return;
                }
                remove.disabled = true;
                try {
                    await hotelApi.delete(`/guests/${remove.dataset.guestDelete}`);
                    await refreshGuests();
                    showMessage('ok', `Guest deleted: ${name}.`);
                } catch (error) {
                    remove.disabled = false;
                    showMessage('error', error.status ? `${error.message} (HTTP ${error.status})` : error.message);
                }
            }
        });
    }

    // ---------- Reservations: status changes and cancellation ----------
    function actionButtons(reservation) {
        const actions = STATUS_ACTIONS[reservation.status] ?? [];
        return actions
            .filter(([target]) => isStaff || target === 'cancelled')
            .map(([target, label]) => `<button type="button" class="${target === 'cancelled' ? 'secondary ' : ''}small" ` +
                `data-reservation-status="${target}" data-reservation-id="${reservation.id}">${label}</button>`)
            .join(' ');
    }

    function updateReservationRow(reservation) {
        const row = document.getElementById(`reservation-${reservation.id}`);
        if (!row) {
            return;
        }
        const cells = row.children;
        cells[cells.length - 2].innerHTML = pill(reservation.status);
        cells[cells.length - 1].innerHTML = actionButtons(reservation);
    }

    // Replace the server-rendered status forms with buttons that call the API.
    main.querySelectorAll('form input[name="action"][value="status"]').forEach((input) => {
        const form = input.form;
        const button = form.querySelector('button[name="status"]');
        const replacement = document.createElement('button');
        replacement.type = 'button';
        replacement.className = button.className;
        replacement.textContent = button.textContent;
        replacement.dataset.reservationStatus = button.value;
        replacement.dataset.reservationId = form.elements.id.value;
        form.replaceWith(replacement);
    });

    main.addEventListener('click', async (event) => {
        const button = event.target.closest('[data-reservation-status]');
        if (!button) {
            return;
        }
        const id = button.dataset.reservationId;
        const status = button.dataset.reservationStatus;
        button.disabled = true;
        try {
            // Cancelling uses DELETE; confirm, check in and check out use PATCH.
            const result = status === 'cancelled'
                ? await hotelApi.delete(`/reservations/${id}`)
                : await hotelApi.patch(`/reservations/${id}/status`, { status });
            updateReservationRow(result.data);
            showMessage('ok', `Reservation ${reference(id)} updated to ${STATUS_LABELS[status].toLowerCase()}.`);
        } catch (error) {
            button.disabled = false;
            showMessage('error', error.status ? `${error.message} (HTTP ${error.status})` : error.message);
        }
    });

    const deskReservations = document.querySelector('#desk-reservations');

    function reservationRows(reservations) {
        return reservations.length
            ? reservations.map((r) => `<tr id="reservation-${Number(r.id)}">
                <td class="num">${escapeHtml(reference(r.id))}</td>
                ${isStaff ? `<td>${escapeHtml(r.guest_name)}</td>` : ''}
                <td class="num">${escapeHtml(r.room_number)}</td>
                <td class="num">${escapeHtml(r.arrival)}</td>
                <td class="num">${escapeHtml(r.departure)}</td>
                <td class="num r">${escapeHtml(r.party_size)}</td>
                <td class="num r">${money(r.estimated_stay_total)}</td>
                <td>${pill(r.status)}</td>
                <td class="actions">${actionButtons(r)}</td>
              </tr>`).join('')
            : `<tr><td colspan="${isStaff ? 9 : 8}" class="empty-cell">No reservations to show.</td></tr>`;
    }

    async function refreshDeskReservations() {
        const result = await hotelApi.get('/reservations');
        const active = result.data.filter((r) => ['pending', 'confirmed', 'checked_in'].includes(r.status));
        deskReservations.querySelector('tbody').innerHTML = reservationRows(active);
        deskReservations.querySelector('.count').textContent = active.length;
    }

    if (deskReservations) {
        const refresh = document.createElement('button');
        refresh.type = 'button';
        refresh.className = 'secondary small';
        refresh.textContent = 'Refresh reservations';
        refresh.style.marginBottom = '12px';
        deskReservations.querySelector('h2').after(refresh);
        refresh.addEventListener('click', async () => {
            refresh.disabled = true;
            showMessage('ok', 'Loading reservations…');
            try {
                await refreshDeskReservations();
                main.querySelector('[data-api-message]')?.remove();
            } catch (error) {
                showMessage('error', error.status ? `${error.message} (HTTP ${error.status})` : error.message);
            } finally {
                refresh.disabled = false;
            }
        });
    }

    const reservationFilters = main.querySelector('form.filters[action="reservations.php"]');
    if (reservationFilters) {
        reservationFilters.addEventListener('submit', (event) => {
            event.preventDefault();
            const values = formData(reservationFilters);
            submitWith(reservationFilters, async () => {
                showMessage('ok', 'Loading reservations…');
                const query = new URLSearchParams({ status: values.status, q: values.q }).toString();
                const result = await hotelApi.get(`/reservations?${query}`);
                main.querySelector('table tbody').innerHTML = reservationRows(result.data);
                const pager = main.querySelector('.pager');
                if (pager) {
                    const summary = document.createElement('span');
                    summary.className = 'num';
                    summary.textContent = `${result.data.length} reservation${result.data.length === 1 ? '' : 's'}`;
                    pager.replaceChildren(summary);
                }
                main.querySelector('[data-api-message]')?.remove();
            });
        });
    }

    // ---------- Booking: availability search and new reservations ----------
    const availabilityForm = document.querySelector('#availability-form');
    let checkedStay = null;

    function nightsBetween(arrival, departure) {
        return Math.max(1, Math.round((Date.parse(departure) - Date.parse(arrival)) / 86400000));
    }

    async function renderAvailability(stay) {
        const query = new URLSearchParams(stay).toString();
        const result = await hotelApi.get(`/rooms/availability?${query}`);
        const rooms = result.data;
        const nights = nightsBetween(stay.arrival, stay.departure);
        checkedStay = stay;

        let guests = [];
        if (isStaff) {
            guests = (await hotelApi.get('/guests')).data;
        }
        const rows = rooms.map((room) => `<tr>
            <td><input type="radio" name="room_id" value="${room.id}" id="room-${room.id}" required aria-label="Select room ${escapeHtml(room.room_number)}"></td>
            <td class="num"><label for="room-${room.id}">${escapeHtml(room.room_number)}</label></td>
            <td>${escapeHtml(room.room_type)}</td>
            <td class="num r">${escapeHtml(room.capacity)}</td>
            <td class="num r">${money(room.nightly_rate)}</td>
            <td class="num r">${money(room.nightly_rate * nights)}</td></tr>`).join('');

        let body;
        if (!rooms.length) {
            body = '<p class="empty" data-checked-result>No rooms match these dates and party size.</p>';
        } else if (isStaff && !guests.length) {
            body = '<p class="empty" data-checked-result><a href="guests.php">Add a guest</a> before creating a reservation.</p>';
        } else {
            body = `<div class="table-frame" tabindex="0" role="region" aria-label="Available rooms" data-checked-result><table>
                <thead><tr><th scope="col"><span class="visually-hidden">Select</span></th><th scope="col">Room</th><th scope="col">Type</th><th scope="col" class="r">Max guests</th><th scope="col" class="r">Rate / night</th><th scope="col" class="r">Est. total</th></tr></thead>
                <tbody>${rows}</tbody></table></div>`;
        }

        let confirm = '';
        if (rooms.length && !(isStaff && !guests.length)) {
            const guestPicker = isStaff
                ? `<label>Find guest<input type="search" id="guest-filter" placeholder="Name or email" autocomplete="off"></label>
                   <label>Guest<select name="guest_id" id="guest-select" required><option value="">Select guest</option>
                   ${guests.map((g) => `<option value="${g.id}">${escapeHtml(g.full_name)} (${escapeHtml(g.email)})</option>`).join('')}</select></label>`
                : '';
            confirm = `<section class="panel" data-checked-result><h2>3. Confirm booking</h2><div class="fields inline-fields">
                ${guestPicker}<button type="submit"><span class="button-label">Confirm Booking</span></button></div></section>`;
        }

        const wrapper = document.createElement('form');
        wrapper.id = 'reservation-form';
        wrapper.className = 'stack';
        wrapper.dataset.apiBook = '';
        wrapper.innerHTML = `<section class="panel"><h2>2. Select a room <span class="count num">${rooms.length} found · ${nights} night${nights === 1 ? '' : 's'}</span></h2>
            <p id="availability-stale" class="flash error" role="status" hidden>Stay details changed. Search again to choose a room.</p>${body}</section>${confirm}`;

        const firstPanel = availabilityForm.closest('section');
        let next = firstPanel.nextElementSibling;
        while (next) {
            const after = next.nextElementSibling;
            if (next !== deskReservations) {
                next.remove();
            }
            next = after;
        }
        firstPanel.after(wrapper);
        bindGuestFilter();
    }

    function bindGuestFilter() {
        const filter = document.querySelector('#guest-filter');
        const select = document.querySelector('#guest-select');
        if (!filter || !select) {
            return;
        }
        filter.addEventListener('input', () => {
            const needle = filter.value.trim().toLowerCase();
            for (const option of select.options) {
                option.hidden = option.value !== '' && !option.text.toLowerCase().includes(needle);
            }
        });
    }

    if (availabilityForm) {
        availabilityForm.addEventListener('submit', (event) => {
            event.preventDefault();
            event.stopImmediatePropagation();
            const values = formData(availabilityForm);
            const stay = { arrival: values.arrival, departure: values.departure, party_size: values.party_size };
            submitWith(availabilityForm, async () => {
                try {
                    await renderAvailability(stay);
                    main.querySelector('[data-api-message]')?.remove();
                } finally {
                    availabilityForm.querySelector('.button-label').textContent = 'Search Availability';
                }
            });
        });

        main.addEventListener('submit', (event) => {
            const form = event.target.closest('#reservation-form');
            if (!form) {
                return;
            }
            event.preventDefault();
            event.stopImmediatePropagation();
            const values = formData(form);
            const stay = checkedStay ?? {
                arrival: form.elements.arrival?.value,
                departure: form.elements.departure?.value,
                party_size: form.elements.party_size?.value,
            };
            if (!stay.arrival) {
                form.submit();
                return;
            }
            submitWith(form, async () => {
                const body = { ...stay, room_id: values.room_id };
                if (isStaff) {
                    body.guest_id = values.guest_id;
                }
                const result = await hotelApi.post('/reservations', body);
                showMessage('ok', `Reservation ${result.data.reference} created and pending confirmation.`);
                await renderAvailability(stay);
                if (deskReservations) {
                    await refreshDeskReservations();
                }
            });
        });
    }

    // ---------- Rooms and room types (staff) ----------
    main.querySelectorAll('form input[name="action"][value="room"], form input[name="action"][value="room_type"]').forEach((input) => {
        const form = input.form;
        const kind = input.value;
        form.addEventListener('submit', (event) => {
            event.preventDefault();
            const values = formData(form);
            submitWith(form, async () => {
                let result;
                if (kind === 'room') {
                    const body = { room_number: values.room_number, room_type_id: values.room_type_id,
                        floor: values.floor, service_status: values.service_status };
                    result = values.id ? await hotelApi.put(`/rooms/${values.id}`, body) : await hotelApi.post('/rooms', body);
                    showMessage('ok', `Room ${values.id ? 'updated' : 'added'}: ${result.data.room_number}. Reload to see it in the list.`);
                } else {
                    const body = { name: values.name, description: values.description, capacity: values.capacity, nightly_rate: values.nightly_rate };
                    result = values.id ? await hotelApi.put(`/room-types/${values.id}`, body) : await hotelApi.post('/room-types', body);
                    showMessage('ok', `Room type ${values.id ? 'updated' : 'added'}: ${result.data.name}. Reload to see it in the list.`);
                }
                if (!values.id) {
                    form.reset();
                }
            });
        });
    });

    // ---------- Payments ----------
    const paymentForm = main.querySelector('form input[name="action"][value="payment"]')?.form;
    if (paymentForm) {
        paymentForm.addEventListener('submit', (event) => {
            event.preventDefault();
            const values = formData(paymentForm);
            submitWith(paymentForm, async () => {
                const result = await hotelApi.post(`/reservations/${values.reservation_id}/payments`, {
                    amount: values.amount, method: values.method, outcome: values.outcome, request_token: values.request_token,
                });
                showMessage('ok', `${values.outcome === 'failed' ? 'Mock payment failure recorded' : 'Mock payment recorded'}. ` +
                    `Balance for ${result.data.reference}: PHP ${money(result.data.balance)}. Reload to refresh the history.`);
            });
        });
    }
})();
