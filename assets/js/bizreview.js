/*!
 * BizReview – modern layouts. No dependencies.
 * - "Read more" for long reviews (CSS line clamp, toggled with aria-expanded)
 */
(function () {
	'use strict';

	function initMore(root) {
		root.querySelectorAll('.bizr-card__more').forEach(function (btn) {
			if (btn.dataset.bizrReady) {
				return;
			}
			btn.dataset.bizrReady = '1';
			var text = document.getElementById(btn.getAttribute('aria-controls') || btn.getAttribute('data-text'));
			if (!text) {
				return;
			}
			var more = btn.textContent;
			var less = btn.getAttribute('data-less') || more;

			text.classList.add('is-clamped');
			// Only offer the toggle when the text is actually cut off.
			if (text.scrollHeight - text.clientHeight < 4) {
				text.classList.remove('is-clamped');
				return;
			}
			btn.hidden = false;
			// A link to another page: the text here stays cut off.
			if (btn.tagName === 'A') {
				return;
			}
			btn.addEventListener('click', function () {
				var open = btn.getAttribute('aria-expanded') === 'true';
				btn.setAttribute('aria-expanded', open ? 'false' : 'true');
				btn.textContent = open ? more : less;
				text.classList.toggle('is-clamped', open);
			});
		});
	}

	// Replace a profile photo that fails to load with the reviewer's initial.
	function avatarFallback(img) {
		var span = document.createElement('span');
		span.className = 'bizr-card__avatar bizr-card__avatar--initial';
		span.setAttribute('aria-hidden', 'true');
		span.textContent = img.getAttribute('data-initial') || '';
		img.replaceWith(span);
	}

	function initAvatars(root) {
		root.querySelectorAll('img.bizr-card__avatar').forEach(function (img) {
			if (img.complete && img.naturalWidth === 0 && img.src) {
				avatarFallback(img);
			} else {
				img.addEventListener('error', function () { avatarFallback(img); }, { once: true });
			}
		});
	}

	function init(root) {
		root = root && root.querySelectorAll ? root : document;
		initAvatars(root);
		initMore(root);
	}

	window.BizReview = { init: init };

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', function () { init(document); });
	} else {
		init(document);
	}

	// The preview in the block editor has changed.
	document.addEventListener('bizreview:refresh', function () { init(document); });

	// Elementor (editor preview and lazy-rendered widgets).
	function hookElementor() {
		if (hookElementor.done || !window.elementorFrontend || !window.elementorFrontend.hooks) {
			return;
		}
		hookElementor.done = true;
		['bizreview-google', 'bizreview-widget'].forEach(function (name) {
			window.elementorFrontend.hooks.addAction('frontend/element_ready/' + name + '.default', function ($el) {
				init($el && $el[0] ? $el[0] : document);
			});
		});
	}
	hookElementor();
	if (window.jQuery) {
		window.jQuery(window).on('elementor/frontend/init', hookElementor);
	}
})();
