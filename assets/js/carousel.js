/*!
 * BizReview: starts the carousels of widgets, feeds and shortcodes with Swiper.
 */
(function () {
	'use strict';

	var calm = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

	// The largest screen first, as in src/Frontend/Columns.php.
	function screenIndex() {
		var w = window.innerWidth;
		return w > 1200 ? 0 : w > 992 ? 1 : w > 768 ? 2 : w > 576 ? 3 : 4;
	}

	function start(box) {
		if (box.dataset.ready || !window.BizReviewSwiper) {
			return;
		}
		box.dataset.ready = '1';
		var data = JSON.parse(box.getAttribute('data-carousel'));
		var el = box.querySelector('.swiper');
		var probe = box.querySelector('.bizr-swiper__probe');
		var dots = box.querySelector('.bizr-swiper__dots');
		var photos = data.photos ? [].slice.call(box.closest('section').querySelectorAll('.image-dots li')) : [];
		var count = el.querySelectorAll('.swiper-slide').length;
		var swiper = null;
		var undo = null;
		var built = '';

		// The stylesheet knows how many slides fit; the probe is as wide as one of them.
		function fitting() {
			var style = getComputedStyle(el);
			var room = el.clientWidth - parseFloat(style.paddingLeft) - parseFloat(style.paddingRight);
			return room > 0 ? Math.max(1, Math.round(room / probe.getBoundingClientRect().width)) : 0;
		}

		function still() {
			box.classList.toggle('is-still', Boolean(swiper && swiper.isLocked));
		}

		// Photos of the reviewers as pagination; a review without a photo has none.
		function mark() {
			photos.forEach(function (photo) {
				var on = Number(photo.dataset.slide) === swiper.realIndex;
				photo.classList.toggle('active', on);
				photo.setAttribute('aria-pressed', on ? 'true' : 'false');
			});
		}
		photos.forEach(function (photo) {
			var show = function () { swiper.slideToLoop(Number(photo.dataset.slide)); };
			photo.setAttribute('role', 'button');
			photo.tabIndex = 0;
			photo.addEventListener('click', show);
			photo.addEventListener('keydown', function (e) {
				if (e.key === 'Enter' || e.key === ' ') {
					e.preventDefault();
					show();
				}
			});
		});

		function build() {
			var n = fitting();
			var at = screenIndex();
			var key = [n, data.rows[at], data.scroll[at]].join();
			// Without a width it is in a closed tab or window; the observer comes back.
			if (!n || key === built) {
				return;
			}
			var index = swiper ? swiper.realIndex : 0;
			if (swiper) {
				swiper.destroy(true, true);
				if (undo) {
					undo();
				}
			}
			built = key;

			var group = Math.min(n, data.scroll[at]);
			var options = {
				speed: calm ? 0 : data.speed,
				initialSlide: index,
				slidesPerView: n,
				slidesPerGroup: group,
				spaceBetween: data.gap,
				autoHeight: data.height,
				allowTouchMove: data.touch || data.drag,
				simulateTouch: data.drag,
				mousewheel: data.wheel ? { releaseOnEdges: true } : false,
				keyboard: { enabled: data.keys },
				autoplay: data.autoplay && !calm ? { delay: data.delay, pauseOnMouseEnter: data.pause, disableOnInteraction: false } : false,
				a11y: {
					slideLabelMessage: data.slide,
					itemRoleDescriptionMessage: null,
					paginationBulletMessage: data.dot
				},
				on: { lock: still, unlock: still, realIndexChange: function (at) { swiper = at; mark(); } }
			};
			var arrows = box.querySelectorAll('.bizr-swiper__arrow');
			if (arrows.length) {
				var next = box.querySelector('[data-to="next"]');
				var prev = box.querySelector('[data-to="prev"]');
				options.navigation = { nextEl: next, prevEl: prev };
				options.a11y.nextSlideMessage = options.a11y.lastSlideMessage = next.getAttribute('aria-label');
				options.a11y.prevSlideMessage = options.a11y.firstSlideMessage = prev.getAttribute('aria-label');
			}
			if (dots) {
				options.pagination = { el: dots, clickable: true, dynamicBullets: data.dynamic };
			}
			var context = { box: box, el: el, data: data, columns: n, rows: data.rows[at], slides: count };
			undo = window.bizreviewCarouselPro ? window.bizreviewCarouselPro(options, context) : null;

			// Swiper can only go round when there are enough slides and full groups.
			// Otherwise the first comes after the last by going back.
			var step = options.slidesPerGroup;
			var beside = options.centeredSlides ? Math.max(step, Math.ceil(options.slidesPerView / 2)) : step;
			var round = data.loop && !options.grid && context.slides % step === 0 && context.slides >= options.slidesPerView + beside;
			options.loop = round;
			options.rewind = data.loop && !round;
			swiper = new window.BizReviewSwiper(el, options);
			still();
			mark();
		}

		// Touch off, but the mouse may drag: Swiper has one switch for both.
		if (!data.touch) {
			['touchstart', 'pointerdown'].forEach(function (name) {
				box.querySelector('.bizr-swiper__stage').addEventListener(name, function (e) {
					if (name === 'touchstart' || e.pointerType !== 'mouse') {
						e.stopPropagation();
					}
				}, { capture: true, passive: true });
			});
		}

		// Whoever reads with the keyboard is not to lose the slide.
		box.addEventListener('focusin', function (e) {
			if (swiper && swiper.autoplay && swiper.autoplay.running && e.target.matches(':focus-visible')) {
				swiper.autoplay.stop();
				box.dataset.held = '1';
			}
		});
		box.addEventListener('focusout', function (e) {
			if (box.dataset.held && !box.contains(e.relatedTarget)) {
				delete box.dataset.held;
				swiper.autoplay.start();
			}
		});

		// "Read more" and pictures change the height of a slide.
		function grown() {
			if (data.height && swiper && !swiper.destroyed) {
				swiper.updateAutoHeight(200);
			}
		}
		box.addEventListener('click', function () { setTimeout(grown, 30); });
		el.querySelectorAll('img').forEach(function (img) {
			if (img.complete) {
				return;
			}
			var media = data.spinner && img.closest('.bizr-f__media');
			var wheel;
			if (media) {
				wheel = document.createElement('span');
				wheel.className = 'swiper-lazy-preloader';
				media.appendChild(wheel);
			}
			var done = function () {
				if (wheel) {
					wheel.remove();
				}
				grown();
			};
			img.addEventListener('load', done, { once: true });
			img.addEventListener('error', done, { once: true });
		});

		if (window.ResizeObserver) {
			new ResizeObserver(build).observe(box);
		} else {
			window.addEventListener('resize', build);
		}
		build();
	}

	function init(root) {
		(root && root.querySelectorAll ? root : document).querySelectorAll('.bizr-swiper').forEach(start);
	}

	function elementor() {
		if (elementor.done || !window.elementorFrontend || !window.elementorFrontend.hooks) {
			return;
		}
		elementor.done = true;
		window.elementorFrontend.hooks.addAction('frontend/element_ready/widget', function ($box) { init($box[0]); });
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', init);
	} else {
		init();
	}
	// The preview in the block editor has changed.
	document.addEventListener('bizreview:refresh', function () { init(); });
	elementor();
	window.addEventListener('elementor/frontend/init', elementor);
})();
