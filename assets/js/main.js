/*!
 * BizReview – classic styles 1–14.
 * Isotope for the masonry style and the "Show more" toggle. Each part runs only when its library and markup exist,
 * and init() can be called again for markup added later (Elementor editor).
 */
(function ($) {
	'use strict';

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
			});
		});
	}

	function init(scope) {
		var $scope = scope ? $(scope) : $(document);
		readMore($scope);
		masonry($scope);
	}

	window.BizReviewClassic = { init: init };
	// The preview in the block editor has changed.
	document.addEventListener('bizreview:refresh', function () { init(document); });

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
