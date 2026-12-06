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

	document.querySelectorAll('form[data-waj-form]').forEach((form) => {
		if (!(form instanceof HTMLFormElement)) {
			return;
		}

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

				showStatus(form, message, ok);
				if (ok) {
					form.reset();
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
