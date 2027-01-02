/*!
 * BizReview social feeds: long texts, and players that load on a
 * click.
 */
(function () {
	'use strict';

	function gone(img) {
		var post = img.closest('.bizr-f__post');
		var media = img.closest('.bizr-f__media');
		img.remove();
		if (post && post.classList.contains('is-social')) {
			if (media) {
				media.remove();
			}
			return;
		}
		if (post && post.querySelector('.bizr-f__media') && !post.querySelector('.bizr-f__media iframe')) {
			post.classList.add('is-text');
		}
	}

	// "Read more" only where text is cut off. Hidden posts are measured when they appear.
	function texts(feed) {
		var all = feed.querySelectorAll('.bizr-f__all');
		if (!all.length) {
			return;
		}
		function measure() {
			all.forEach(function (button) {
				if (button.getAttribute('aria-expanded') === 'false') {
					var text = button.previousElementSibling;
					button.hidden = text.scrollHeight <= text.clientHeight + 2;
				}
			});
		}
		all.forEach(function (button) {
			var more = button.textContent;
			button.addEventListener('click', function () {
				var open = button.getAttribute('aria-expanded') === 'false';
				button.previousElementSibling.classList.toggle('is-open', open);
				button.setAttribute('aria-expanded', String(open));
				button.textContent = open ? button.getAttribute('data-less') : more;
			});
		});
		if (window.ResizeObserver) {
			new ResizeObserver(measure).observe(feed);
		}
		measure();
	}

	// "2 days ago" counted from now, in case a cache kept the page.
	function ages(feed) {
		if (!window.Intl || !Intl.RelativeTimeFormat) {
			return;
		}
		var steps = [['year', 31536000], ['month', 2592000], ['week', 604800], ['day', 86400], ['hour', 3600], ['minute', 60]];
		var words;
		try {
			words = new Intl.RelativeTimeFormat(document.documentElement.lang || undefined);
		} catch (e) {
			return;
		}
		feed.querySelectorAll('time[data-ago]').forEach(function (time) {
			var passed = Math.max(60, (Date.now() - Date.parse(time.dateTime)) / 1000);
			var step = steps.filter(function (s) { return passed >= s[1]; })[0];
			if (step) {
				time.textContent = words.format(-Math.max(1, Math.round(passed / step[1])), step[0]);
			}
		});
	}

	function init(root) {
		root.querySelectorAll('.bizr-f:not([data-ready])').forEach(function (feed) {
			feed.setAttribute('data-ready', '');
			feed.querySelectorAll('img').forEach(function (img) {
				if (img.complete && !img.naturalWidth) {
					gone(img);
				} else {
					img.addEventListener('error', function () { gone(img); });
				}
			});
			texts(feed);
			ages(feed);
		});
	}

	document.addEventListener('click', function (e) {
		var link = e.target.closest ? e.target.closest('.bizr-f [data-play]') : null;
		if (!link || e.defaultPrevented || e.button || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey) {
			return;
		}
		e.preventDefault();
		var frame = document.createElement('iframe');
		var url = link.getAttribute('data-play');
		frame.src = url + (url.indexOf('?') < 0 ? '?' : '&') + 'autoplay=1';
		frame.title = link.getAttribute('aria-label') || '';
		frame.allow = 'autoplay; encrypted-media; fullscreen; picture-in-picture';
		frame.allowFullscreen = true;
		// YouTube refuses to play without knowing the website.
		frame.referrerPolicy = 'strict-origin-when-cross-origin';
		var box = document.createElement('div');
		box.className = 'bizr-f__media';
		box.appendChild(frame);
		link.closest('.bizr-f__post').classList.add('is-playing');
		link.replaceWith(box);
		frame.focus();
	});

	function start() {
		init(document);
		if (window.elementorFrontend && window.elementorFrontend.hooks) {
			window.elementorFrontend.hooks.addAction('frontend/element_ready/bizreview-feed.default', function ($box) { init($box[0]); });
		}
	}
	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', start);
	} else {
		start();
	}
	// The preview in the block editor has changed.
	document.addEventListener('bizreview:refresh', function () { init(document); });
	window.addEventListener('elementor/frontend/init', start);
})();
