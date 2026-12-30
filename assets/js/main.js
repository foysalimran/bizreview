/*!
 * BizReview – classic styles 1–14.
 * Owl Carousel for the slider styles, Isotope for the masonry style and the
 * "Show more" toggle. Each part runs only when its library and markup exist,
 * and init() can be called again for markup added later (Elementor editor).
 */
(function ($) {
	'use strict';

	var arrow = function (d) {
		return '<svg width="1em" height="1em" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="' + d + '" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>';
	};
	var navText = [arrow('M15 18l-6-6 6-6'), arrow('M9 18l6-6-6-6')];

	function sliders($scope) {
		if (!$.fn.owlCarousel) {
			return;
		}

		$scope.find('.bt-slide-1').not('.owl-loaded').owlCarousel({
			dots: true,
			nav: true,
			autoplay: true,
			autoplayHoverPause: true,
			navText: navText,
			responsive: { 0: { items: 1 }, 768: { items: 1 }, 991: { items: 1 } }
		});

		$scope.find('.bt-slide-2').not('.owl-loaded').owlCarousel({
			dots: false,
			nav: true,
			autoplay: true,
			autoplayHoverPause: true,
			navText: navText,
			responsive: { 0: { items: 1 }, 768: { items: 2 }, 991: { items: 3 } }
		});

		$scope.find('.btImageDots').not('.owl-loaded').each(function () {
			var $carousel = $(this);
			var $wrap = $carousel.closest('section').find('.image-dots-wrap');
			var $dots = $wrap.find('.image-dots');
			$carousel.owlCarousel({
				items: 1,
				center: true,
				dots: true,
				loop: true,
				dotsContainer: $dots.length ? $dots : '.image-dots',
				navText: ['prev', 'next']
			});
			$wrap.on('click', 'li', function () {
				$carousel.trigger('to.owl.carousel', [$(this).index(), 300]);
			});
		});
	}

	function masonry($scope) {
		if (!$.fn.isotope) {
			return;
		}
		$scope.find('.review-section .grid').each(function () {
			var $grid = $(this);
			var layout = function () {
				$grid.isotope({ itemSelector: '.grid-item', percentPosition: true, layoutMode: 'masonry' });
			};
			if (document.readyState === 'complete') {
				layout();
			} else {
				$(window).on('load', layout);
			}
		});
	}

	// "Show more": the first 100 characters are shown, the rest is revealed
	// on demand. Works on text nodes, so HTML entities are never split.
	var showChar = 100;

	function readMore($scope) {
		var i18n = window.bizreviewL10n || {};
		var moreText = i18n.more || 'Show more >';
		var lessText = i18n.less || 'Show less';

		$scope.find('.biz-review-more').each(function () {
			var el = this;
			if (el.getAttribute('data-bizr-more')) {
				return;
			}
			el.setAttribute('data-bizr-more', '1');
			var text = el.textContent;
			if (text.length <= showChar + 20) {
				return;
			}

			var rest = document.createElement('span');
			rest.textContent = text.substr(showChar);
			var ellipses = document.createElement('span');
			ellipses.className = 'moreellipses';
			ellipses.textContent = '... ';
			var link = document.createElement('a');
			link.href = '#';
			link.className = 'morelink';
			link.setAttribute('role', 'button');
			link.setAttribute('aria-expanded', 'false');
			link.textContent = moreText;
			var wrap = document.createElement('span');
			wrap.className = 'morecontent';
			wrap.appendChild(rest);
			wrap.appendChild(document.createTextNode('  '));
			wrap.appendChild(link);

			el.textContent = text.substr(0, showChar);
			el.appendChild(ellipses);
			el.appendChild(wrap);

			link.addEventListener('click', function (e) {
				e.preventDefault();
				var open = link.classList.toggle('less');
				link.textContent = open ? lessText : moreText;
				link.setAttribute('aria-expanded', open ? 'true' : 'false');
				rest.style.display = open ? 'inline' : '';
				ellipses.style.display = open ? 'none' : '';
				var $grid = $(el).closest('.grid');
				if ($grid.length && $grid.data('isotope')) {
					$grid.isotope('layout');
				}
				$(el).closest('.owl-carousel').trigger('refresh.owl.carousel');
			});
		});
	}

	function init(scope) {
		var $scope = scope ? $(scope) : $(document);
		readMore($scope);
		sliders($scope);
		masonry($scope);
	}

	window.BizReviewClassic = { init: init };

	$(function () {
		init(document);
	});

	// Elementor editor preview.
	$(window).on('elementor/frontend/init', function () {
		if (window.elementorFrontend && window.elementorFrontend.hooks) {
			window.elementorFrontend.hooks.addAction('frontend/element_ready/bizreview-google.default', function ($el) {
				init($el);
			});
		}
	});
})(jQuery);
