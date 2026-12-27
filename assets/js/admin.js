(function () {
	'use strict';
	var cfg = window.rsftAdmin || {};

	// Price calculator.
	var go = document.getElementById('rsft-calc-go');
	if (go) {
		var run = function () {
			var out = document.getElementById('rsft-calc-out');
			var body = new URLSearchParams();
			body.append('action', 'rsft_preview');
			body.append('nonce', cfg.nonce);
			body.append('amount', document.getElementById('rsft-calc-amount').value);
			body.append('code', document.getElementById('rsft-calc-code').value);
			fetch(cfg.ajax, { method: 'POST', credentials: 'same-origin', body: body })
				.then(function (r) { return r.json(); })
				.then(function (res) {
					out.textContent = res && res.success ? '= ' + res.data.html : ((res && res.data && res.data.message) || '');
				})
				.catch(function () {
					out.textContent = '⚠ ' + ((cfg.i18n || {}).failed || 'Could not calculate. Reload the page and try again.');
				});
		};
		go.addEventListener('click', run);
		document.getElementById('rsft-calc-amount').addEventListener('keydown', function (e) {
			if (e.key === 'Enter') { e.preventDefault(); run(); }
		});
	}

	// Confirm dangerous inline forms.
	document.querySelectorAll('form[data-confirm]').forEach(function (f) {
		f.addEventListener('submit', function (e) { if (!window.confirm((cfg.i18n || {}).confirm || 'Are you sure?')) { e.preventDefault(); } });
	});
})();
