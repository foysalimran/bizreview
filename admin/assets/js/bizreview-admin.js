/**
 * BizReview settings page: tabs, connection test, cache, shortcode builder
 * with live preview, copy buttons. No dependencies.
 */
(function () {
	'use strict';

	var cfg = window.bizreviewAdmin || {};
	var i18n = cfg.i18n || {};
	var $ = function (sel, root) { return (root || document).querySelector(sel); };
	var $$ = function (sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); };

	function post(action, data) {
		var body = new FormData();
		body.append('action', action);
		body.append('nonce', cfg.nonce);
		Object.keys(data || {}).forEach(function (key) {
			var value = data[key];
			if (value && typeof value === 'object') {
				Object.keys(value).forEach(function (k) { body.append(key + '[' + k + ']', value[k]); });
			} else {
				body.append(key, value);
			}
		});
		return fetch(cfg.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: body })
			.then(function (r) { return r.json(); });
	}

	function el(tag, text, cls) {
		var node = document.createElement(tag);
		if (text) { node.textContent = text; }
		if (cls) { node.className = cls; }
		return node;
	}

	/* Tabs ---------------------------------------------------------- */
	var tabs = $$('.bizr-tab');
	function showTab(id, focus) {
		var found = false;
		tabs.forEach(function (tab) {
			var on = tab.getAttribute('aria-controls') === id;
			found = found || on;
			tab.setAttribute('aria-selected', on ? 'true' : 'false');
			tab.setAttribute('tabindex', on ? '0' : '-1');
			var panel = document.getElementById(tab.getAttribute('aria-controls'));
			if (panel) { panel.hidden = !on; }
			if (on && focus) { tab.focus(); }
		});
		if (!found && tabs.length) { showTab(tabs[0].getAttribute('aria-controls')); return; }
		if (id === 'admin_builder') { builder.refresh(); }
	}
	tabs.forEach(function (tab, index) {
		tab.addEventListener('click', function (e) {
			e.preventDefault();
			var id = tab.getAttribute('aria-controls');
			history.replaceState(null, '', '#' + id);
			showTab(id);
		});
		tab.addEventListener('keydown', function (e) {
			var dir = e.key === 'ArrowRight' ? 1 : e.key === 'ArrowLeft' ? -1 : 0;
			if (!dir) { return; }
			e.preventDefault();
			var next = tabs[(index + dir + tabs.length) % tabs.length];
			showTab(next.getAttribute('aria-controls'), true);
		});
	});
	$$('.bizreview-tab-link').forEach(function (link) {
		link.addEventListener('click', function (e) {
			e.preventDefault();
			var id = link.getAttribute('href').slice(1);
			history.replaceState(null, '', '#' + id);
			showTab(id, true);
		});
	});

	/* Copy ----------------------------------------------------------- */
	$$('.bizr-copy').forEach(function (btn) {
		btn.addEventListener('click', function () {
			var target = $(btn.getAttribute('data-copy'));
			if (!target) { return; }
			var text = target.textContent;
			var done = function () {
				btn.textContent = i18n.copied || 'Copied!';
				setTimeout(function () { btn.textContent = i18n.copy || 'Copy'; }, 1600);
			};
			if (navigator.clipboard && window.isSecureContext) {
				navigator.clipboard.writeText(text).then(done);
			} else {
				var range = document.createRange();
				range.selectNodeContents(target);
				var sel = window.getSelection();
				sel.removeAllRanges();
				sel.addRange(range);
				try { document.execCommand('copy'); done(); } catch (err) { /* Text stays selected for manual copy. */ }
			}
		});
	});

	/* API key reveal ------------------------------------------------- */
	$$('.bizr-reveal').forEach(function (btn) {
		var input = document.getElementById(btn.getAttribute('aria-controls'));
		var show = btn.textContent;
		btn.addEventListener('click', function () {
			var visible = input.type === 'text';
			input.type = visible ? 'password' : 'text';
			btn.setAttribute('aria-pressed', visible ? 'false' : 'true');
			btn.textContent = visible ? show : (btn.getAttribute('data-hide') || '••••');
		});
	});

	/* Connection test & cache ---------------------------------------- */
	var result = $('#bizr-test-result');
	function report(ok, lines) {
		result.className = 'bizr-result ' + (ok ? 'is-ok' : 'is-error');
		result.textContent = '';
		lines.forEach(function (line, i) { result.appendChild(el('p', line, i === 0 ? 'bizr-result__title' : '')); });
	}

	var testBtn = $('#bizr-test');
	if (testBtn) {
		testBtn.addEventListener('click', function () {
			var label = testBtn.textContent;
			testBtn.disabled = true;
			testBtn.textContent = i18n.testing || 'Testing…';
			post('bizreview_test_connection', {
				key: $('#bizr-gookey').value,
				place_id: $('#bizr-gplaceid').value,
				api_version: $('#bizr-api-version').value,
				language: $('#bizr-language').value
			}).then(function (res) {
				if (res && res.success) {
					var d = res.data;
					var lines = ['✓ ' + (d.name || '') + (d.rating ? ' — ' + d.rating + ' ★ (' + d.total + ')' : '')];
					if (d.address) { lines.push(d.address); }
					lines.push(d.api + ' · ' + d.reviews + ' reviews returned');
					if (d.legacy) { lines.push('This key uses the legacy Places API. Consider enabling “Places API (New)” in Google Cloud: Google is phasing the legacy API out.'); }
					report(true, lines);
				} else {
					report(false, ['✗ ' + ((res && res.data && res.data.message) || i18n.failed)]);
				}
			}).catch(function () {
				report(false, [i18n.failed]);
			}).then(function () {
				testBtn.disabled = false;
				testBtn.textContent = label;
			});
		});
	}

	var clearBtn = $('#bizr-clear-cache');
	if (clearBtn) {
		clearBtn.addEventListener('click', function () {
			clearBtn.disabled = true;
			post('bizreview_clear_cache', {}).then(function (res) {
				report(!!(res && res.success), [(res && res.data && res.data.message) || i18n.failed]);
			}).catch(function () {
				report(false, [i18n.failed]);
			}).then(function () { clearBtn.disabled = false; });
		});
	}

	/* Shortcode builder ---------------------------------------------- */
	var form = $('#bizr-builder');
	var output = $('#bizr-shortcode');
	var preview = $('#bizr-preview');
	var modernStyles = ['grid', 'slider', 'list', 'masonry', 'badge'];
	var timer = null;
	var lastPreview = '';

	function collect() {
		var atts = {};
		var shortcode = [];
		var modern = modernStyles.indexOf(form.elements.style.value) !== -1;
		$$('input, select', form).forEach(function (field) {
			if (!field.name) { return; }
			if (!modern && field.closest('.bizr-modern-only')) { return; }
			var value = field.type === 'checkbox' ? (field.checked ? field.value : field.getAttribute('data-off')) : field.value.trim();
			atts[field.name] = value;
			var def = field.getAttribute('data-default');
			if (field.name === 'style' || (value !== '' && value !== def)) {
				shortcode.push(field.name + '="' + value.replace(/"/g, '') + '"');
			}
		});
		// The old default background is white.
		if (atts.bg_color === '#ffffff') { atts.bg_color = '#fff'; }
		return { atts: atts, code: '[bizr_google_place ' + shortcode.join(' ') + ']' };
	}

	var builder = {
		refresh: function () {
			if (!form) { return; }
			var modern = modernStyles.indexOf(form.elements.style.value) !== -1;
			$('.bizr-modern-only', form).hidden = !modern;
			var state = collect();
			output.textContent = state.code;
			clearTimeout(timer);
			timer = setTimeout(function () { builder.preview(state); }, 350);
		},
		preview: function (state) {
			var key = JSON.stringify(state.atts);
			if (key === lastPreview || !preview) { return; }
			lastPreview = key;
			preview.classList.add('is-loading');
			if (!preview.textContent) { preview.textContent = i18n.loading || ''; }
			post('bizreview_preview', { atts: state.atts }).then(function (res) {
				if (key !== lastPreview) { return; }
				preview.innerHTML = (res && res.success) ? res.data.html : '';
				if (window.BizReview) { window.BizReview.init(preview); }
				if (window.BizReviewClassic) { window.BizReviewClassic.init(preview); }
			}).catch(function () {
				preview.textContent = i18n.failed;
			}).then(function () {
				preview.classList.remove('is-loading');
			});
		}
	};

	if (form) {
		form.addEventListener('input', builder.refresh);
		form.addEventListener('change', builder.refresh);
	}

	showTab(location.hash ? location.hash.slice(1) : 'admin_general');
})();
