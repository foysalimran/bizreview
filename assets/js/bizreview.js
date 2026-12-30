/*!
 * BizReview – modern layouts. No dependencies.
 * - "Read more" for long reviews (CSS line clamp, toggled with aria-expanded)
 * - Scroll-snap carousel with previous/next buttons and optional autoplay
 */
(function () {
	'use strict';

	function initMore(root) {
		root.querySelectorAll('.bizr-card__more').forEach(function (btn) {
			if (btn.dataset.bizrReady) {
				return;
			}
			btn.dataset.bizrReady = '1';
			var text = document.getElementById(btn.getAttribute('aria-controls'));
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
			btn.addEventListener('click', function () {
				var open = btn.getAttribute('aria-expanded') === 'true';
				btn.setAttribute('aria-expanded', open ? 'false' : 'true');
				btn.textContent = open ? more : less;
				text.classList.toggle('is-clamped', open);
			});
		});
	}

	function initCarousel(root) {
		root.querySelectorAll('.bizr-carousel').forEach(function (carousel) {
			if (carousel.dataset.bizrReady) {
				return;
			}
			carousel.dataset.bizrReady = '1';
			var track = carousel.querySelector('.bizr-carousel__track');
			var nav = carousel.querySelector('.bizr-carousel__nav');
			if (!track || !nav) {
				return;
			}
			var prev = nav.querySelector('[data-dir="-1"]');
			var next = nav.querySelector('[data-dir="1"]');

			function step() {
				var card = track.firstElementChild;
				if (!card) {
					return track.clientWidth;
				}
				var gap = parseFloat(getComputedStyle(track).columnGap) || 0;
				return card.getBoundingClientRect().width + gap;
			}

			function update() {
				var max = track.scrollWidth - track.clientWidth - 2;
				nav.hidden = max <= 0;
				prev.disabled = track.scrollLeft <= 2;
				next.disabled = track.scrollLeft >= max;
			}

			function go(dir) {
				var max = track.scrollWidth - track.clientWidth - 2;
				if (dir > 0 && track.scrollLeft >= max) {
					track.scrollTo({ left: 0 });
				} else {
					track.scrollBy({ left: dir * step() });
				}
			}

			nav.addEventListener('click', function (e) {
				var btn = e.target.closest('[data-dir]');
				if (btn) {
					go(parseInt(btn.getAttribute('data-dir'), 10));
				}
			});
			track.addEventListener('keydown', function (e) {
				if (e.target !== track) {
					return;
				}
				if (e.key === 'ArrowRight' || e.key === 'ArrowLeft') {
					e.preventDefault();
					go(e.key === 'ArrowRight' ? 1 : -1);
				}
			});
			track.addEventListener('scroll', function () {
				window.requestAnimationFrame(update);
			}, { passive: true });
			if ('ResizeObserver' in window) {
				new ResizeObserver(update).observe(track);
			} else {
				window.addEventListener('resize', update);
			}
			update();

			// Autoplay: off unless enabled, paused on hover and focus, and
			// disabled for visitors who prefer reduced motion.
			var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
			if (carousel.getAttribute('data-autoplay') === '1' && !reduce) {
				var paused = false;
				var pause = function () { paused = true; };
				var resume = function () { paused = false; };
				carousel.addEventListener('mouseenter', pause);
				carousel.addEventListener('mouseleave', resume);
				carousel.addEventListener('focusin', pause);
				carousel.addEventListener('focusout', resume);
				window.setInterval(function () {
					if (!paused && !document.hidden && !nav.hidden) {
						go(1);
					}
				}, 5000);
			}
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
		initCarousel(root);
	}

	window.BizReview = { init: init };

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', function () { init(document); });
	} else {
		init(document);
	}

	// Elementor (editor preview and lazy-rendered widgets).
	function hookElementor() {
		if (hookElementor.done || !window.elementorFrontend || !window.elementorFrontend.hooks) {
			return;
		}
		hookElementor.done = true;
		window.elementorFrontend.hooks.addAction('frontend/element_ready/bizreview-google.default', function ($el) {
			init($el && $el[0] ? $el[0] : document);
		});
	}
	hookElementor();
	if (window.jQuery) {
		window.jQuery(window).on('elementor/frontend/init', hookElementor);
	}
})();
