(function () {
	'use strict';

	if (!window.oliAsSettings) {
		return;
	}

	var cfg = window.oliAsSettings;
	var recentKey = 'oli_as_recent';

	function qs(el, sel) {
		return el.querySelector(sel);
	}

	function debounce(fn, wait) {
		var t;
		function wrapped() {
			var ctx = this;
			var args = arguments;
			window.clearTimeout(t);
			t = window.setTimeout(function () {
				fn.apply(ctx, args);
			}, wait);
		}
		wrapped.cancel = function () {
			window.clearTimeout(t);
		};
		return wrapped;
	}

	function getRecent() {
		try {
			var raw = window.localStorage.getItem(recentKey);
			return raw ? JSON.parse(raw) : [];
		} catch (e) {
			return [];
		}
	}

	function pushRecent(query) {
		if (!cfg.showRecent || !query) {
			return;
		}
		var list = getRecent().filter(function (item) {
			return item !== query;
		});
		list.unshift(query);
		try {
			window.localStorage.setItem(recentKey, JSON.stringify(list.slice(0, 6)));
		} catch (e) {
			// Ignore storage errors.
		}
	}

	function escapeHtml(value) {
		return String(value)
			.replace(/&/g, '&amp;')
			.replace(/</g, '&lt;')
			.replace(/>/g, '&gt;')
			.replace(/"/g, '&quot;');
	}

	function escapeRegExp(value) {
		return String(value).replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
	}

	function highlight(text, query) {
		var raw = String(text == null ? '' : text);
		if (!query) {
			return escapeHtml(raw);
		}
		var tokens = String(query)
			.toLowerCase()
			.split(/\s+/)
			.filter(function (token) {
				return token.length >= 2;
			});
		if (!tokens.length) {
			return escapeHtml(raw);
		}

		var lower = raw.toLowerCase();
		var ranges = [];
		tokens.forEach(function (token) {
			var start = 0;
			var index = lower.indexOf(token, start);
			while (index !== -1) {
				ranges.push([index, index + token.length]);
				start = index + token.length;
				index = lower.indexOf(token, start);
			}
		});
		if (!ranges.length) {
			return escapeHtml(raw);
		}

		ranges.sort(function (left, right) {
			return left[0] - right[0] || left[1] - right[1];
		});

		var merged = [];
		ranges.forEach(function (range) {
			var last = merged[merged.length - 1];
			if (!last || range[0] > last[1]) {
				merged.push([range[0], range[1]]);
			} else if (range[1] > last[1]) {
				last[1] = range[1];
			}
		});

		var html = '';
		var cursor = 0;
		merged.forEach(function (range) {
			html += escapeHtml(raw.slice(cursor, range[0]));
			html += '<mark class="oli-as-highlight">' + escapeHtml(raw.slice(range[0], range[1])) + '</mark>';
			cursor = range[1];
		});
		html += escapeHtml(raw.slice(cursor));
		return html;
	}

	function isMobile() {
		var width = cfg.mobileBreakpoint || 992;
		return window.matchMedia('(max-width: ' + width + 'px)').matches;
	}

	function isOverlayMobile() {
		var width = cfg.overlayBreakpoint || cfg.mobileBreakpoint || 992;
		return window.matchMedia('(max-width: ' + width + 'px)').matches;
	}

	function isAbortError(error) {
		return error && (error.name === 'AbortError' || error.code === 20);
	}

	function searchingLabel() {
		if (cfg.i18n && cfg.i18n.searching) {
			return cfg.i18n.searching;
		}
		var lang = String(cfg.lang || '').toLowerCase();
		return lang.indexOf('fr') === 0 ? 'Recherche en cours…' : 'Searching…';
	}

	function fetchSuggestions(query, signal) {
		var suffix = 'q=' + encodeURIComponent(query) + '&lang=' + encodeURIComponent(cfg.lang);
		var pretty = (cfg.prettyUrl || '') + ((cfg.prettyUrl || '').indexOf('?') === -1 ? '?' : '&') + suffix;
		var fetchOpts = {
			credentials: 'same-origin',
			headers: { Accept: 'application/json' }
		};
		if (signal) {
			fetchOpts.signal = signal;
		}

		return window.fetch(pretty, fetchOpts).then(function (response) {
			if (!response.ok) {
				throw new Error('pretty');
			}
			return response.json();
		}).catch(function (error) {
			if (isAbortError(error)) {
				throw error;
			}
			var rest = cfg.restUrl + (cfg.restUrl.indexOf('?') === -1 ? '?' : '&') + suffix;
			var restOpts = {
				credentials: 'same-origin',
				headers: {
					'X-WP-Nonce': cfg.restNonce,
					Accept: 'application/json'
				}
			};
			if (signal) {
				restOpts.signal = signal;
			}
			return window.fetch(rest, restOpts).then(function (response) {
				if (!response.ok) {
					throw new Error('rest');
				}
				return response.json();
			});
		}).catch(function (error) {
			if (isAbortError(error)) {
				throw error;
			}
			var ajax = cfg.ajaxUrl + '?action=oli_as_suggest&nonce=' + encodeURIComponent(cfg.nonce) + '&' + suffix;
			var ajaxOpts = { credentials: 'same-origin' };
			if (signal) {
				ajaxOpts.signal = signal;
			}
			return window.fetch(ajax, ajaxOpts).then(function (response) {
				return response.json();
			}).then(function (json) {
				return json && json.success ? json.data : json;
			});
		});
	}

	function renderGroup(title, items, type, query) {
		if (!items || !items.length) {
			return '';
		}
		var html = '<p class="oli-as-group-title">' + escapeHtml(title) + '</p>';
		items.forEach(function (item, index) {
			html += '<a class="oli-as-item" role="option" data-type="' + escapeHtml(item.type || type) + '" data-index="' + index + '" href="' + escapeHtml(item.url) + '">';
			if (item.image) {
				html += '<img src="' + escapeHtml(item.image) + '" alt="" />';
			}
			html += '<span class="oli-as-item-body"><span class="oli-as-item-title">' + highlight(item.title, query) + '</span>';
			if (item.price_html) {
				html += '<span class="oli-as-item-meta oli-as-item-price">' + item.price_html + '</span>';
			}
			if (cfg.showSku && item.sku) {
				html += '<span class="oli-as-item-meta">' + escapeHtml(cfg.i18n.sku) + ': ' + escapeHtml(item.sku) + '</span>';
			}
			if ((cfg.showSaleBadge && item.on_sale) || (cfg.showFeaturedBadge && item.featured)) {
				html += '<span class="oli-as-badges">';
				if (cfg.showSaleBadge && item.on_sale) {
					html += '<span class="oli-as-badge">' + escapeHtml(cfg.i18n.sale) + '</span>';
				}
				if (cfg.showFeaturedBadge && item.featured) {
					html += '<span class="oli-as-badge">' + escapeHtml(cfg.i18n.featured) + '</span>';
				}
				html += '</span>';
			}
			html += '</span></a>';
		});
		return html;
	}

	function renderDetails(item, query) {
		if (!item || item.type !== 'product') {
			return '';
		}
		var html = '';
		if (item.image) {
			html += '<img src="' + escapeHtml(item.image) + '" alt="" />';
		}
		html += '<h3 class="oli-as-details-title">' + highlight(item.title, query) + '</h3>';
		if (item.price_html) {
			html += '<div class="oli-as-item-price">' + item.price_html + '</div>';
		}
		if (item.sku) {
			html += '<p>' + escapeHtml(cfg.i18n.sku) + ': ' + escapeHtml(item.sku) + '</p>';
		}
		if (item.stock) {
			html += '<p>' + escapeHtml(item.in_stock ? cfg.i18n.inStock : cfg.i18n.outOfStock) + '</p>';
		}
		if (item.excerpt) {
			html += '<p>' + escapeHtml(item.excerpt) + '</p>';
		}
		if (item.add_to_cart_url) {
			html += '<a class="oli-as-add-to-cart" href="' + escapeHtml(item.add_to_cart_url) + '">' + escapeHtml(cfg.i18n.addToCart) + '</a>';
		}
		return html;
	}

	function flatten(groups) {
		var order = ['products', 'categories', 'tags', 'brands', 'attributes', 'posts', 'pages'];
		var list = [];
		order.forEach(function (key) {
			(groups[key] || []).forEach(function (item) {
				list.push(item);
			});
		});
		return list;
	}

	function bindRoot(root) {
		var form = qs(root, '.oli-as-form');
		var input = qs(root, '.oli-as-input');
		var panel = qs(root, '.oli-as-panel');
		var list = qs(root, '.oli-as-suggestions');
		var details = qs(root, '.oli-as-details');
		var footer = qs(root, '.oli-as-footer');
		var seeAll = footer ? qs(footer, '.oli-as-see-all') : null;
		var live = qs(root, '.oli-as-live');
		var toggle = qs(root, '.oli-as-icon-toggle');
		var items = [];
		var active = -1;
		var overlay = null;
		var lastQuery = '';
		var inputSeq = 0;
		var paintedSeq = 0;
		var searching = false;
		var abortCtl = null;
		var skipFocusOpen = false;
		var optionPrefix = (list && list.id ? list.id : 'oli-as-list') + '-opt-';

		if (!form || !input || !panel || !list) {
			return;
		}

		function announce(message) {
			if (live) {
				live.textContent = message || '';
			}
		}

		function setSeeAll(url) {
			if (!footer || !seeAll) {
				return;
			}
			if (url) {
				seeAll.setAttribute('href', url);
				seeAll.textContent = cfg.i18n.seeAll;
				footer.hidden = false;
			} else {
				seeAll.setAttribute('href', '#');
				seeAll.textContent = '';
				footer.hidden = true;
			}
		}

		function setExpanded(open) {
			input.setAttribute('aria-expanded', open ? 'true' : 'false');
			if (!open) {
				input.setAttribute('aria-activedescendant', '');
			}
		}

		function setActive(index) {
			var nodes = list.querySelectorAll('.oli-as-item');
			nodes.forEach(function (node) {
				node.classList.remove('is-active');
				node.setAttribute('aria-selected', 'false');
			});
			active = index;
			if (nodes[index]) {
				nodes[index].classList.add('is-active');
				nodes[index].setAttribute('aria-selected', 'true');
				if (nodes[index].id) {
					input.setAttribute('aria-activedescendant', nodes[index].id);
				}
				if (cfg.showDetails && details) {
					var href = nodes[index].getAttribute('href');
					var item = items.filter(function (row) {
						return row.url === href;
					})[0];
					var html = renderDetails(item, lastQuery);
					details.innerHTML = html;
					details.hidden = !html;
				}
			} else {
				input.setAttribute('aria-activedescendant', '');
			}
		}

		function syncDarken() {
			if (!cfg.darkenBackground) {
				return;
			}
			document.body.classList.toggle('oli-as-darken', !panel.hidden || !!overlay);
		}

		function setLoading(on) {
			if (!cfg.showPreloader) {
				return;
			}
			root.querySelectorAll('.oli-as-preloader, .oli-as-preloader-img').forEach(function (node) {
				node.hidden = !on;
			});
		}

		function abortPending() {
			if (abortCtl) {
				abortCtl.abort();
				abortCtl = null;
			}
			setLoading(false);
		}

		function minChars() {
			var value = parseInt(cfg.minChars, 10);
			return value > 0 ? value : 3;
		}

		function clearSuggestions() {
			items = [];
			active = -1;
			searching = false;
			list.innerHTML = '';
			setSeeAll('');
			if (details) {
				details.hidden = true;
				details.innerHTML = '';
			}
			announce('');
			setActive(-1);
		}

		function openPanel() {
			panel.hidden = false;
			setExpanded(true);
			syncDarken();
		}

		function closePanel() {
			panel.hidden = true;
			if (details) {
				details.hidden = true;
			}
			setSeeAll('');
			setExpanded(false);
			setLoading(false);
			syncDarken();
		}

		function dismissPanel() {
			if (onInput && typeof onInput.cancel === 'function') {
				onInput.cancel();
			}
			inputSeq += 1;
			abortPending();
			searching = false;
			closePanel();
			closeOverlay();
			skipFocusOpen = true;
			input.focus();
			skipFocusOpen = false;
		}

		function showSearching() {
			items = [];
			active = -1;
			searching = true;
			lastQuery = input.value.trim();
			list.innerHTML = '<p class="oli-as-empty oli-as-searching">' + escapeHtml(searchingLabel()) + '</p>';
			setSeeAll('');
			if (details) {
				details.hidden = true;
			}
			announce(searchingLabel());
			openPanel();
			setActive(-1);
		}

		function showRecent() {
			if (!cfg.showRecent) {
				return;
			}
			var recent = getRecent();
			if (!recent.length) {
				return;
			}
			var html = '<p class="oli-as-group-title">' + escapeHtml(cfg.i18n.recent) + '</p>';
			recent.forEach(function (query) {
				html += '<a class="oli-as-item" href="#"><span class="oli-as-item-title">' + escapeHtml(query) + '</span></a>';
			});
			list.innerHTML = html;
			setSeeAll('');
			announce('');
			openPanel();
			list.querySelectorAll('.oli-as-item').forEach(function (node) {
				node.addEventListener('click', function (event) {
					event.preventDefault();
					input.value = node.textContent;
					input.dispatchEvent(new Event('input', { bubbles: true }));
				});
			});
		}

		function paint(data) {
			searching = false;
			items = flatten(data.groups || {});
			lastQuery = (data && data.query) || input.value.trim();
			var html = '';
			html += renderGroup(cfg.i18n.products, (data.groups || {}).products, 'product', lastQuery);
			if (cfg.showCategories !== false) {
				html += renderGroup(cfg.i18n.categories, (data.groups || {}).categories, 'category', lastQuery);
			}
			if (cfg.showTags) {
				html += renderGroup(cfg.i18n.tags, (data.groups || {}).tags, 'tag', lastQuery);
			}
			if (cfg.showBrands) {
				html += renderGroup(cfg.i18n.brands, (data.groups || {}).brands, 'brand', lastQuery);
			}
			html += renderGroup(cfg.i18n.attributes, (data.groups || {}).attributes, 'attribute', lastQuery);
			if (cfg.showPosts) {
				html += renderGroup(cfg.i18n.posts, (data.groups || {}).posts, 'post', lastQuery);
			}
			if (cfg.showPages) {
				html += renderGroup(cfg.i18n.pages, (data.groups || {}).pages, 'page', lastQuery);
			}
			if (!items.length) {
				html = '<p class="oli-as-empty">' + escapeHtml(cfg.i18n.noResults) + '</p>';
				setSeeAll('');
				announce(cfg.i18n.noResults);
			} else {
				setSeeAll(data.results_url || '');
				announce('');
			}
			list.innerHTML = html;
			list.querySelectorAll('.oli-as-item').forEach(function (node, index) {
				node.id = optionPrefix + index;
			});
			openPanel();
			setActive(items.length ? 0 : -1);
			list.querySelectorAll('.oli-as-item').forEach(function (node, index) {
				node.addEventListener('mouseenter', function () {
					setActive(index);
				});
			});
		}

		var onInput = debounce(function () {
			var seq = inputSeq;
			var query = input.value.trim();
			if (query.length < minChars()) {
				searching = false;
				abortPending();
				if (!query) {
					showRecent();
				} else {
					clearSuggestions();
					closePanel();
				}
				return;
			}
			abortPending();
			abortCtl = typeof AbortController === 'function' ? new AbortController() : null;
			setLoading(true);
			fetchSuggestions(query, abortCtl ? abortCtl.signal : null).then(function (data) {
				if (seq !== inputSeq) {
					return;
				}
				setLoading(false);
				if (!data) {
					searching = false;
					return;
				}
				paintedSeq = seq;
				paint(data);
			}).catch(function (error) {
				if (seq !== inputSeq) {
					return;
				}
				searching = false;
				setLoading(false);
				if (isAbortError(error)) {
					return;
				}
			});
		}, cfg.debounce || 180);

		input.addEventListener('input', function () {
			inputSeq += 1;
			abortPending();
			var query = input.value.trim();
			if (query.length >= minChars()) {
				showSearching();
			} else {
				searching = false;
				announce('');
				clearSuggestions();
				closePanel();
			}
			onInput();
		});
		input.addEventListener('focus', function () {
			if (skipFocusOpen) {
				return;
			}
			var query = input.value.trim();
			if (!query) {
				showRecent();
			}
			if (cfg.mobileOverlay && isOverlayMobile()) {
				openOverlay();
			}
		});

		form.addEventListener('submit', function () {
			pushRecent(input.value.trim());
		});

		function isPanelFocusTarget(node) {
			if (!node || !root.contains(node)) {
				return false;
			}
			if (node === input) {
				return true;
			}
			if (node.classList && (node.classList.contains('oli-as-item') || node.classList.contains('oli-as-see-all'))) {
				return true;
			}
			return !!(node.closest && (node.closest('.oli-as-item') || node.closest('.oli-as-see-all') || node.closest('.oli-as-panel')));
		}

		function onRootKeydown(event) {
			var nodes = list.querySelectorAll('.oli-as-item');
			if (event.key === 'Escape') {
				if (!isPanelFocusTarget(event.target) && document.activeElement !== input) {
					return;
				}
				if (panel.hidden && !overlay) {
					return;
				}
				event.preventDefault();
				dismissPanel();
				return;
			}
			if (document.activeElement !== input) {
				return;
			}
			if (event.key === 'ArrowDown') {
				event.preventDefault();
				setActive(Math.min(nodes.length - 1, active + 1));
			} else if (event.key === 'ArrowUp') {
				event.preventDefault();
				setActive(Math.max(0, active - 1));
			} else if (event.key === 'Enter' && !panel.hidden) {
				if (searching || paintedSeq !== inputSeq) {
					event.preventDefault();
					return;
				}
				if (nodes[active] && nodes[active].getAttribute('href') && nodes[active].getAttribute('href') !== '#') {
					event.preventDefault();
					pushRecent(input.value.trim());
					window.location.href = nodes[active].getAttribute('href');
				}
			}
		}

		root.addEventListener('keydown', onRootKeydown);

		document.addEventListener('click', function (event) {
			if (!root.contains(event.target) && (!overlay || !overlay.contains(event.target))) {
				if (onInput && typeof onInput.cancel === 'function') {
					onInput.cancel();
				}
				inputSeq += 1;
				abortPending();
				closePanel();
			}
		});

		if (toggle) {
			toggle.addEventListener('click', function () {
				var open = root.classList.toggle('is-open');
				toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
				if (open) {
					input.focus();
				}
			});
		}

		function openOverlay() {
			if (overlay) {
				return;
			}
			overlay = document.createElement('div');
			overlay.className = 'oli-as-overlay';
			overlay.innerHTML = '<div class="oli-as-overlay-bar"><button type="button" class="oli-as-close">' + escapeHtml(cfg.i18n.close) + '</button></div>';
			document.body.appendChild(overlay);
			document.body.classList.add('oli-as-overlay-open');
			overlay.insertBefore(root, overlay.firstChild.nextSibling);
			qs(overlay, '.oli-as-close').addEventListener('click', closeOverlay);
			input.focus();
			syncDarken();
		}

		function closeOverlay() {
			if (!overlay) {
				return;
			}
			var placeholder = overlay._placeholder;
			if (!placeholder) {
				placeholder = document.createElement('div');
			}
			if (overlay.parentNode) {
				document.body.classList.remove('oli-as-overlay-open');
			}
			if (root._home && root._home.parentNode) {
				root._home.parentNode.insertBefore(root, root._home);
				root._home.parentNode.removeChild(root._home);
			}
			overlay.parentNode.removeChild(overlay);
			overlay = null;
			syncDarken();
		}

		root._home = document.createComment('oli-as-home');
		root.parentNode.insertBefore(root._home, root);
	}

	function replaceThemeForms() {
		if (!cfg.replaceThemeForm || !cfg.selectors) {
			return;
		}
		cfg.selectors.forEach(function (selector) {
			document.querySelectorAll(selector).forEach(function (form) {
				if (form.closest('.oli-as-root') || form.getAttribute('data-oli-as-replaced')) {
					return;
				}
				form.setAttribute('data-oli-as-replaced', '1');
				var wrap = document.createElement('div');
				wrap.innerHTML = document.querySelector('.oli-as-root') ? document.querySelector('.oli-as-root').outerHTML : '';
				if (!wrap.firstElementChild) {
					return;
				}
				var clone = wrap.firstElementChild;
				clone.querySelectorAll('[id]').forEach(function (node) {
					node.id = node.id + '-r' + Math.random().toString(16).slice(2);
				});
				form.parentNode.insertBefore(clone, form);
				form.style.display = 'none';
				bindRoot(clone);
			});
		});
	}

	function boot() {
		document.querySelectorAll('[data-oli-as-root]').forEach(bindRoot);
		replaceThemeForms();
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', boot);
	} else {
		boot();
	}
})();
