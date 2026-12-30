/**
 * Front-end behaviour.
 *
 * Progressive enhancement throughout: every interaction below has a working
 * no-JavaScript baseline. The FAQ renders open, the drawer's links exist in the
 * markup, and search submits as a normal form.
 */
(function () {
	'use strict';

	var FOCUSABLE = 'a[href], button:not([disabled]), input:not([disabled]), select, textarea, [tabindex]:not([tabindex="-1"])';

	/** Keep Tab inside an open dialog. */
	function trapFocus(container, event) {
		var items = Array.prototype.filter.call(
			container.querySelectorAll(FOCUSABLE),
			function (el) {
				return el.offsetParent !== null;
			}
		);

		if (!items.length) {
			return;
		}

		var first = items[0];
		var last = items[items.length - 1];

		if (event.shiftKey && document.activeElement === first) {
			event.preventDefault();
			last.focus();
		} else if (!event.shiftKey && document.activeElement === last) {
			event.preventDefault();
			first.focus();
		}
	}

	/**
	 * Wire a trigger to a panel with aria-expanded, Esc, and focus return.
	 *
	 * @param {Object} options
	 * @param {Element} options.trigger    Element that opens the panel.
	 * @param {Element} options.panel      Panel being toggled.
	 * @param {Element} [options.backdrop] Optional backdrop.
	 * @param {boolean} [options.modal]    Trap focus and lock scroll.
	 * @param {Element} [options.focusOn]  Element to focus after opening.
	 * @param {Element[]} [options.closers] Extra elements that close the panel.
	 */
	function createDisclosure(options) {
		var trigger = options.trigger;
		var panel = options.panel;
		var isOpen = false;

		function open() {
			isOpen = true;
			trigger.setAttribute('aria-expanded', 'true');
			panel.hidden = false;

			if (options.backdrop) {
				options.backdrop.hidden = false;
			}

			if (options.modal) {
				document.body.classList.add('is-locked');
			}

			var target = options.focusOn || panel.querySelector(FOCUSABLE);
			if (target) {
				target.focus();
			}
		}

		function close(returnFocus) {
			isOpen = false;
			trigger.setAttribute('aria-expanded', 'false');
			panel.hidden = true;

			if (options.backdrop) {
				options.backdrop.hidden = true;
			}

			if (options.modal) {
				document.body.classList.remove('is-locked');
			}

			if (returnFocus !== false) {
				trigger.focus();
			}
		}

		trigger.addEventListener('click', function () {
			if (isOpen) {
				close();
			} else {
				open();
			}
		});

		(options.closers || []).forEach(function (closer) {
			closer.addEventListener('click', function () {
				close();
			});
		});

		document.addEventListener('keydown', function (event) {
			if (!isOpen) {
				return;
			}

			if (event.key === 'Escape') {
				close();
			} else if (event.key === 'Tab' && options.modal) {
				trapFocus(panel, event);
			}
		});

		// Clicking outside a non-modal panel closes it.
		if (!options.modal) {
			document.addEventListener('click', function (event) {
				if (isOpen && !panel.contains(event.target) && !trigger.contains(event.target)) {
					close(false);
				}
			});
		}

		return { open: open, close: close };
	}

	/** Mega menu panels. Only one open at a time. */
	function initMegaMenus() {
		var controllers = [];

		document.querySelectorAll('[data-mega-trigger]').forEach(function (trigger) {
			var panel = document.getElementById(trigger.getAttribute('aria-controls'));
			if (!panel) {
				return;
			}

			var controller = createDisclosure({ trigger: trigger, panel: panel });

			trigger.addEventListener('click', function () {
				controllers.forEach(function (other) {
					if (other !== controller) {
						other.close(false);
					}
				});
			});

			controllers.push(controller);
		});
	}

	/** Mobile drawer. Modal: focus trapped, background scroll locked. */
	function initDrawer() {
		var trigger = document.querySelector('[data-drawer-trigger]');
		var panel = document.getElementById('nav-drawer');

		if (!trigger || !panel) {
			return;
		}

		var backdrop = document.querySelector('[data-drawer-backdrop]');
		var closers = Array.prototype.slice.call(panel.querySelectorAll('[data-drawer-close]'));

		if (backdrop) {
			closers.push(backdrop);
		}

		createDisclosure({
			trigger: trigger,
			panel: panel,
			backdrop: backdrop,
			modal: true,
			closers: closers
		});

		// Accordion sections inside the drawer.
		panel.querySelectorAll('.drawer__accordion').forEach(function (button) {
			var list = document.getElementById(button.getAttribute('aria-controls'));
			if (!list) {
				return;
			}

			button.addEventListener('click', function () {
				var expanded = button.getAttribute('aria-expanded') === 'true';
				button.setAttribute('aria-expanded', expanded ? 'false' : 'true');
				list.hidden = expanded;
			});
		});
	}

	/** Search overlay. Focus lands in the input on open. */
	function initSearch() {
		var trigger = document.querySelector('[data-search-trigger]');
		var panel = document.getElementById('search-overlay');

		if (!trigger || !panel) {
			return;
		}

		createDisclosure({
			trigger: trigger,
			panel: panel,
			modal: true,
			focusOn: panel.querySelector('[data-search-input]'),
			closers: Array.prototype.slice.call(panel.querySelectorAll('[data-search-close]'))
		});
	}

	/** FAQ accordion. Panels are visible when JavaScript is unavailable. */
	function initFaq() {
		document.querySelectorAll('.faq__trigger').forEach(function (trigger) {
			var panel = document.getElementById(trigger.getAttribute('aria-controls'));
			if (!panel) {
				return;
			}

			trigger.setAttribute('aria-expanded', 'false');
			panel.hidden = true;
			panel.setAttribute('data-ready', 'true');

			trigger.addEventListener('click', function () {
				var expanded = trigger.getAttribute('aria-expanded') === 'true';
				trigger.setAttribute('aria-expanded', expanded ? 'false' : 'true');
				panel.hidden = expanded;
			});
		});
	}

	/** Horizontal experience carousel controls (progressive enhancement). */
	function initExperienceStrips() {
		document.querySelectorAll('[data-strip]').forEach(function (wrap) {
			var track = wrap.querySelector('[data-strip-track]');
			var prev = wrap.querySelector('[data-strip-prev]');
			var next = wrap.querySelector('[data-strip-next]');
			if (!track || !prev || !next) {
				return;
			}

			function sync() {
				prev.disabled = track.scrollLeft <= 4;
				next.disabled = track.scrollLeft + track.clientWidth >= track.scrollWidth - 4;
			}

			function step(dir) {
				var amount = Math.max(280, Math.round(track.clientWidth * 0.78));
				track.scrollBy({ left: dir * amount, behavior: 'smooth' });
			}

			prev.addEventListener('click', function () { step(-1); });
			next.addEventListener('click', function () { step(1); });
			track.addEventListener('scroll', sync, { passive: true });
			window.addEventListener('resize', sync, { passive: true });
			sync();
		});
	}

	/** Mobile quick-contact dock: hidden at y=0 so Hero stays pure above the fold. */
	function initMobileDock() {
		var dock = document.querySelector('[data-mobile-dock]');
		if (!dock) {
			return;
		}

		function update() {
			var show = window.scrollY > 280;
			dock.classList.toggle('is-visible', show);
			dock.setAttribute('aria-hidden', show ? 'false' : 'true');
		}

		window.addEventListener('scroll', update, { passive: true });
		update();
	}

	document.addEventListener('DOMContentLoaded', function () {
		initMegaMenus();
		initDrawer();
		initSearch();
		initFaq();
		initExperienceStrips();
		initMobileDock();
	});
})();
