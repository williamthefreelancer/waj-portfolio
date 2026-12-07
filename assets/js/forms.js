(() => {
	const cfg = window.wajPortfolioForms || {};
	const ajaxUrl = cfg.ajaxUrl || '';
	const i18n = cfg.i18n || {};

	const showStatus = (form, message, ok) => {
		const status = form.querySelector('.waj-form-status');
		if (!(status instanceof HTMLElement)) {
			return;
		}
		status.hidden = false;
		status.textContent = message;
		status.classList.toggle('is-ok', ok);
		status.classList.toggle('is-err', !ok);
	};

	const setBusy = (form, busy) => {
		const button = form.querySelector('button[type="submit"]');
		form.classList.toggle('is-sending', busy);
		if (button instanceof HTMLButtonElement) {
			if (busy) {
				button.dataset.wajLabel = button.textContent || '';
				button.textContent = i18n.sending || 'Sending…';
				button.disabled = true;
			} else {
				button.textContent = button.dataset.wajLabel || button.textContent;
				button.disabled = false;
			}
		}
	};

	const initMultiStep = (form) => {
		if (!(form instanceof HTMLFormElement) || form.dataset.wajMultistep !== '1') {
			return;
		}

		const steps = Array.from(form.querySelectorAll('[data-waj-step]'));
		if (!steps.length) {
			return;
		}

		const state = { index: 0 };
		const currentEl = form.querySelector('[data-waj-step-current]');
		const totalEl = form.querySelector('[data-waj-step-total]');
		const backBtn = form.querySelector('[data-waj-step-back]');
		const nextBtn = form.querySelector('[data-waj-step-next]');
		const submitBtn = form.querySelector('[data-waj-step-submit]');

		if (totalEl instanceof HTMLElement) {
			totalEl.textContent = String(steps.length);
		}

		const paint = () => {
			steps.forEach((step, i) => {
				const active = i === state.index;
				step.hidden = !active;
				step.classList.toggle('is-active', active);
			});
			if (currentEl instanceof HTMLElement) {
				currentEl.textContent = String(state.index + 1);
			}
			if (backBtn instanceof HTMLButtonElement) {
				backBtn.hidden = state.index === 0;
			}
			if (nextBtn instanceof HTMLButtonElement) {
				nextBtn.hidden = state.index >= steps.length - 1;
			}
			if (submitBtn instanceof HTMLButtonElement) {
				submitBtn.hidden = state.index < steps.length - 1;
			}
		};

		const validateStep = () => {
			const step = steps[state.index];
			if (!(step instanceof HTMLElement)) {
				return true;
			}
			const fields = Array.from(step.querySelectorAll('input, select, textarea'));
			for (const field of fields) {
				if (!(field instanceof HTMLInputElement || field instanceof HTMLSelectElement || field instanceof HTMLTextAreaElement)) {
					continue;
				}
				if (!field.checkValidity()) {
					field.reportValidity();
					return false;
				}
			}
			return true;
		};

		form._wajGoStep = (nextIndex) => {
			state.index = Math.max(0, Math.min(steps.length - 1, nextIndex));
			paint();
		};

		if (form.dataset.wajStepsBound !== '1') {
			form.dataset.wajStepsBound = '1';
			backBtn?.addEventListener('click', () => {
				form._wajGoStep(state.index - 1);
			});
			nextBtn?.addEventListener('click', () => {
				if (!validateStep()) {
					return;
				}
				form._wajGoStep(state.index + 1);
			});
		}

		paint();
	};

	document.querySelectorAll('form[data-waj-form]').forEach((form) => {
		if (!(form instanceof HTMLFormElement)) {
			return;
		}

		initMultiStep(form);

		form.addEventListener('submit', async (event) => {
			if (!ajaxUrl || typeof window.fetch !== 'function') {
				return;
			}

			event.preventDefault();
			setBusy(form, true);

			try {
				const body = new FormData(form);
				const response = await fetch(ajaxUrl, {
					method: 'POST',
					credentials: 'same-origin',
					body,
				});
				const data = await response.json();
				const ok = Boolean(data && data.success);
				const message =
					(data && data.data && data.data.message) ||
					i18n.error ||
					'Something went wrong. Please try again.';

				const redirect =
					(data && data.data && typeof data.data.redirect === 'string' && data.data.redirect) ||
					'';

				if (ok && redirect) {
					window.location.assign(redirect);
					return;
				}

				showStatus(form, message, ok);
				if (ok) {
					form.reset();
					if (typeof form._wajGoStep === 'function') {
						form._wajGoStep(0);
					}
				}
			} catch (err) {
				showStatus(form, i18n.error || 'Something went wrong. Please try again.', false);
			} finally {
				setBusy(form, false);
			}
		});
	});

	/* Non-JS redirect flash messages */
	const params = new URLSearchParams(window.location.search);
	const okMsg = params.get('waj_ok');
	const errMsg = params.get('waj_err');
	const formKey = params.get('waj_form');
	if ((okMsg || errMsg) && formKey) {
		const form = document.querySelector(`form[data-waj-form="${CSS.escape(formKey)}"]`);
		if (form instanceof HTMLFormElement) {
			showStatus(form, decodeURIComponent(okMsg || errMsg || ''), Boolean(okMsg));
			const clean = new URL(window.location.href);
			['waj_ok', 'waj_err', 'waj_form'].forEach((key) => clean.searchParams.delete(key));
			window.history.replaceState({}, '', clean.pathname + clean.search + clean.hash);
		}
	}
})();
