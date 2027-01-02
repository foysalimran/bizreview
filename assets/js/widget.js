/*!
 * BizReview: close button of floating widgets. The choice lasts for the visit.
 */
(function () {
	'use strict';

	function store(id, value) {
		try {
			if (value === undefined) {
				return sessionStorage.getItem('bizr-closed-' + id);
			}
			sessionStorage.setItem('bizr-closed-' + id, value);
		} catch (e) { /* no storage (private mode) */ }
		return null;
	}

	function init() {
		document.querySelectorAll('[data-bizr-float]').forEach(function (box) {
			var id = box.getAttribute('data-bizr-float');
			var close = box.querySelector('.bizr-float__close');
			if (close && store(id)) {
				box.remove();
				return;
			}
			if (close) {
				close.addEventListener('click', function () {
					store(id, '1');
					box.remove();
				});
			}
			box.classList.add('is-ready');
		});
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', init);
	} else {
		init();
	}
})();
