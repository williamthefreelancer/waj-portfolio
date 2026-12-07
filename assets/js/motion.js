(() => {
	const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

	/* Floating jump-to-top */
	const jumpTop = document.querySelector('[data-waj-jump-top]');
	if (jumpTop instanceof HTMLElement) {
		jumpTop.hidden = false;

		const toggleJumpTop = () => {
			const show = window.scrollY > Math.min(420, window.innerHeight * 0.55);
			jumpTop.classList.toggle('is-visible', show);
		};

		toggleJumpTop();
		window.addEventListener('scroll', toggleJumpTop, { passive: true });

		jumpTop.addEventListener('click', (event) => {
			const href = jumpTop.getAttribute('href') || '';
			const hash = href.split('#')[1] || 'top';
			const target = document.getElementById(hash) || document.getElementById('top');
			const linkUrl = new URL(href, window.location.href);
			const samePage =
				linkUrl.pathname.replace(/\/$/, '') ===
				window.location.pathname.replace(/\/$/, '');

			if (samePage || target) {
				event.preventDefault();
				const destination = target || document.body;
				destination.scrollIntoView({
					behavior: reduce ? 'auto' : 'smooth',
					block: 'start',
				});
				history.pushState(null, '', `#${hash}`);
			}
		});
	}

	/* Section reveal */
	const revealNodes = document.querySelectorAll('.waj-reveal');
	if (reduce) {
		revealNodes.forEach((el) => el.classList.add('is-visible'));
	} else if (revealNodes.length && 'IntersectionObserver' in window) {
		const revealObserver = new IntersectionObserver(
			(entries) => {
				entries.forEach((entry) => {
					if (entry.isIntersecting) {
						entry.target.classList.add('is-visible');
						revealObserver.unobserve(entry.target);
					}
				});
			},
			{ threshold: 0.08, rootMargin: '0px 0px -4% 0px' }
		);
		revealNodes.forEach((el) => revealObserver.observe(el));
		/* Safety: never leave sections invisible if IO stalls */
		window.setTimeout(() => {
			revealNodes.forEach((el) => el.classList.add('is-visible'));
		}, 2500);
	} else {
		revealNodes.forEach((el) => el.classList.add('is-visible'));
	}

	/* One-pager scroll spy — highlight the section in view */
	const sectionIds = ['top', 'work', 'x', 'posts', 'live', 'newsletter', 'about', 'contact'];
	const sections = sectionIds
		.map((id) => document.getElementById(id))
		.filter(Boolean);

	const navLinks = Array.from(
		document.querySelectorAll('.waj-header a[href*="#"], .waj-onepager-nav a[href*="#"]')
	).filter((link) => {
		const hash = link.getAttribute('href')?.split('#')[1];
		return hash && sectionIds.includes(hash);
	});

	if (!sections.length || !navLinks.length) {
		return;
	}

	const setActive = (id) => {
		navLinks.forEach((link) => {
			const hash = link.getAttribute('href')?.split('#')[1];
			link.classList.toggle('is-active', hash === id);
			if (hash === id) {
				link.setAttribute('aria-current', 'true');
			} else {
				link.removeAttribute('aria-current');
			}
		});
	};

	if ('IntersectionObserver' in window) {
		const spyObserver = new IntersectionObserver(
			(entries) => {
				const visible = entries
					.filter((entry) => entry.isIntersecting)
					.sort((a, b) => b.intersectionRatio - a.intersectionRatio);
				if (visible[0]?.target?.id) {
					setActive(visible[0].target.id);
				}
			},
			{
				rootMargin: '-20% 0px -55% 0px',
				threshold: [0.1, 0.25, 0.5],
			}
		);
		sections.forEach((section) => spyObserver.observe(section));
	}

	/* Same-page section jump + close mobile overlay */
	navLinks.forEach((link) => {
		link.addEventListener('click', (event) => {
			const href = link.getAttribute('href') || '';
			const hash = href.split('#')[1];
			if (!hash || !sectionIds.includes(hash)) {
				return;
			}

			const target = document.getElementById(hash);
			const linkUrl = new URL(href, window.location.href);
			const samePage =
				linkUrl.pathname.replace(/\/$/, '') ===
				window.location.pathname.replace(/\/$/, '');

			if (target && samePage) {
				event.preventDefault();
				target.scrollIntoView({ behavior: reduce ? 'auto' : 'smooth', block: 'start' });
				history.pushState(null, '', `#${hash}`);
				setActive(hash);
			}

			const closeBtn = document.querySelector(
				'.wp-block-navigation__responsive-container-close'
			);
			if (closeBtn instanceof HTMLElement && closeBtn.offsetParent !== null) {
				closeBtn.click();
			}
		});
	});

	/* Arrive from another page with a hash — land on the section */
	if (window.location.hash) {
		const arrival = window.location.hash.slice(1);
		if (sectionIds.includes(arrival) && document.getElementById(arrival)) {
			setActive(arrival);
		}
	}
})();
