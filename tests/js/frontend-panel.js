/**
 * jsdom coverage for Escape, minChars, and the loading spinner.
 */

var fs = require('fs');
var path = require('path');
var JSDOM;

try {
	JSDOM = require('jsdom').JSDOM;
} catch (error) {
	console.log('FAIL jsdom is required: npm install jsdom@24.1.3');
	process.exit(1);
}

var src = fs.readFileSync(path.join(__dirname, '../../assets/js/frontend.js'), 'utf8');

function fail(message) {
	console.log('FAIL ' + message);
	process.exit(1);
}

function wait(ms) {
	return new Promise(function (resolve) {
		setTimeout(resolve, ms);
	});
}

function markup() {
	return (
		'<div class="oli-as-root" data-oli-as-root="1">' +
			'<form class="oli-as-form" role="search">' +
				'<input class="oli-as-input" type="search" name="s" value="" role="combobox" aria-expanded="false" aria-activedescendant="" />' +
				'<span class="oli-as-preloader" hidden></span>' +
			'</form>' +
			'<div class="oli-as-panel" hidden>' +
				'<div class="oli-as-suggestions" id="oli-as-list" role="listbox"></div>' +
				'<div class="oli-as-footer" hidden>' +
					'<a class="oli-as-see-all" href="#"></a>' +
				'</div>' +
				'<aside class="oli-as-details" hidden></aside>' +
				'<div class="oli-as-live" aria-live="polite"></div>' +
			'</div>' +
		'</div>'
	);
}

function payload() {
	return {
		query: 'hoodie',
		results_url: 'https://example.test/?s=hoodie',
		groups: {
			products: [
				{
					type: 'product',
					title: 'Blue Hoodie',
					url: 'https://example.test/product/blue-hoodie/'
				}
			]
		}
	};
}

function createDom(overrides) {
	var settings = {
		prettyUrl: 'https://example.test/oli-as/suggest/',
		restUrl: 'https://example.test/wp-json/oli-as/v1/suggest',
		ajaxUrl: 'https://example.test/wp-admin/admin-ajax.php',
		nonce: 'n',
		restNonce: 'r',
		lang: 'fr',
		minChars: 3,
		debounce: 20,
		mobileOverlay: false,
		mobileBreakpoint: 992,
		overlayBreakpoint: 992,
		darkenBackground: false,
		showPreloader: true,
		showRecent: true,
		showCategories: false,
		showDetails: false,
		i18n: {
			products: 'Products',
			categories: 'Categories',
			seeAll: 'Voir tous les produits',
			noResults: 'No results',
			recent: 'Recent searches',
			searching: 'Recherche en cours…'
		}
	};
	Object.keys(overrides || {}).forEach(function (key) {
		settings[key] = overrides[key];
	});

	var pending = [];
	var fetchCalls = 0;
	var fetchMode = 'ok';
	var fetchDelay = 15;

	var dom = new JSDOM('<!DOCTYPE html><html><body>' + markup() + '</body></html>', {
		url: 'https://example.test/',
		pretendToBeVisual: true,
		runScripts: 'outside-only'
	});
	var window = dom.window;

	window.matchMedia = function () {
		return {
			matches: false,
			addListener: function () {},
			removeListener: function () {},
			addEventListener: function () {},
			removeEventListener: function () {}
		};
	};
	window.localStorage.setItem('oli_as_recent', JSON.stringify(['hoodie']));
	window.oliAsSettings = settings;
	window.fetch = function (url, opts) {
		fetchCalls += 1;
		return new Promise(function (resolve, reject) {
			var settled = false;
			var timer = window.setTimeout(function () {
				if (settled) {
					return;
				}
				settled = true;
				if (fetchMode === 'error') {
					reject(new Error('network'));
					return;
				}
				resolve({
					ok: true,
					json: function () {
						return Promise.resolve(payload());
					}
				});
			}, fetchDelay);
			pending.push(timer);
			if (opts && opts.signal) {
				if (opts.signal.aborted) {
					settled = true;
					window.clearTimeout(timer);
					var aborted = new Error('aborted');
					aborted.name = 'AbortError';
					reject(aborted);
					return;
				}
				opts.signal.addEventListener('abort', function () {
					if (settled) {
						return;
					}
					settled = true;
					window.clearTimeout(timer);
					var error = new Error('aborted');
					error.name = 'AbortError';
					reject(error);
				});
			}
		});
	};

	window.eval(src);
	if (window.document.readyState === 'loading') {
		window.document.dispatchEvent(new window.Event('DOMContentLoaded'));
	}

	return {
		window: window,
		document: window.document,
		input: window.document.querySelector('.oli-as-input'),
		panel: window.document.querySelector('.oli-as-panel'),
		list: window.document.querySelector('.oli-as-suggestions'),
		footer: window.document.querySelector('.oli-as-footer'),
		seeAll: window.document.querySelector('.oli-as-see-all'),
		preloader: window.document.querySelector('.oli-as-preloader'),
		setFetchMode: function (mode) {
			fetchMode = mode;
		},
		setFetchDelay: function (delay) {
			fetchDelay = delay;
		},
		getFetchCalls: function () {
			return fetchCalls;
		}
	};
}

function typeQuery(env, value) {
	env.input.focus();
	env.input.value = value;
	env.input.dispatchEvent(new env.window.Event('input', { bubbles: true }));
}

function press(env, target, key) {
	var event = new env.window.KeyboardEvent('keydown', {
		key: key,
		bubbles: true,
		cancelable: true
	});
	target.dispatchEvent(event);
	return event;
}

async function waitForResults(env) {
	var start = Date.now();
	while (Date.now() - start < 1000) {
		if (!env.panel.hidden && env.list.querySelector('.oli-as-item')) {
			return;
		}
		await wait(10);
	}
	fail('results did not appear');
}

function assertClosed(env, label) {
	if (!env.panel.hidden) {
		fail(label + ': panel still open');
	}
	if (!env.footer.hidden) {
		fail(label + ': footer still visible');
	}
	if (env.input.getAttribute('aria-expanded') !== 'false') {
		fail(label + ': aria-expanded is not false');
	}
	if (env.input.getAttribute('aria-activedescendant')) {
		fail(label + ': aria-activedescendant was not cleared');
	}
}

function assertSpinnerHidden(env, label) {
	if (!env.preloader.hidden) {
		fail(label + ': spinner still visible');
	}
}

async function testEscapeFromResult() {
	var env = createDom();
	typeQuery(env, 'hoodie');
	await waitForResults(env);
	var item = env.list.querySelector('.oli-as-item');
	item.focus();
	if (env.document.activeElement !== item) {
		fail('Tab/focus did not land on the result');
	}
	var event = press(env, item, 'Escape');
	if (!event.defaultPrevented) {
		fail('Escape on a result did not preventDefault');
	}
	assertClosed(env, 'Escape from result');
	if (env.document.activeElement !== env.input) {
		fail('Escape from result did not restore focus to the field');
	}
	if (env.input.value !== 'hoodie') {
		fail('Escape from result cleared the query');
	}
	await wait(40);
	if (!env.panel.hidden) {
		fail('focus restored after Escape reopened the panel');
	}
}

async function testEscapeFromSeeAll() {
	var env = createDom();
	typeQuery(env, 'hoodie');
	await waitForResults(env);
	if (env.footer.hidden) {
		fail('see-all footer was not shown');
	}
	env.seeAll.focus();
	if (env.document.activeElement !== env.seeAll) {
		fail('focus did not land on see-all');
	}
	var event = press(env, env.seeAll, 'Escape');
	if (!event.defaultPrevented) {
		fail('Escape on see-all did not preventDefault');
	}
	assertClosed(env, 'Escape from see-all');
	if (env.document.activeElement !== env.input) {
		fail('Escape from see-all did not restore focus to the field');
	}
	if (env.input.value !== 'hoodie') {
		fail('Escape from see-all cleared the query');
	}
	await wait(40);
	if (!env.panel.hidden) {
		fail('focus restored after see-all Escape reopened the panel');
	}
}

async function testBelowMinChars() {
	var env = createDom();
	typeQuery(env, 'hoodie');
	await waitForResults(env);
	env.setFetchDelay(200);
	typeQuery(env, 'hoodie!');
	await wait(40);
	if (env.preloader.hidden) {
		fail('spinner should show while a new request is pending');
	}
	typeQuery(env, 'ho');
	if (!env.panel.hidden) {
		fail('going under minChars left the panel open');
	}
	if (env.list.querySelector('.oli-as-item')) {
		fail('going under minChars left old results in the list');
	}
	assertSpinnerHidden(env, 'below minChars');
	env.input.blur();
	env.input.focus();
	await wait(40);
	if (!env.panel.hidden) {
		fail('focus with a value under minChars reopened old results');
	}
	if (env.list.querySelector('.oli-as-item')) {
		fail('focus with a value under minChars restored old results');
	}
}

async function testShowRecentUnchanged() {
	var env = createDom({ showRecent: true });
	env.input.value = '';
	env.input.focus();
	if (env.panel.hidden) {
		fail('empty field focus should still show recent searches');
	}
	if (!env.list.textContent || env.list.textContent.indexOf('hoodie') === -1) {
		fail('recent searches were not rendered');
	}
}

async function testSpinnerOnAbortCloseAndError() {
	var env = createDom();
	env.setFetchDelay(250);
	typeQuery(env, 'hoodie');
	await wait(30);
	if (env.preloader.hidden) {
		fail('spinner should be visible during the request');
	}
	press(env, env.input, 'Escape');
	assertClosed(env, 'Escape while loading');
	assertSpinnerHidden(env, 'Escape while loading');

	env = createDom();
	env.setFetchDelay(250);
	typeQuery(env, 'hoodie');
	await wait(30);
	if (env.preloader.hidden) {
		fail('spinner should be visible before abort under minChars');
	}
	typeQuery(env, 'ho');
	assertSpinnerHidden(env, 'abort under minChars');

	env = createDom();
	env.setFetchMode('error');
	env.setFetchDelay(20);
	typeQuery(env, 'hoodie');
	var started = Date.now();
	while (Date.now() - started < 1000) {
		if (env.getFetchCalls() >= 3 && env.preloader.hidden) {
			break;
		}
		await wait(10);
	}
	assertSpinnerHidden(env, 'request error');
}

async function run() {
	await testEscapeFromResult();
	await testEscapeFromSeeAll();
	await testBelowMinChars();
	await testShowRecentUnchanged();
	await testSpinnerOnAbortCloseAndError();
	console.log('PASS');
}

run().catch(function (error) {
	fail(error && error.stack ? error.stack : String(error));
});
