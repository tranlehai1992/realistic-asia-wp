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

		function open(shouldFocus) {
			isOpen = true;
			trigger.setAttribute('aria-expanded', 'true');
			panel.hidden = false;

			if (options.backdrop) {
				options.backdrop.hidden = false;
			}

			if (options.modal) {
				document.body.classList.add('is-locked');
			}

			if (shouldFocus !== false) {
				var target = options.focusOn || panel.querySelector(FOCUSABLE);
				if (target) {
					target.focus();
				}
			}
		}

		function close(returnFocus) {
			if (!isOpen) {
				return;
			}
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

		if (!options.manualClick) {
			trigger.addEventListener('click', function () {
				if (isOpen) {
					close();
				} else {
					open();
				}
			});
		}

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

		return {
			open: open,
			close: close,
			isOpen: function () {
				return isOpen;
			}
		};
	}

	/**
	 * Mega menu panels.
	 * Desktop supports hover-to-open with forgiving intent delay (matching
	 * realisticasia.com), alongside full click and keyboard accessibility.
	 */
	function initMegaMenus() {
		var entries = [];
		var closeTimer = null;
		var canHover = window.matchMedia && window.matchMedia('(hover: hover) and (pointer: fine)').matches;

		function closeOthers(active) {
			entries.forEach(function (entry) {
				if (entry !== active) {
					entry.controller.close(false);
				}
			});
		}

		function cancelClose() {
			if (closeTimer) {
				window.clearTimeout(closeTimer);
				closeTimer = null;
			}
		}

		document.querySelectorAll('[data-mega-trigger]').forEach(function (trigger) {
			var panel = document.getElementById(trigger.getAttribute('aria-controls'));
			if (!panel) {
				return;
			}

			var item = trigger.closest('.has-mega') || trigger.parentElement;
			var controller = createDisclosure({ trigger: trigger, panel: panel, manualClick: true });
			var entry = {
				trigger: trigger,
				panel: panel,
				item: item,
				controller: controller,
				hoverOpenedAt: 0
			};

			trigger.addEventListener('click', function (event) {
				cancelClose();
				if (controller.isOpen()) {
					// Avoid instantly closing when a pointer user clicks right after hover-open.
					if (event.detail > 0 && Date.now() - entry.hoverOpenedAt < 350) {
						return;
					}
					controller.close(event.detail === 0);
				} else {
					closeOthers(entry);
					controller.open(event.detail === 0);
				}
			});

			if (canHover && item) {
				item.addEventListener('mouseenter', function () {
					if (window.innerWidth < 1024) {
						return;
					}
					cancelClose();
					if (!controller.isOpen()) {
						closeOthers(entry);
						controller.open(false);
						entry.hoverOpenedAt = Date.now();
					}
				});

				item.addEventListener('mouseleave', function () {
					if (window.innerWidth < 1024) {
						return;
					}
					cancelClose();
					closeTimer = window.setTimeout(function () {
						controller.close(false);
					}, 180);
				});

				panel.addEventListener('mouseenter', cancelClose);
			}

			entries.push(entry);
		});

		// Close open dropdown if keyboard focus leaves the header navigation.
		var nav = document.querySelector('.nav-primary');
		if (nav) {
			nav.addEventListener('focusout', function (event) {
				if (event.relatedTarget && !nav.contains(event.relatedTarget)) {
					entries.forEach(function (entry) {
						entry.controller.close(false);
					});
				}
			});
		}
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

	/** Horizontal carousel controls for experience & destination strips (progressive enhancement). */
	function initExperienceStrips() {
		document.querySelectorAll('[data-strip]').forEach(function (wrap) {
			var track = wrap.querySelector('[data-strip-track]');
			var prev = wrap.querySelector('[data-strip-prev]');
			var next = wrap.querySelector('[data-strip-next]');
			var controls = wrap.querySelector('[data-strip-controls]');
			var status = wrap.querySelector('[data-strip-status]');
			var paged = wrap.hasAttribute('data-strip-paged');
			if (!track || !prev || !next) {
				return;
			}

			function sync() {
				var maxScroll = Math.max(0, track.scrollWidth - track.clientWidth);
				if (controls) {
					controls.hidden = maxScroll <= 4;
				}
				prev.disabled = track.scrollLeft <= 4;
				next.disabled = track.scrollLeft >= maxScroll - 4;
				if (status) {
					var gap = parseFloat(window.getComputedStyle(track).columnGap) || 0;
					var pages = Math.max(1, Math.ceil((track.scrollWidth + gap - 4) / Math.max(1, track.clientWidth + gap)));
					var ratio = maxScroll > 0 ? track.scrollLeft / maxScroll : 0;
					var current = Math.min(pages, Math.max(1, Math.round(ratio * (pages - 1)) + 1));
					status.textContent = pages > 1 ? current + ' / ' + pages : '';
				}
			}

			function step(dir) {
				var maxScroll = Math.max(0, track.scrollWidth - track.clientWidth);
				if (paged) {
					if (maxScroll <= track.clientWidth * 0.55) {
						track.scrollTo({ left: dir > 0 ? maxScroll : 0, behavior: 'smooth' });
						return;
					}
					var gap = parseFloat(window.getComputedStyle(track).columnGap) || 20;
					var pageAmount = Math.max(260, Math.round(track.clientWidth + gap));
					track.scrollBy({ left: dir * pageAmount, behavior: 'smooth' });
					return;
				}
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

	/** Destination guide interactive controls: expand places, tour filters, travel book, and FAQ tabs. */
	function initDestinationGuide() {
		document.querySelectorAll('[data-toggle-target]').forEach(function (btn) {
			var target = document.getElementById(btn.getAttribute('data-toggle-target') || '');
			if (!target) {
				return;
			}
			btn.addEventListener('click', function () {
				var willOpen = target.hidden;
				target.hidden = !willOpen;
				btn.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
				var nextLabel = btn.getAttribute(willOpen ? 'data-label-open' : 'data-label-closed');
				if (nextLabel) {
					btn.textContent = nextLabel;
				}
			});
		});

		document.querySelectorAll('[data-dst-ideas]').forEach(function (sec) {
			var cards = Array.prototype.slice.call(sec.querySelectorAll('[data-dst-tour]'));
			var qInput = sec.querySelector('[data-dst-filter="q"]');
			var lenSel = sec.querySelector('[data-dst-filter="length"]');
			var styleSel = sec.querySelector('[data-dst-filter="style"]');
			var placeSel = sec.querySelector('[data-dst-filter="place"]');
			var countEl = sec.querySelector('[data-dst-count]');
			var countNum = sec.querySelector('[data-dst-count-num]');
			var resetWrap = sec.querySelector('[data-dst-reset-wrap]');
			var resetBtn = sec.querySelector('[data-dst-reset]');
			var emptyEl = sec.querySelector('[data-dst-empty]');
			var moreBtn = sec.querySelector('[data-dst-show-more]');
			var visibleLimit = 6;

			function apply() {
				var qVal = qInput ? qInput.value.trim().toLowerCase() : '';
				var lenVal = lenSel ? lenSel.value : '';
				var styleVal = styleSel ? styleSel.value : '';
				var placeVal = placeSel ? placeSel.value : '';
				var filtered = !!(qVal || lenVal || styleVal || placeVal);
				var matched = [];

				cards.forEach(function (card) {
					var ok = true;
					if (qVal) {
						var hay = (card.getAttribute('data-search') || '').toLowerCase();
						if (hay.indexOf(qVal) === -1) ok = false;
					}
					if (ok && lenVal && card.getAttribute('data-length') !== lenVal) ok = false;
					if (ok && styleVal) {
						var styles = (card.getAttribute('data-styles') || '').split(',');
						if (styles.indexOf(styleVal) === -1) ok = false;
					}
					if (ok && placeVal) {
						var places = (card.getAttribute('data-places') || '').split(',');
						if (places.indexOf(placeVal) === -1) ok = false;
					}
					if (ok) {
						matched.push(card);
					} else {
						card.hidden = true;
					}
				});

				matched.forEach(function (card, idx) {
					card.hidden = idx >= visibleLimit;
				});

				if (countEl) {
					var total = filtered ? matched.length : (parseInt(countEl.getAttribute('data-total') || '', 10) || matched.length);
					if (countNum) {
						countNum.textContent = String(total);
					} else {
						var suffix = countEl.getAttribute('data-suffix') || '';
						countEl.textContent = total + (suffix ? ' ' + suffix : '');
					}
				}
				if (resetWrap) {
					resetWrap.hidden = !filtered;
				}
				if (emptyEl) {
					emptyEl.hidden = matched.length > 0;
				}
				if (moreBtn) {
					moreBtn.hidden = matched.length <= visibleLimit;
				}
			}

			if (qInput) {
				qInput.addEventListener('input', function () {
					visibleLimit = 6;
					apply();
				});
			}
			[lenSel, styleSel, placeSel].forEach(function (sel) {
				if (sel) {
					sel.addEventListener('change', function () {
						visibleLimit = 6;
						apply();
					});
				}
			});
			if (resetBtn) {
				resetBtn.addEventListener('click', function () {
					if (qInput) qInput.value = '';
					if (lenSel) lenSel.value = '';
					if (styleSel) styleSel.value = '';
					if (placeSel) placeSel.value = '';
					visibleLimit = 6;
					apply();
				});
			}
			if (moreBtn) {
				moreBtn.addEventListener('click', function () {
					visibleLimit += 6;
					apply();
				});
			}
		});

		document.querySelectorAll('[data-dst-book]').forEach(function (book) {
			var tabs = Array.prototype.slice.call(book.querySelectorAll('[data-book-tab]'));
			var panels = Array.prototype.slice.call(book.querySelectorAll('[data-book-panel]'));
			var prev = book.querySelector('[data-book-prev]');
			var next = book.querySelector('[data-book-next]');
			var counter = book.querySelector('[data-book-counter]');
			var active = 0;

			function pad(n) {
				return n < 10 ? '0' + n : String(n);
			}

			function show(idx) {
				active = Math.max(0, Math.min(tabs.length - 1, idx));
				tabs.forEach(function (t, i) {
					var on = i === active;
					t.classList.toggle('is-active', on);
					t.setAttribute('aria-selected', on ? 'true' : 'false');
				});
				panels.forEach(function (p, i) {
					var on = i === active;
					p.classList.toggle('is-active', on);
					p.hidden = !on;
				});
				if (prev) prev.disabled = active === 0;
				if (next) next.disabled = active >= tabs.length - 1;
				if (counter) counter.textContent = pad(active + 1) + ' / ' + pad(tabs.length);
			}

			tabs.forEach(function (t, i) {
				t.addEventListener('click', function () { show(i); });
			});
			if (prev) prev.addEventListener('click', function () { show(active - 1); });
			if (next) next.addEventListener('click', function () { show(active + 1); });
		});

		document.querySelectorAll('[data-dst-faq]').forEach(function (sec) {
			var tabs = Array.prototype.slice.call(sec.querySelectorAll('[data-faq-tab]'));
			var panels = Array.prototype.slice.call(sec.querySelectorAll('[data-faq-panel]'));
			if (!tabs.length) {
				return;
			}
			tabs.forEach(function (tab) {
				tab.addEventListener('click', function () {
					var key = tab.getAttribute('data-faq-tab');
					tabs.forEach(function (t) {
						var on = t === tab;
						t.classList.toggle('is-active', on);
						t.setAttribute('aria-selected', on ? 'true' : 'false');
					});
					panels.forEach(function (p) {
						p.hidden = p.getAttribute('data-faq-panel') !== key;
					});
				});
			});
		});
	}

	/** Brand film video modal: lazy-injects youtube-nocookie iframe only on click. */
	function initVideoModals() {
		var modal = document.getElementById('ra-video-modal');
		if (!modal) {
			return;
		}

		var stage = modal.querySelector('[data-video-stage]');
		var titleEl = modal.querySelector('.video-modal__title');
		var extLink = modal.querySelector('[data-video-external]');
		var closeBtn = modal.querySelector('.video-modal__close');
		var lastTrigger = null;

		function openVideo(trigger) {
			var vid = trigger.getAttribute('data-video-id');
			if (!vid || !stage) {
				return;
			}
			lastTrigger = trigger;
			var title = trigger.getAttribute('data-video-title') || '';
			if (titleEl && title) {
				titleEl.textContent = title;
			}
			if (extLink) {
				extLink.href = 'https://www.youtube.com/watch?v=' + encodeURIComponent(vid);
			}

			stage.innerHTML = '';
			var iframe = document.createElement('iframe');
			iframe.src = 'https://www.youtube-nocookie.com/embed/' + encodeURIComponent(vid) + '?autoplay=1&rel=0';
			iframe.title = title || 'Realistic Asia';
			iframe.allow = 'autoplay; fullscreen; picture-in-picture';
			iframe.referrerPolicy = 'strict-origin-when-cross-origin';
			iframe.allowFullscreen = true;
			stage.appendChild(iframe);

			modal.hidden = false;
			document.body.classList.add('is-locked');
			if (closeBtn) {
				closeBtn.focus();
			}
		}

		function closeVideo() {
			if (modal.hidden) {
				return;
			}
			modal.hidden = true;
			document.body.classList.remove('is-locked');
			if (stage) {
				stage.innerHTML = '';
			}
			if (lastTrigger) {
				lastTrigger.focus();
				lastTrigger = null;
			}
		}

		document.querySelectorAll('[data-video-trigger]').forEach(function (trigger) {
			trigger.addEventListener('click', function () {
				openVideo(trigger);
			});

			// Allow clicking the surrounding poster figure to launch the video too.
			var figure = trigger.closest('.split-story__media');
			if (figure) {
				figure.classList.add('is-playable');
				figure.addEventListener('click', function (event) {
					if (event.target === trigger || trigger.contains(event.target)) {
						return;
					}
					openVideo(trigger);
				});
			}
		});

		modal.querySelectorAll('[data-video-close]').forEach(function (el) {
			el.addEventListener('click', closeVideo);
		});

		document.addEventListener('keydown', function (event) {
			if (modal.hidden) {
				return;
			}
			if (event.key === 'Escape') {
				closeVideo();
			} else if (event.key === 'Tab') {
				trapFocus(modal, event);
			}
		});
	}

	/** Mobile quick-contact dock: hidden at y=0 so Hero stays pure above the fold. */
	function initMobileDock() {
		var dock = document.querySelector('[data-mobile-dock]');
		if (!dock) {
			return;
		}

		var lastShown = null;
		function update() {
			if (window.innerWidth >= 768) {
				return;
			}
			var show = window.scrollY > 280;
			if (show === lastShown) {
				return;
			}
			lastShown = show;
			dock.classList.toggle('is-visible', show);
			dock.setAttribute('aria-hidden', show ? 'false' : 'true');
		}

		window.addEventListener('scroll', update, { passive: true });
		update();
	}

	/** Optional GA4 sales conversion events (runs only when gtag is loaded). */
	function initConversionTracking() {
		if (typeof window.gtag !== 'function') {
			return;
		}
		if (window.location.search.indexOf('enquiry=sent') !== -1) {
			window.gtag('event', 'generate_lead', {
				event_category: 'enquiry',
				page_location: window.location.href
			});
		}
		document.addEventListener('click', function (event) {
			var link = event.target && event.target.closest ? event.target.closest('a[href]') : null;
			if (!link) {
				return;
			}
			var href = link.getAttribute('href') || '';
			if (href.indexOf('wa.me') !== -1) {
				window.gtag('event', 'contact_whatsapp', { link_url: href });
			} else if (href.indexOf('tel:') === 0) {
				window.gtag('event', 'contact_phone', { link_url: href });
			}
		});
	}

	/** Progressive "Show more itineraries" loader matching realisticasia.com. */
	function initLoadMoreLists() {
		document.querySelectorAll('[data-more-wrap]').forEach(function (wrap) {
			var btn = wrap.querySelector('[data-more-btn]');
			var statusEl = wrap.querySelector('[data-more-status]');
			var container = wrap.parentElement;
			var grid = container ? container.querySelector('[data-more-grid]') : null;
			if (!btn || !grid) {
				return;
			}

			var total = parseInt(wrap.getAttribute('data-total') || '0', 10) || 0;
			var labelTpl = wrap.getAttribute('data-label-tpl') || '';
			var defaultText = btn.textContent.trim();
			var loadingText = btn.getAttribute('data-loading-label') || defaultText;
			var busy = false;

			btn.addEventListener('click', function (event) {
				var href = btn.getAttribute('href');
				if (!href || busy || typeof window.fetch !== 'function' || typeof window.DOMParser !== 'function') {
					return;
				}
				event.preventDefault();
				busy = true;
				btn.setAttribute('aria-busy', 'true');
				btn.textContent = loadingText;

				window.fetch(href, { credentials: 'same-origin' })
					.then(function (res) {
						if (!res.ok) {
							throw new Error('HTTP ' + res.status);
						}
						return res.text();
					})
					.then(function (html) {
						var doc = new window.DOMParser().parseFromString(html, 'text/html');
						var nextGrid = doc.querySelector('[data-more-grid]');
						var nextBtn = doc.querySelector('[data-more-btn]');
						if (nextGrid) {
							Array.prototype.slice.call(nextGrid.children).forEach(function (card) {
								grid.appendChild(document.importNode(card, true));
							});
						}
						var shown = Math.min(total || grid.children.length, grid.children.length);
						if (statusEl && labelTpl) {
							statusEl.textContent = labelTpl
								.replace('%1$d', String(shown))
								.replace('%2$d', String(total || shown));
						}
						if (nextBtn && nextBtn.getAttribute('href')) {
							btn.setAttribute('href', nextBtn.getAttribute('href'));
							btn.textContent = defaultText;
							btn.removeAttribute('aria-busy');
							busy = false;
						} else {
							btn.remove();
						}
					})
					.catch(function () {
						window.location.href = href;
					});
			});
		});
	}

	/** Tour detail interactions: Show all days toggle, 3★/4★/5★ hotel tabs, Photo lightbox, Wishlist, Tailor prefill. */
	function initTourDetail() {
		var page = document.querySelector('[data-tour-page]');
		if (!page) {
			return;
		}

		// 1. Expand / Collapse all itinerary days
		var itinSec = page.querySelector('[data-tour-itinerary]');
		if (itinSec) {
			var toggleAll = itinSec.querySelector('[data-itin-toggle-all]');
			var toggleTxt = itinSec.querySelector('[data-itin-toggle-text]');
			var days = Array.prototype.slice.call(itinSec.querySelectorAll('details.tour-day'));
			if (toggleAll && days.length) {
				toggleAll.addEventListener('click', function () {
					var expanded = toggleAll.getAttribute('aria-expanded') === 'true';
					var nextOpen = !expanded;
					days.forEach(function (d, i) {
						d.open = nextOpen ? true : i === 0;
					});
					toggleAll.setAttribute('aria-expanded', nextOpen ? 'true' : 'false');
					if (toggleTxt) {
						toggleTxt.textContent = toggleAll.getAttribute(nextOpen ? 'data-close-label' : 'data-open-label') || '';
					}
				});
			}
		}

		// 2. 3-star / 4-star / 5-star accommodation tier tabs
		page.querySelectorAll('[data-acc-tabs]').forEach(function (wrap) {
			var tabs = Array.prototype.slice.call(wrap.querySelectorAll('[data-acc-tab]'));
			var panels = Array.prototype.slice.call(wrap.querySelectorAll('[data-acc-panel]'));
			tabs.forEach(function (tab) {
				tab.addEventListener('click', function () {
					var key = tab.getAttribute('data-acc-tab');
					tabs.forEach(function (t) {
						var on = t === tab;
						t.classList.toggle('is-active', on);
						t.setAttribute('aria-selected', on ? 'true' : 'false');
					});
					panels.forEach(function (p) {
						p.hidden = p.getAttribute('data-acc-panel') !== key;
					});
				});
			});
		});

		// 3. Tailor option cards -> prefill enquiry message & scroll smoothly
		page.querySelectorAll('[data-tailor-prefill]').forEach(function (card) {
			card.addEventListener('click', function () {
				var note = card.getAttribute('data-tailor-prefill') || '';
				var ta = document.querySelector('#lien-he textarea');
				if (ta && note) {
					ta.value = note;
					ta.focus({ preventScroll: true });
				}
			});
		});

		// 4. LocalStorage wishlist save toggle
		var wishBtn = page.querySelector('[data-tour-wishlist]');
		if (wishBtn) {
			var tid = wishBtn.getAttribute('data-tour-wishlist');
			var txtEl = wishBtn.querySelector('[data-wishlist-text]');
			var key = 'ra_saved_tours';
			function getSaved() {
				try {
					var raw = window.localStorage.getItem(key);
					var arr = raw ? JSON.parse(raw) : [];
					return Array.isArray(arr) ? arr : [];
				} catch (e) {
					return [];
				}
			}
			function renderWish() {
				var saved = getSaved().indexOf(tid) !== -1;
				wishBtn.setAttribute('aria-pressed', saved ? 'true' : 'false');
				wishBtn.classList.toggle('is-saved', saved);
				if (txtEl) {
					txtEl.textContent = wishBtn.getAttribute(saved ? 'data-label-saved' : 'data-label-save') || '';
				}
			}
			wishBtn.addEventListener('click', function () {
				var list = getSaved();
				var idx = list.indexOf(tid);
				if (idx === -1) {
					list.push(tid);
				} else {
					list.splice(idx, 1);
				}
				try {
					window.localStorage.setItem(key, JSON.stringify(list));
				} catch (e) { /* ignore storage quota */ }
				renderWish();
			});
			renderWish();
		}

		// 5. Photo mosaic lightbox
		var lb = document.getElementById('ra-tour-lightbox');
		if (lb) {
			var items = Array.prototype.slice.call(page.querySelectorAll('[data-tour-photo]')).map(function (el) {
				return {
					src: el.getAttribute('data-photo-src') || '',
					cap: el.getAttribute('data-photo-cap') || ''
				};
			}).filter(function (x) { return !!x.src; });
			var lbImg = lb.querySelector('[data-lb-img]');
			var lbCap = lb.querySelector('[data-lb-cap]');
			var cur = 0;

			function showPhoto(i) {
				if (!items.length) return;
				cur = (i + items.length) % items.length;
				if (lbImg) {
					lbImg.src = items[cur].src;
					lbImg.alt = items[cur].cap;
				}
				if (lbCap) {
					lbCap.textContent = (cur + 1) + ' / ' + items.length + (items[cur].cap ? ' — ' + items[cur].cap : '');
				}
			}
			function closeLb() {
				lb.hidden = true;
				document.body.classList.remove('is-locked');
			}
			page.querySelectorAll('button[data-tour-photo]').forEach(function (btn) {
				btn.addEventListener('click', function () {
					var idx = parseInt(btn.getAttribute('data-tour-photo') || '0', 10) || 0;
					showPhoto(idx);
					lb.hidden = false;
					document.body.classList.add('is-locked');
				});
			});
			lb.querySelectorAll('[data-lb-close]').forEach(function (el) { el.addEventListener('click', closeLb); });
			var prevBtn = lb.querySelector('[data-lb-prev]');
			var nextBtn = lb.querySelector('[data-lb-next]');
			if (prevBtn) prevBtn.addEventListener('click', function () { showPhoto(cur - 1); });
			if (nextBtn) nextBtn.addEventListener('click', function () { showPhoto(cur + 1); });
			document.addEventListener('keydown', function (ev) {
				if (lb.hidden) return;
				if (ev.key === 'Escape') closeLb();
				else if (ev.key === 'ArrowLeft') showPhoto(cur - 1);
				else if (ev.key === 'ArrowRight') showPhoto(cur + 1);
			});
		}
	}

	/** Meet the Team: Bio & YouTube Intro Modal + Culture Gallery Carousel. */
	function initTeamPage() {
		var modal = document.getElementById('ra-team-modal');
		if (modal) {
			var photoEl = modal.querySelector('[data-tm-photo]');
			var videoWrap = modal.querySelector('[data-tm-video-wrap]');
			var videoBtn = modal.querySelector('[data-tm-video-btn]');
			var roleEl = modal.querySelector('[data-tm-role]');
			var nameEl = modal.querySelector('[data-tm-name]');
			var bioEl = modal.querySelector('[data-tm-bio]');
			var ctaEl = modal.querySelector('[data-tm-cta]');
			var closeBtn = modal.querySelector('.team-modal__close');
			var activeTrigger = null;
			var activeVideoUrl = '';

			function extractYoutubeId(url) {
				if (!url) return '';
				var m = url.match(/(?:youtu\.be\/|youtube\.com\/(?:watch\?v=|embed\/|shorts\/))([A-Za-z0-9_-]{6,})/);
				return m ? m[1] : '';
			}

			function resetVideo() {
				if (videoWrap) {
					videoWrap.innerHTML = '';
					videoWrap.hidden = true;
				}
				if (photoEl) photoEl.hidden = false;
			}

			function openMember(btn) {
				activeTrigger = btn;
				resetVideo();
				var name = btn.getAttribute('data-member-name') || '';
				var role = btn.getAttribute('data-member-role') || '';
				var bio = btn.getAttribute('data-member-bio') || '';
				var photo = btn.getAttribute('data-member-photo') || '';
				var ctaLabel = btn.getAttribute('data-member-cta-label') || '';
				var ctaUrl = btn.getAttribute('data-member-cta-url') || '';
				activeVideoUrl = btn.getAttribute('data-member-video') || '';

				if (nameEl) nameEl.textContent = name;
				if (roleEl) roleEl.textContent = role;
				if (bioEl) {
					bioEl.textContent = bio;
					bioEl.hidden = !bio;
				}
				if (photoEl) {
					if (photo) {
						photoEl.src = photo;
						photoEl.alt = name;
						photoEl.hidden = false;
					} else {
						photoEl.removeAttribute('src');
						photoEl.hidden = true;
					}
				}
				if (ctaEl) {
					ctaEl.textContent = ctaLabel;
					ctaEl.href = ctaUrl;
				}
				if (videoBtn) {
					videoBtn.hidden = !extractYoutubeId(activeVideoUrl);
				}

				modal.hidden = false;
				document.body.classList.add('is-locked');
				if (closeBtn) closeBtn.focus();
			}

			function closeModal() {
				if (modal.hidden) return;
				resetVideo();
				modal.hidden = true;
				document.body.classList.remove('is-locked');
				if (activeTrigger) activeTrigger.focus();
			}

			if (videoBtn) {
				videoBtn.addEventListener('click', function () {
					var vid = extractYoutubeId(activeVideoUrl);
					if (!vid || !videoWrap) return;
					if (photoEl) photoEl.hidden = true;
					videoBtn.hidden = true;
					videoWrap.hidden = false;
					videoWrap.innerHTML = '<iframe src="https://www.youtube-nocookie.com/embed/' + encodeURIComponent(vid) + '?autoplay=1&rel=0" title="' + (nameEl ? nameEl.textContent.replace(/"/g, '&quot;') : 'Video') + '" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe>';
				});
			}

			document.querySelectorAll('[data-team-member]').forEach(function (btn) {
				btn.addEventListener('click', function () {
					openMember(btn);
				});
			});

			modal.querySelectorAll('[data-team-close]').forEach(function (el) {
				el.addEventListener('click', closeModal);
			});

			document.addEventListener('keydown', function (ev) {
				if (modal.hidden) return;
				if (ev.key === 'Escape') {
					closeModal();
				} else if (ev.key === 'Tab') {
					trapFocus(modal, ev);
				}
			});
		}

		// Culture gallery horizontal carousel arrows
		document.querySelectorAll('[data-team-carousel]').forEach(function (carousel) {
			var track = carousel.querySelector('[data-team-track]');
			var prev = carousel.querySelector('[data-team-prev]');
			var next = carousel.querySelector('[data-team-next]');
			if (!track) return;

			function scrollByStep(dir) {
				var step = Math.max(300, Math.round(track.clientWidth * 0.72));
				track.scrollBy({ left: dir * step, behavior: 'smooth' });
			}
			if (prev) prev.addEventListener('click', function () { scrollByStep(-1); });
			if (next) next.addEventListener('click', function () { scrollByStep(1); });
		});
	}

	/** Contact Us: Conditional B2B/video/booking fields, dial-code sync & message counter. */
	function initContactForm() {
		document.querySelectorAll('[data-contact-form]').forEach(function (form) {
			var b2bRow = form.querySelector('[data-b2b-row]');
			var companyInput = form.querySelector('#ra-company');
			var natLabel = form.querySelector('[data-nat-label]');
			var topicSelect = form.querySelector('[data-topic-select]');
			var videoBox = form.querySelector('[data-video-box]');
			var bookingBox = form.querySelector('[data-booking-box]');
			var phoneCode = form.querySelector('[data-phone-code]');
			var waCode = form.querySelector('[data-wa-code]');
			var waInput = form.querySelector('#ra-whatsapp');
			var msgInput = form.querySelector('[data-msg-input]');
			var msgCounter = form.querySelector('[data-msg-counter]');
			var topicTouched = false;

			function syncRole(roleVal, fromClick) {
				var isPartner = roleVal === 'partner';
				if (b2bRow) {
					b2bRow.hidden = !isPartner;
				}
				if (companyInput) {
					companyInput.required = isPartner;
				}
				if (natLabel) {
					natLabel.textContent = natLabel.getAttribute(isPartner ? 'data-label-partner' : 'data-label-default') || natLabel.textContent;
				}
				if (fromClick && isPartner && topicSelect && !topicTouched && topicSelect.value === 'reiseplanung') {
					topicSelect.value = 'partnerschaft';
					syncTopic();
				}
			}

			function syncTopic() {
				var val = topicSelect ? topicSelect.value : '';
				if (videoBox) {
					videoBox.hidden = val !== 'beratung';
				}
				if (bookingBox) {
					bookingBox.hidden = val !== 'buchung';
				}
			}

			form.querySelectorAll('[data-role-radio]').forEach(function (radio) {
				if (radio.checked) {
					syncRole(radio.value, false);
				}
				radio.addEventListener('change', function () {
					if (radio.checked) {
						syncRole(radio.value, true);
					}
				});
			});

			if (topicSelect) {
				topicSelect.addEventListener('change', function () {
					topicTouched = true;
					syncTopic();
				});
				syncTopic();
			}

			if (phoneCode && waCode) {
				phoneCode.addEventListener('change', function () {
					if (!waInput || !waInput.value.trim()) {
						waCode.value = phoneCode.value;
					}
				});
			}

			if (msgInput && msgCounter) {
				function updateCount() {
					msgCounter.textContent = String(msgInput.value.length) + ' / 3000';
				}
				msgInput.addEventListener('input', updateCount);
				updateCount();
			}
		});
	}

	/** Hotels Catalogue: Region tabs, Ideal-for filter, and accessible Slide-Over Hotel Detail Drawer. */
	function initHotelsCatalogue() {
		var cat = document.querySelector('[data-hotels-catalogue]');
		if (!cat) {
			return;
		}

		var tabs = Array.prototype.slice.call(cat.querySelectorAll('[data-ht-region-tab]'));
		var tagSelect = cat.querySelector('[data-ht-tag-select]');
		var sections = Array.prototype.slice.call(cat.querySelectorAll('[data-ht-region-section]'));
		var cards = Array.prototype.slice.call(cat.querySelectorAll('[data-ht-card]'));
		var emptyNote = cat.querySelector('[data-ht-empty]');
		var activeRegion = 'all';

		function applyFilters() {
			var tag = tagSelect ? tagSelect.value : '';
			var visibleCards = 0;

			sections.forEach(function (sec) {
				var secKey = sec.getAttribute('data-ht-region-section') || '';
				var secMatch = activeRegion === 'all' || activeRegion === secKey;
				var secVisible = 0;
				sec.querySelectorAll('[data-ht-card]').forEach(function (card) {
					var tags = (card.getAttribute('data-ht-tags') || '').split('|');
					var show = secMatch && (!tag || tags.indexOf(tag) !== -1);
					card.hidden = !show;
					if (show) {
						secVisible++;
						visibleCards++;
					}
				});
				sec.hidden = !secMatch || secVisible === 0;
			});

			if (emptyNote) {
				emptyNote.hidden = visibleCards > 0;
			}
		}

		tabs.forEach(function (tab) {
			tab.addEventListener('click', function () {
				activeRegion = tab.getAttribute('data-ht-region-tab') || 'all';
				tabs.forEach(function (t) {
					var on = t === tab;
					t.classList.toggle('is-active', on);
					t.setAttribute('aria-pressed', on ? 'true' : 'false');
				});
				applyFilters();
			});
		});

		if (tagSelect) {
			tagSelect.addEventListener('change', applyFilters);
		}

		// Slide-over Hotel Detail Drawer
		var drawer = document.getElementById('ra-hotel-drawer');
		var dataNode = document.getElementById('ra-hotels-json');
		if (!drawer || !dataNode) {
			return;
		}
		var hotels = [];
		try {
			hotels = JSON.parse(dataNode.textContent || '[]');
		} catch (e) {
			hotels = [];
		}
		if (!Array.isArray(hotels) || !hotels.length) {
			return;
		}

		var imgEl = drawer.querySelector('[data-hd-img]');
		var starsEl = drawer.querySelector('[data-hd-stars]');
		var placeEl = drawer.querySelector('[data-hd-place]');
		var nameEl = drawer.querySelector('[data-hd-name]');
		var locEl = drawer.querySelector('[data-hd-loc]');
		var introEl = drawer.querySelector('[data-hd-intro]');
		var roomsEl = drawer.querySelector('[data-hd-rooms]');
		var diningEl = drawer.querySelector('[data-hd-dining]');
		var specWrap = drawer.querySelector('[data-hd-special-wrap]');
		var specList = drawer.querySelector('[data-hd-special]');
		var sustWrap = drawer.querySelector('[data-hd-sust-wrap]');
		var sustList = drawer.querySelector('[data-hd-sust]');
		var tagsWrap = drawer.querySelector('[data-hd-tags-wrap]');
		var tagsList = drawer.querySelector('[data-hd-tags]');
		var propBtn = drawer.querySelector('[data-hd-proposal]');
		var mailBtn = drawer.querySelector('[data-hd-mail]');
		var prevBtn = drawer.querySelector('[data-hd-prev]');
		var nextBtn = drawer.querySelector('[data-hd-next]');
		var closeBtn = drawer.querySelector('.ht-drawer__close');
		var activeIdx = 0;
		var lastTrigger = null;

		function fillBullets(wrap, list, arr) {
			if (!wrap || !list) return;
			list.innerHTML = '';
			if (!Array.isArray(arr) || !arr.length) {
				wrap.hidden = true;
				return;
			}
			arr.forEach(function (txt) {
				var li = document.createElement('li');
				li.textContent = txt;
				list.appendChild(li);
			});
			wrap.hidden = false;
		}

		function renderHotel(idx) {
			activeIdx = (idx + hotels.length) % hotels.length;
			var h = hotels[activeIdx];
			if (!h) return;

			if (imgEl) {
				if (h.img) {
					imgEl.src = h.img;
					imgEl.alt = h.name || '';
					imgEl.hidden = false;
				} else {
					imgEl.removeAttribute('src');
					imgEl.hidden = true;
				}
			}
			if (starsEl) {
				var n = Math.max(0, Math.min(5, parseInt(h.stars || 0, 10) || 0));
				starsEl.textContent = n ? new Array(n + 1).join('★') : '';
				starsEl.hidden = !n;
			}
			if (placeEl) placeEl.textContent = h.placeLabel || '';
			if (nameEl) nameEl.textContent = h.name || '';
			if (locEl) {
				locEl.textContent = h.location || '';
				locEl.hidden = !h.location;
			}
			if (introEl) {
				introEl.textContent = h.intro || '';
				introEl.hidden = !h.intro;
			}
			if (roomsEl) roomsEl.textContent = h.rooms || '—';
			if (diningEl) diningEl.textContent = h.dining || '—';

			fillBullets(specWrap, specList, h.special);
			fillBullets(sustWrap, sustList, h.sustainability);

			if (tagsWrap && tagsList) {
				tagsList.innerHTML = '';
				var tArr = Array.isArray(h.tagLabels) ? h.tagLabels : [];
				tArr.forEach(function (lbl) {
					var span = document.createElement('span');
					span.className = 'ht-drawer__tag';
					span.textContent = lbl;
					tagsList.appendChild(span);
				});
				tagsWrap.hidden = !tArr.length;
			}
			if (propBtn) propBtn.href = h.proposalUrl || '#';
			if (mailBtn) mailBtn.href = h.mailUrl || 'mailto:request@realisticasia.com';
		}

		function openDrawer(idx, trigger) {
			lastTrigger = trigger || null;
			renderHotel(idx);
			drawer.hidden = false;
			document.body.classList.add('is-locked');
			if (closeBtn) closeBtn.focus();
		}

		function closeDrawer() {
			if (drawer.hidden) return;
			drawer.hidden = true;
			document.body.classList.remove('is-locked');
			if (lastTrigger) lastTrigger.focus();
		}

		cards.forEach(function (card) {
			card.addEventListener('click', function () {
				var idx = parseInt(card.getAttribute('data-ht-index') || '0', 10) || 0;
				openDrawer(idx, card);
			});
		});

		drawer.querySelectorAll('[data-hd-close]').forEach(function (el) {
			el.addEventListener('click', closeDrawer);
		});
		if (prevBtn) prevBtn.addEventListener('click', function () { renderHotel(activeIdx - 1); });
		if (nextBtn) nextBtn.addEventListener('click', function () { renderHotel(activeIdx + 1); });

		document.addEventListener('keydown', function (ev) {
			if (drawer.hidden) return;
			if (ev.key === 'Escape') {
				closeDrawer();
			} else if (ev.key === 'ArrowLeft') {
				renderHotel(activeIdx - 1);
			} else if (ev.key === 'ArrowRight') {
				renderHotel(activeIdx + 1);
			} else if (ev.key === 'Tab') {
				trapFocus(drawer, ev);
			}
		});
	}

	/** Legal pages: active scroll-spy highlight in sticky TOC. */
	function initLegalToc() {
		var toc = document.querySelector('[data-legal-toc]');
		if (!toc || typeof window.IntersectionObserver !== 'function') {
			return;
		}
		var links = Array.prototype.slice.call(toc.querySelectorAll('a[href^="#"]'));
		var pairs = links.map(function (a) {
			var id = (a.getAttribute('href') || '').slice(1);
			var el = id ? document.getElementById(id) : null;
			return el ? { a: a, el: el } : null;
		}).filter(Boolean);

		if (!pairs.length) {
			return;
		}

		function setActive(activeLink) {
			links.forEach(function (l) {
				l.classList.toggle('is-active', l === activeLink);
			});
		}
		setActive(pairs[0].a);

		var io = new window.IntersectionObserver(function (entries) {
			entries.forEach(function (entry) {
				if (entry.isIntersecting) {
					var match = pairs.find(function (p) { return p.el === entry.target; });
					if (match) setActive(match.a);
				}
			});
		}, { rootMargin: '-120px 0px -65% 0px', threshold: 0 });

		pairs.forEach(function (p) { io.observe(p.el); });
	}

	document.addEventListener('DOMContentLoaded', function () {
		initMegaMenus();
		initDrawer();
		initSearch();
		initFaq();
		initExperienceStrips();
		initDestinationGuide();
		initLoadMoreLists();
		initTourDetail();
		initTeamPage();
		initContactForm();
		initHotelsCatalogue();
		initLegalToc();
		initVideoModals();
		initMobileDock();
		initConversionTracking();
	});
})();
