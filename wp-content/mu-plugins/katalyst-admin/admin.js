(() => {
	const body = document.body;
	const toggles = [
		...document.querySelectorAll(
			'.katalyst-theme-toggle, #wp-admin-bar-katalyst-theme > .ab-item'
		),
	];

	if (!body || !toggles.length) {
		return;
	}

	const media = window.matchMedia('(prefers-color-scheme: dark)');
	const labels = window.katalystAdminTheme || {
		darkMode: 'Use dark mode',
		lightMode: 'Use light mode',
	};

	const currentMode = () => {
		if (body.classList.contains('katalyst-theme-dark')) {
			return 'dark';
		}

		if (body.classList.contains('katalyst-theme-light')) {
			return 'light';
		}

		return 'system';
	};

	const isDark = () => currentMode() === 'dark' || (currentMode() === 'system' && media.matches);

	const updateToggle = () => {
		const dark = isDark();
		const nextLabel = dark ? labels.lightMode : labels.darkMode;

		toggles.forEach((toggle) => {
			const label = toggle.querySelector(
				'.katalyst-theme-label, .katalyst-admin-bar-theme-label'
			);

			toggle.dataset.theme = dark ? 'dark' : 'light';
			toggle.setAttribute('aria-pressed', String(dark));
			toggle.setAttribute('title', nextLabel);

			if (label) {
				label.textContent = nextLabel;
			}
		});
	};

	const setMode = (mode) => {
		body.classList.remove('katalyst-theme-system', 'katalyst-theme-dark', 'katalyst-theme-light');
		body.classList.add(`katalyst-theme-${mode}`);
		document.cookie = `katalyst_admin_theme=${mode}; path=/; max-age=31536000; SameSite=Lax`;
		updateToggle();
	};

	toggles.forEach((toggle) => {
		toggle.addEventListener('click', (event) => {
			event.preventDefault();
			setMode(isDark() ? 'light' : 'dark');
		});

		if (toggle.matches('a')) {
			toggle.setAttribute('role', 'button');
			toggle.addEventListener('keydown', (event) => {
				if (event.key === ' ') {
					event.preventDefault();
					toggle.click();
				}
			});
		}
	});

	if (typeof media.addEventListener === 'function') {
		media.addEventListener('change', () => {
			if (currentMode() === 'system') {
				updateToggle();
			}
		});
	}

	updateToggle();
})();
