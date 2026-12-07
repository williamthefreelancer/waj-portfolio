(() => {
	const cfg = window.wajPortfolioCalendar || {};
	const ajaxUrl = cfg.ajaxUrl || '';
	const nonce = cfg.nonce || '';
	const i18n = cfg.i18n || {};

	const showResult = (root, message, ok) => {
		const el = root.querySelector('[data-waj-cal-result]');
		if (!(el instanceof HTMLElement)) {
			return;
		}
		el.hidden = false;
		el.textContent = message;
		el.classList.toggle('is-ok', !!ok);
		el.classList.toggle('is-err', !ok);
	};

	const setStatus = (root, message) => {
		const el = root.querySelector('[data-waj-cal-status]');
		if (el instanceof HTMLElement) {
			el.textContent = message;
			el.hidden = false;
		}
	};

	const loadSlots = async (root) => {
		const dateInput = root.querySelector('[data-waj-cal-date]');
		const slotsEl = root.querySelector('[data-waj-cal-slots]');
		const submit = root.querySelector('[data-waj-cal-submit]');
		if (!(slotsEl instanceof HTMLElement)) {
			return;
		}

		root.dataset.wajSelectedStart = '';
		root.dataset.wajSelectedEnd = '';
		if (submit instanceof HTMLButtonElement) {
			submit.disabled = true;
		}

		setStatus(root, i18n.loading || 'Loading times…');
		const date = dateInput instanceof HTMLInputElement ? dateInput.value : '';
		const url = new URL(ajaxUrl, window.location.origin);
		url.searchParams.set('action', 'waj_calendar_slots');
		url.searchParams.set('nonce', nonce);
		if (date) {
			url.searchParams.set('date', date);
		}

		try {
			const res = await fetch(url.toString(), { credentials: 'same-origin' });
			const json = await res.json();
			const slots = json?.data?.slots || [];

			slotsEl.querySelectorAll('[data-waj-cal-slot]').forEach((n) => n.remove());

			if (!slots.length) {
				setStatus(root, i18n.noSlots || 'No open times.');
				return;
			}

			const status = root.querySelector('[data-waj-cal-status]');
			if (status instanceof HTMLElement) {
				status.hidden = true;
			}

			slots.forEach((slot) => {
				const btn = document.createElement('button');
				btn.type = 'button';
				btn.className = 'waj-calendar__slot';
				btn.setAttribute('role', 'option');
				btn.dataset.wajCalSlot = '1';
				btn.dataset.start = slot.start || '';
				btn.dataset.end = slot.end || '';
				btn.textContent = slot.time || slot.label || slot.start;
				btn.addEventListener('click', () => {
					slotsEl.querySelectorAll('.waj-calendar__slot').forEach((el) => {
						el.classList.remove('is-selected');
						el.setAttribute('aria-selected', 'false');
					});
					btn.classList.add('is-selected');
					btn.setAttribute('aria-selected', 'true');
					root.dataset.wajSelectedStart = btn.dataset.start || '';
					root.dataset.wajSelectedEnd = btn.dataset.end || '';
					if (submit instanceof HTMLButtonElement) {
						submit.disabled = false;
					}
				});
				slotsEl.appendChild(btn);
			});
		} catch (err) {
			setStatus(root, i18n.error || 'Could not load times.');
		}
	};

	const readLead = (root) => {
		const showLead = root.dataset.wajShowLead === '1';
		const nameEl = root.querySelector('[data-waj-cal-name]');
		const emailEl = root.querySelector('[data-waj-cal-email]');
		const phoneEl = root.querySelector('[data-waj-cal-phone]');
		const companyEl = root.querySelector('[data-waj-cal-company]');

		if (showLead) {
			return {
				name: nameEl instanceof HTMLInputElement ? nameEl.value.trim() : '',
				email: emailEl instanceof HTMLInputElement ? emailEl.value.trim() : '',
				phone: phoneEl instanceof HTMLInputElement ? phoneEl.value.trim() : '',
				company: companyEl instanceof HTMLInputElement ? companyEl.value.trim() : '',
			};
		}

		const form = document.querySelector('form[data-waj-form="contact"]');
		const first = form?.querySelector('input[name="first_name"]');
		const last = form?.querySelector('input[name="last_name"]');
		const email = form?.querySelector('input[name="email"]');
		const phone = form?.querySelector('input[name="phone"]');
		const company = form?.querySelector('input[name="company"]');
		const interest = form?.querySelector('select[name="service_interest"]');
		const notes = form?.querySelector('textarea[name="message"]');
		const firstVal = first instanceof HTMLInputElement ? first.value.trim() : '';
		const lastVal = last instanceof HTMLInputElement ? last.value.trim() : '';
		return {
			name: [firstVal, lastVal].filter(Boolean).join(' '),
			email: email instanceof HTMLInputElement ? email.value.trim() : '',
			phone: phone instanceof HTMLInputElement ? phone.value.trim() : '',
			company: company instanceof HTMLInputElement ? company.value.trim() : '',
			service_interest: interest instanceof HTMLSelectElement ? interest.value : '',
			notes: notes instanceof HTMLTextAreaElement ? notes.value.trim() : '',
		};
	};

	const book = async (root) => {
		const start = root.dataset.wajSelectedStart || '';
		const end = root.dataset.wajSelectedEnd || '';
		const providerEl = root.querySelector('[data-waj-cal-provider]');
		const provider = providerEl instanceof HTMLSelectElement ? providerEl.value : (cfg.defaultProvider || 'meet');
		const lead = readLead(root);
		const submit = root.querySelector('[data-waj-cal-submit]');

		if (!start || !end) {
			showResult(root, i18n.pickSlot || 'Pick a time', false);
			return;
		}
		if (!lead.name || !lead.email) {
			showResult(root, 'Add your name and email to confirm.', false);
			return;
		}

		if (submit instanceof HTMLButtonElement) {
			submit.disabled = true;
			submit.dataset.wajLabel = submit.textContent || '';
			submit.textContent = i18n.booking || 'Booking…';
		}

		const body = new FormData();
		body.set('action', 'waj_calendar_book');
		body.set('nonce', nonce);
		body.set('name', lead.name);
		body.set('email', lead.email);
		body.set('phone', lead.phone || '');
		body.set('company', lead.company || '');
		body.set('service_interest', lead.service_interest || '');
		body.set('notes', lead.notes || '');
		body.set('starts_at', start);
		body.set('ends_at', end);
		body.set('provider', provider);

		try {
			const res = await fetch(ajaxUrl, { method: 'POST', body, credentials: 'same-origin' });
			const json = await res.json();
			if (!json?.success) {
				showResult(root, json?.data?.message || i18n.error || 'Could not book.', false);
				return;
			}
			const join = json.data.join_url || '';
			let msg = json.data.message || i18n.booked || 'Booked.';
			if (join) {
				msg += ' Join: ' + join;
			}
			showResult(root, msg, true);
			if (join) {
				const link = document.createElement('a');
				link.href = join;
				link.target = '_blank';
				link.rel = 'noopener noreferrer';
				link.className = 'waj-calendar__join';
				link.textContent = 'Open meeting link';
				root.appendChild(link);
			}
			loadSlots(root);
		} catch (err) {
			showResult(root, i18n.error || 'Could not book.', false);
		} finally {
			if (submit instanceof HTMLButtonElement) {
				submit.textContent = submit.dataset.wajLabel || 'Confirm booking';
				submit.disabled = !(root.dataset.wajSelectedStart);
			}
		}
	};

	const init = (root) => {
		if (!(root instanceof HTMLElement) || root.dataset.wajCalendarReady === '1') {
			return;
		}
		root.dataset.wajCalendarReady = '1';
		const dateInput = root.querySelector('[data-waj-cal-date]');
		const submit = root.querySelector('[data-waj-cal-submit]');
		if (dateInput instanceof HTMLInputElement) {
			dateInput.addEventListener('change', () => loadSlots(root));
		}
		if (submit instanceof HTMLButtonElement) {
			submit.addEventListener('click', () => book(root));
		}
		loadSlots(root);
	};

	document.querySelectorAll('[data-waj-calendar]').forEach(init);
})();
