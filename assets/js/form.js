/*!
 * BizReview review form. No dependencies.
 */
(function () {
	'use strict';

	function init(form) {
		if (form.dataset.bizrReady) {
			return;
		}
		form.dataset.bizrReady = '1';
		var start = Date.now();
		var error = form.querySelector('.bizr-form__error');
		var button = form.querySelector('.bizr-form__send');

		function fail(text) {
			error.textContent = text;
			error.hidden = false;
			button.disabled = false;
			form.removeAttribute('aria-busy');
			form.dispatchEvent(new CustomEvent('bizreview:failed', { bubbles: true }));
		}

		form.addEventListener('submit', function (e) {
			e.preventDefault();
			var data = new FormData(form);
			data.append('time', Math.round((Date.now() - start) / 1000));
			error.hidden = true;
			button.disabled = true;
			form.setAttribute('aria-busy', 'true');
			fetch(form.getAttribute('data-url'), { method: 'POST', body: data, credentials: 'omit' })
				.then(function (response) {
					return response.json().then(function (body) {
						if (!response.ok) {
							throw new Error(body.message || '');
						}
						return body;
					});
				})
				.then(function (body) {
					var done = document.createElement('div');
					done.className = 'bizr-form bizr-form--done';
					done.tabIndex = -1;
					done.setAttribute('role', 'status');
					var text = document.createElement('p');
					text.textContent = body.message;
					done.appendChild(text);
					if (body.link && /^https?:/.test(body.link)) {
						var link = document.createElement('a');
						link.className = 'bizr-form__send';
						link.href = body.link;
						link.target = '_blank';
						link.rel = 'noopener';
						link.textContent = body.label;
						done.appendChild(link);
					}
					form.replaceWith(done);
					done.focus();
				})
				.catch(function (e) {
					// Browser errors like "Failed to fetch" help nobody.
					fail(e instanceof TypeError || e instanceof SyntaxError || !e.message ? form.getAttribute('data-failed') : e.message);
				});
		});
	}

	function all() {
		document.querySelectorAll('form.bizr-form[data-url]').forEach(init);
	}
	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', all);
	} else {
		all();
	}
})();
